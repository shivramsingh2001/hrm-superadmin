@extends('layouts.app')
@section('title', 'Daily Summary Email')

@section('content')
@php
    $canEdit = auth()->user()->hasPanelPermission('daily_summary_email', 'edit');
    $canTest = auth()->user()->hasPanelPermission('daily_summary_email', 'create');
    $badge = fn ($s) => ['sent' => 'success', 'partial' => 'warning text-dark', 'failed' => 'danger', 'skipped' => 'secondary',
        'requested' => 'info text-dark', 'sending' => 'info text-dark'][$s] ?? 'secondary';
@endphp

<style>
    .ds-wrap { font-size: .82rem; }
    .ds-card { background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .8rem 1rem; margin-bottom: .75rem; }
    .ds-card h3 { font-size: .88rem; font-weight: 600; margin: 0; color: #1f2937; }
    .ds-card .hint { font-size: .72rem; color: #9ca3af; }
    .ds-off { border-color: #fecaca; background: #fef2f2; }
    .ds-filters label { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; margin-bottom: .2rem; display: block; }
    table.ds-table { font-size: .8rem; margin: 0; }
    table.ds-table thead th { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
        color: #9ca3af; background: #fafbfc; border-bottom: 1px solid #e5e7eb; padding: .55rem .7rem; white-space: nowrap; }
    table.ds-table tbody td { padding: .5rem .7rem; vertical-align: middle; color: #374151; }
    table.ds-table .err { max-width: 260px; font-size: .7rem; color: #9ca3af; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ds-test { display: flex; gap: .3rem; }
    .ds-test input { width: 190px; }
</style>

<div class="ds-wrap">
@section('page-actions')
    @foreach($today as $status => $n)
        <span class="badge bg-{{ $badge($status) }}">{{ ucfirst($status) }} today: {{ $n }}</span>
    @endforeach
    @if($ready)
        <a href="{{ route('daily-summary-email.history') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history"></i> Send history</a>
    @endif
@endsection

    @if(! $ready)
        <div class="alert alert-warning">
            The HRM tables for this feature are not on this database yet. Run in the HRM app:
            <code>php artisan migrate --path=database/migrations/2026_12_15_000002_create_daily_summary_mail_logs.php</code> and
            <code>php artisan migrate --path=database/migrations/2026_12_15_000003_create_platform_settings.php</code>.
        </div>
    @else

    {{-- Global switch --}}
    <div class="ds-card d-flex justify-content-between align-items-center flex-wrap gap-2 {{ $globalEnabled ? '' : 'ds-off' }}">
        <div>
            <h3>Platform switch:
                @if($globalEnabled)<span class="text-success">ON</span>@else<span class="text-danger">OFF — no company gets the email</span>@endif
            </h3>
            <div class="hint">Each active company gets an email every morning (default 09:00, its own timezone) with the last 7 days of attendance.
                A company gets it only when this switch, its superadmin switch below and the company's own switch are all on.</div>
        </div>
        @if($canEdit)
            <form method="POST" action="{{ route('daily-summary-email.global') }}"
                  onsubmit="return confirm('{{ $globalEnabled ? 'Stop the daily summary email for EVERY company?' : 'Turn the daily summary email back on for the platform?' }}')">
                @csrf
                <input type="hidden" name="enabled" value="{{ $globalEnabled ? 0 : 1 }}">
                <button class="btn btn-sm {{ $globalEnabled ? 'btn-outline-danger' : 'btn-success' }}">
                    <i class="bi bi-power"></i> {{ $globalEnabled ? 'Turn off for all' : 'Turn on' }}
                </button>
            </form>
        @endif
    </div>

    {{-- Filters --}}
    <div class="ds-card ds-filters">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label>Company</label>
                <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name or email">
            </div>
            <div class="col-md-3">
                <label>Show</label>
                <select name="state" class="form-select form-select-sm">
                    <option value="">All companies</option>
                    <option value="on" @selected(request('state') === 'on')>Email on</option>
                    <option value="off" @selected(request('state') === 'off')>Email off</option>
                    <option value="failed" @selected(request('state') === 'failed')>Last send failed</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-sm btn-primary" title="Filter"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('daily-summary-email.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>

    {{-- Companies --}}
    <div class="card"><div class="table-responsive">
        <table class="table ds-table align-middle mb-0">
            <thead><tr>
                <th>Company</th><th>Client</th><th>Superadmin switch</th><th>Company switch</th><th>Time</th><th>Last daily email</th><th>Send test</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>
                        <a href="{{ route('tenants.show', $r->tenant) }}" class="fw-semibold text-decoration-none">{{ $r->tenant->company_name }}</a>
                        <div class="text-secondary small">
                            @if($r->has_email){{ $r->tenant->email }}@else<span class="text-danger">no valid company email</span>@endif
                        </div>
                    </td>
                    <td>
                        @if($r->active_client)<span class="badge bg-success-subtle text-success">Active</span>
                        @else<span class="badge bg-secondary-subtle text-secondary" title="Not active or plan ended — no email is sent">Not active</span>@endif
                    </td>
                    <td>
                        @if($canEdit)
                            <form method="POST" action="{{ route('daily-summary-email.company', $r->tenant) }}">
                                @csrf
                                <input type="hidden" name="enabled" value="{{ $r->superadmin_enabled ? 0 : 1 }}">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" @checked($r->superadmin_enabled)
                                           onchange="this.form.submit()" title="{{ $r->superadmin_enabled ? 'Turn off' : 'Turn on' }}">
                                </div>
                            </form>
                        @else
                            {{ $r->superadmin_enabled ? 'On' : 'Off' }}
                        @endif
                    </td>
                    <td>@if($r->company_enabled)<span class="text-success">On</span>@else<span class="text-danger" title="Turned off by the company in HRM">Off</span>@endif</td>
                    <td class="text-nowrap">{{ $r->send_time }}</td>
                    <td>
                        @if($r->last)
                            <span class="badge bg-{{ $badge($r->last->status) }}">{{ ucfirst($r->last->status) }}</span>
                            <span class="text-secondary small">{{ \Illuminate\Support\Carbon::parse($r->last->sent_at ?? $r->last->updated_at)->format('d M, H:i') }}</span>
                            @if($r->last->error)<div class="err" title="{{ $r->last->error }}">{{ $r->last->error }}</div>@endif
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                    <td>
                        @if($canTest)
                            <form method="POST" action="{{ route('daily-summary-email.test', $r->tenant) }}" class="ds-test">
                                @csrf
                                <input type="email" name="email" required class="form-control form-control-sm" value="{{ auth()->user()->email }}">
                                <button class="btn btn-sm btn-outline-primary" title="Send yesterday's email to this address"><i class="bi bi-send"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary">No companies match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    @endif
</div>
@endsection
