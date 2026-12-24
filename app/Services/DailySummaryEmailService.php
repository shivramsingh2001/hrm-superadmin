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
 *   tenants.settings['daily_summary_email']['send_time']           per company HH:MM, company timezone (missing = 09:00)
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

    /**
     * Send time (HH:MM, the company's timezone) — the same key the company edits in HRM → Settings →
     * Daily Summary Email, so both screens show the same time. Only this key is written. False when
     * the company already had this time (nothing saved, nothing logged).
     */
    public function setSendTime(Tenant $tenant, string $time): bool
    {
        $all = (array) ($tenant->settings ?? []);
        $old = (string) ($all['daily_summary_email']['send_time'] ?? '09:00');
        if ($old === $time) {
            return false;
        }
        $all['daily_summary_email'] = array_merge((array) ($all['daily_summary_email'] ?? []), ['send_time' => $time]);
        $tenant->update(['settings' => $all]);

        AuditLogger::record('daily_summary_email.send_time_changed', 'tenants', $tenant->id,
            ['send_time' => $old], ['send_time' => $time], $tenant->id);

        return true;
    }

    /** One send time for every company (each company's own time is replaced). Returns how many changed. */
    public function setSendTimeForAll(string $time): int
    {
        $changed = 0;
        Tenant::query()->orderBy('id')->each(function (Tenant $t) use ($time, &$changed) {
            $changed += $this->setSendTime($t, $time) ? 1 : 0;
        });

        return $changed;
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

    /** Today in the company's timezone — the newest day the email covers (month to date). */
    public function defaultLastDay(Tenant $tenant): string
    {
        return Carbon::now($tenant->timezone ?: config('app.timezone'))->toDateString();
    }

    /**
     * Tenant ids (of $ids) with a running subscription: active with no end
     * date or one not passed yet, or a trial not ended yet. Same rule as the
     * HRM's DailySummaryMailer::activeTenants().
     *
     * @return Collection<int,int>
     */
    private function liveSubscriptionIds(Collection $ids): Collection
    {
        $today = now()->toDateString();

        return DB::table('tenant_subscriptions')
            ->whereIn('tenant_id', $ids)
            ->where(fn ($q) => $q->where(fn ($a) => $a->where('status', 'active')->where(fn ($e) => $e->whereNull('end_date')->orWhereDate('end_date', '>=', $today)))
                ->orWhere(fn ($a) => $a->where('status', 'trial')->where(fn ($e) => $e->whereNull('trial_ends_at')->orWhereDate('trial_ends_at', '>=', $today))))
            ->pluck('tenant_id')->unique()->values();
    }

    /** Active client = tenant status active with a running subscription. Only these get emails. */
    public function isActiveClient(Tenant $tenant): bool
    {
        return $tenant->status === 'active' && $this->liveSubscriptionIds(collect([$tenant->id]))->isNotEmpty();
    }

    /**
     * Queue a test send of the month-to-date email to one address; the HRM sends it
     * within a minute. Refused (false) for a company that is not an active client.
     */
    public function requestTest(Tenant $tenant, string $email): bool
    {
        if (! $this->isActiveClient($tenant)) {
            return false;
        }
        DB::table(self::LOG_TABLE)->updateOrInsert(
            ['tenant_id' => $tenant->id, 'summary_date' => $this->defaultLastDay($tenant), 'trigger' => 'test'],
            ['status' => 'requested', 'recipients' => json_encode([strtolower($email)]), 'recipient_count' => 0,
                'attempts' => 0, 'error' => null, 'sent_at' => null, 'updated_at' => now(), 'created_at' => now()],
        );
        AuditLogger::record('daily_summary_email.test_requested', 'tenants', $tenant->id, null, ['email' => strtolower($email)], $tenant->id);

        return true;
    }

    /**
     * Every company (matching the search) for the overview: switches,
     * active-client state, last scheduled email. Filter with filterRows().
     */
    public function overview(?string $search = null): Collection
    {
        $tenants = Tenant::query()
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('company_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'email', 'status', 'timezone', 'settings']);

        $live = $this->liveSubscriptionIds($tenants->pluck('id'))->flip();

        $last = Schema::hasTable(self::LOG_TABLE)
            ? DB::table(self::LOG_TABLE . ' as l')
                ->whereIn('l.tenant_id', $tenants->pluck('id'))->where('l.trigger', 'schedule')
                ->whereRaw('l.id = (select max(x.id) from ' . self::LOG_TABLE . ' x where x.tenant_id = l.tenant_id and x.trigger = l.trigger)')
                ->get()->keyBy('tenant_id')
            : collect();

        return $tenants->map(function (Tenant $t) use ($live, $last) {
            $s = $this->companySettings($t);
            $active = $t->status === 'active' && $live->has($t->id);

            return (object) [
                'tenant' => $t,
                'active_client' => $active,
                'inactive_reason' => $active ? null : ($t->status !== 'active' ? 'Company is '.$t->status : 'No running plan or trial'),
                'superadmin_enabled' => $s['superadmin_enabled'],
                'company_enabled' => $s['enabled'],
                'send_time' => $s['send_time'],
                'has_email' => (bool) filter_var((string) $t->email, FILTER_VALIDATE_EMAIL),
                'last' => $last->get($t->id),
            ];
        })->values();
    }

    /** Narrow overview() rows: $client active (default) | inactive | all; $state on | off | failed. */
    public function filterRows(Collection $rows, ?string $client, ?string $state): Collection
    {
        return $rows->filter(fn ($r) => match ($client ?: 'active') {
            'inactive' => ! $r->active_client,
            'all' => true,
            default => $r->active_client,
        })->filter(fn ($r) => match ($state) {
            'on' => $r->superadmin_enabled && $r->company_enabled,
            'off' => ! ($r->superadmin_enabled && $r->company_enabled),
            'failed' => $r->last && in_array($r->last->status, ['failed', 'partial'], true),
            default => true,
        })->values();
    }

    /** Tiles at the top of the page (over every company, ignoring the filters). */
    public function stats(Collection $rows): array
    {
        $active = $rows->where('active_client', true);
        $today = $this->todayCounts();

        return [
            'active' => $active->count(),
            'inactive' => $rows->count() - $active->count(),
            'on' => $active->filter(fn ($r) => $r->superadmin_enabled && $r->company_enabled)->count(),
            'off' => $active->filter(fn ($r) => ! ($r->superadmin_enabled && $r->company_enabled))->count(),
            'sent_today' => (int) (($today['sent'] ?? 0) + ($today['partial'] ?? 0)),
            'failed_today' => (int) ($today['failed'] ?? 0),
            'pending' => (int) (($today['requested'] ?? 0) + ($today['sending'] ?? 0)),
        ];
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
