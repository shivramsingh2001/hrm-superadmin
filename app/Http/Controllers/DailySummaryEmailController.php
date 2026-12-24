<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\DailySummaryEmailService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Daily Summary Email — superadmin control of the HRM's daily month-to-date
 * attendance email: global switch, per-company switch (default on), test
 * send per company and the send history across companies.
 */
class DailySummaryEmailController extends Controller
{
    public function __construct(private DailySummaryEmailService $service) {}

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'client' => ['nullable', 'in:active,inactive,all'],
            'state' => ['nullable', 'in:on,off,failed'],
        ]);
        $ready = $this->service->ready();
        $all = $ready ? $this->service->overview($request->input('q')) : collect();
        $rows = $this->service->filterRows($all, $request->input('client'), $request->input('state'));

        $perPage = 25;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paged = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        return view('daily-summary-email.index', [
            'ready' => $ready,
            'globalEnabled' => $this->service->globalEnabled(),
            'rows' => $paged,
            'stats' => $ready ? $this->service->stats($all) : [],
            'client' => $request->input('client', 'active'),
        ]);
    }

    public function history(Request $request)
    {
        $filters = $request->validate([
            'tenant_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:sent,partial,failed,skipped,requested,sending'],
            'trigger' => ['nullable', 'in:schedule,manual,test'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        abort_unless($this->service->ready(), 404);

        return view('daily-summary-email.history', [
            'logs' => $this->service->history($filters),
            'tenants' => Tenant::query()->orderBy('company_name')->pluck('company_name', 'id'),
        ]);
    }

    public function toggleGlobal(Request $request)
    {
        abort_unless($this->service->ready(), 404);
        $enabled = $request->boolean('enabled');
        $this->service->setGlobal($enabled);

        return back()->with('success', $enabled
            ? 'Daily summary email switched ON for the platform.'
            : 'Daily summary email switched OFF for every company.');
    }

    public function toggleCompany(Request $request, Tenant $tenant)
    {
        $enabled = $request->boolean('enabled');
        $this->service->setCompany($tenant, $enabled);

        return back()->with('success', "Daily summary email switched ".($enabled ? 'ON' : 'OFF')." for {$tenant->company_name}.");
    }

    public function updateTime(Request $request, Tenant $tenant)
    {
        $time = $this->validTime($request);
        $changed = $this->service->setSendTime($tenant, $time);

        return back()->with('success', $changed
            ? "Send time for {$tenant->company_name} set to ".$this->label($time)." (company time)."
            : "{$tenant->company_name} already sends at ".$this->label($time).'.');
    }

    public function updateTimeForAll(Request $request)
    {
        $time = $this->validTime($request);
        $changed = $this->service->setSendTimeForAll($time);

        return back()->with('success', "Send time set to ".$this->label($time)." for every company ({$changed} changed). Each company's own timezone is used.");
    }

    private function validTime(Request $request): string
    {
        return $request->validate(
            ['send_time' => ['required', 'date_format:H:i']],
            ['send_time.date_format' => 'Pick a time like 09:00.'],
        )['send_time'];
    }

    private function label(string $time): string
    {
        return \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('h:i A');
    }

    public function sendTest(Request $request, Tenant $tenant)
    {
        abort_unless($this->service->ready(), 404);
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        if (! $this->service->requestTest($tenant, $data['email'])) {
            return back()->with('error', "{$tenant->company_name} is not an active company (suspended, or no running plan / trial) — emails are sent only to active companies.");
        }

        return back()->with('success', "Test email for {$tenant->company_name} queued to {$data['email']} — it goes out within a minute. Check the history for the result.");
    }
}
