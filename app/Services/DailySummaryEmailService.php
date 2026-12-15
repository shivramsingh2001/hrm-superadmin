<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Superadmin control of the HRM's daily attendance summary email (shared DB).
 * The HRM app owns the sending (attendance:daily-summary-mail, every minute);
 * this side only writes the switches and test requests it reads:
 *
 *   platform_settings['daily_summary_email.enabled']        global on/off (missing = on)
 *   tenants.settings['daily_summary_email']['superadmin_enabled']  per company (missing = on)
 *   daily_summary_mail_logs row, trigger "test", status "requested"  → HRM sends it within a minute
 */
class DailySummaryEmailService
{
    public const PLATFORM_KEY = 'daily_summary_email.enabled';
    public const LOG_TABLE = 'daily_summary_mail_logs';

    /** Both HRM tables exist (HRM migrations 2026_12_15_000002 / 000003 have run). */
    public function ready(): bool
    {
        return Schema::hasTable(self::LOG_TABLE) && Schema::hasTable('platform_settings');
    }

    public function globalEnabled(): bool
    {
        if (! Schema::hasTable('platform_settings')) {
            return true;
        }
        $value = DB::table('platform_settings')->where('key', self::PLATFORM_KEY)->value('value');

        return $value === null || (bool) json_decode((string) $value);
    }

    public function setGlobal(bool $enabled): void
    {
        $old = $this->globalEnabled();
        DB::table('platform_settings')->updateOrInsert(
            ['key' => self::PLATFORM_KEY],
            ['value' => json_encode($enabled), 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()],
        );
        AuditLogger::record('daily_summary_email.global_toggled', 'platform_settings', null,
            ['enabled' => $old], ['enabled' => $enabled]);
    }

    /** The company's settings as the HRM reads them (missing keys = on / defaults). */
    public function companySettings(Tenant $tenant): array
    {
        $s = (array) (($tenant->settings ?? [])['daily_summary_email'] ?? []);

        return [
            'superadmin_enabled' => (bool) ($s['superadmin_enabled'] ?? true),
            'enabled' => (bool) ($s['enabled'] ?? true),
            'send_time' => (string) ($s['send_time'] ?? '09:00'),
            'extra_count' => count((array) ($s['extra_recipients'] ?? [])),
        ];
    }

    /** Superadmin per-company switch — only this key is written; the company's own settings stay. */
    public function setCompany(Tenant $tenant, bool $enabled): void
    {
        $all = (array) ($tenant->settings ?? []);
        $old = (bool) ($all['daily_summary_email']['superadmin_enabled'] ?? true);
        $all['daily_summary_email'] = array_merge((array) ($all['daily_summary_email'] ?? []), ['superadmin_enabled' => $enabled]);
        $tenant->update(['settings' => $all]);

        AuditLogger::record('daily_summary_email.company_toggled', 'tenants', $tenant->id,
            ['superadmin_enabled' => $old], ['superadmin_enabled' => $enabled], $tenant->id);
    }

    /** Yesterday in the company's timezone — the newest day the email covers. */
    public function defaultLastDay(Tenant $tenant): string
    {
        return Carbon::now($tenant->timezone ?: config('app.timezone'))->subDay()->toDateString();
    }

    /** Queue a test send of yesterday's email to one address; the HRM sends it within a minute. */
    public function requestTest(Tenant $tenant, string $email): void
    {
        DB::table(self::LOG_TABLE)->updateOrInsert(
            ['tenant_id' => $tenant->id, 'summary_date' => $this->defaultLastDay($tenant), 'trigger' => 'test'],
            ['status' => 'requested', 'recipients' => json_encode([strtolower($email)]), 'recipient_count' => 0,
                'attempts' => 0, 'error' => null, 'sent_at' => null, 'updated_at' => now(), 'created_at' => now()],
        );
        AuditLogger::record('daily_summary_email.test_requested', 'tenants', $tenant->id, null, ['email' => strtolower($email)], $tenant->id);
    }

    /**
     * Companies for the overview table: switches, active-client state and the
     * last scheduled email.
     */
    public function overview(?string $search = null, ?string $state = null): Collection
    {
        $today = now()->toDateString();
        $tenants = Tenant::query()
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('company_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'email', 'status', 'timezone', 'settings']);

        $live = DB::table('tenant_subscriptions')
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->where(fn ($q) => $q->where(fn ($a) => $a->where('status', 'active')->where(fn ($e) => $e->whereNull('end_date')->orWhereDate('end_date', '>=', $today)))
                ->orWhere(fn ($a) => $a->where('status', 'trial')->where(fn ($e) => $e->whereNull('trial_ends_at')->orWhereDate('trial_ends_at', '>=', $today))))
            ->pluck('tenant_id')->unique()->flip();

        $last = Schema::hasTable(self::LOG_TABLE)
            ? DB::table(self::LOG_TABLE . ' as l')
                ->whereIn('l.tenant_id', $tenants->pluck('id'))->where('l.trigger', 'schedule')
                ->whereRaw('l.id = (select max(x.id) from ' . self::LOG_TABLE . ' x where x.tenant_id = l.tenant_id and x.trigger = l.trigger)')
                ->get()->keyBy('tenant_id')
            : collect();

        return $tenants->map(function (Tenant $t) use ($live, $last) {
            $s = $this->companySettings($t);

            return (object) [
                'tenant' => $t,
                'active_client' => $t->status === 'active' && $live->has($t->id),
                'superadmin_enabled' => $s['superadmin_enabled'],
                'company_enabled' => $s['enabled'],
                'send_time' => $s['send_time'],
                'has_email' => (bool) filter_var((string) $t->email, FILTER_VALIDATE_EMAIL),
                'last' => $last->get($t->id),
            ];
        })->filter(fn ($r) => match ($state) {
            'on' => $r->superadmin_enabled && $r->company_enabled,
            'off' => ! ($r->superadmin_enabled && $r->company_enabled),
            'failed' => $r->last && in_array($r->last->status, ['failed', 'partial'], true),
            default => true,
        })->values();
    }

    /** Send history across companies, newest first. */
    public function history(array $filters, int $perPage = 50)
    {
        return DB::table(self::LOG_TABLE . ' as l')
            ->leftJoin('tenants as t', 't.id', '=', 'l.tenant_id')
            ->when($filters['tenant_id'] ?? null, fn ($q, $v) => $q->where('l.tenant_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('l.status', $v))
            ->when($filters['trigger'] ?? null, fn ($q, $v) => $q->where('l.trigger', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('l.updated_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('l.updated_at', '<=', $v))
            ->orderByDesc('l.updated_at')->orderByDesc('l.id')
            ->select('l.*', 't.company_name')
            ->paginate($perPage)->withQueryString();
    }

    /** Today's tally for the header (by status, any trigger). */
    public function todayCounts(): array
    {
        if (! Schema::hasTable(self::LOG_TABLE)) {
            return [];
        }

        return DB::table(self::LOG_TABLE)->whereDate('updated_at', now()->toDateString())
            ->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all();
    }
}
