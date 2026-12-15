<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\DailySummaryEmailService;
use Illuminate\Http\Request;

/**
 * Daily Summary Email — superadmin control of the HRM's daily 7-day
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
            'state' => ['nullable', 'in:on,off,failed'],
        ]);

        return view('daily-summary-email.index', [
            'ready' => $this->service->ready(),
            'globalEnabled' => $this->service->globalEnabled(),
            'rows' => $this->service->ready() ? $this->service->overview($request->input('q'), $request->input('state')) : collect(),
            'today' => $this->service->todayCounts(),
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

    public function sendTest(Request $request, Tenant $tenant)
    {
        abort_unless($this->service->ready(), 404);
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        $this->service->requestTest($tenant, $data['email']);

        return back()->with('success', "Test email for {$tenant->company_name} queued to {$data['email']} — it goes out within a minute. Check the history for the result.");
    }
}
