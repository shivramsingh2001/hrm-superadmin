@extends('layouts.app')
@section('title', 'Daily Summary Email')

@section('content')
@php
    $canEdit = auth()->user()->hasPanelPermission('daily_summary_email', 'edit');
    $canTest = auth()->user()->hasPanelPermission('daily_summary_email', 'create');
    $statusPill = fn ($s) => ['sent' => 'ds-pill-green', 'partial' => 'ds-pill-amber', 'failed' => 'ds-pill-red', 'skipped' => 'ds-pill-grey',
        'requested' => 'ds-pill-blue', 'sending' => 'ds-pill-blue'][$s] ?? 'ds-pill-grey';
    $hasFilter = request()->filled('q') || request()->filled('state') || ($client !== 'active');
@endphp

<style>
    .ds-wrap { font-size: .82rem; }

    /* Platform switch banner */
    .ds-banner { display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; background: #fff; border: 1px solid #e5e7eb;
        border-left: 4px solid #0D6EFD; border-radius: .55rem; padding: .8rem 1rem; margin-bottom: .75rem; }
    .ds-banner.is-off { border-left-color: #dc2626; background: #fef2f2; border-color: #fecaca; }
    .ds-banner-icon { width: 2.4rem; height: 2.4rem; border-radius: .6rem; background: #EFF6FF; color: #0D6EFD;
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; flex: none; }
    .ds-banner.is-off .ds-banner-icon { background: #fee2e2; color: #dc2626; }
    .ds-banner-text { flex: 1; min-width: 240px; }
    .ds-banner-text h3 { font-size: .92rem; font-weight: 600; margin: 0 0 .15rem; color: #111827; }
    .ds-banner-text p { font-size: .74rem; color: #6b7280; margin: 0; }
    .ds-state { font-size: .64rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; padding: .15rem .5rem; border-radius: 999px; margin-left: .35rem; vertical-align: middle; }
    .ds-state.on { background: #dcfce7; color: #15803d; }
    .ds-state.off { background: #fee2e2; color: #b91c1c; }

    /* KPI tiles */
    .ds-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .6rem; margin-bottom: .75rem; }
    .ds-kpi { background: #fff; border: 1px solid #eef0f3; border-radius: .55rem; padding: .65rem .75rem; display: flex; gap: .6rem; align-items: center;
        box-shadow: 0 1px 2px rgba(16,24,40,.04); text-decoration: none; color: inherit; }
    a.ds-kpi:hover { border-color: #bfdbfe; }
    .ds-kpi-icon { width: 2rem; height: 2rem; border-radius: .5rem; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; flex: none; }
    .ds-kpi-value { font-size: 1.1rem; font-weight: 700; color: #111827; line-height: 1.1; }
    .ds-kpi-label { font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; }
    .ic-blue { background: #EFF6FF; color: #0D6EFD; } .ic-green { background: #ecfdf5; color: #059669; }
    .ic-grey { background: #f3f4f6; color: #6b7280; } .ic-red { background: #fef2f2; color: #dc2626; } .ic-amber { background: #fffbeb; color: #d97706; }

    /* Filters */
    .ds-filters { background: #fff; border: 1px solid #e5e7eb; border-radius: .55rem; padding: .65rem .9rem; margin-bottom: .75rem; }
    .ds-filters label { font-size: .64rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; margin-bottom: .2rem; display: block; }
    .ds-seg { display: inline-flex; border: 1px solid #d1d5db; border-radius: .4rem; overflow: hidden; }
    .ds-seg a { font-size: .76rem; padding: .28rem .7rem; color: #374151; text-decoration: none; border-right: 1px solid #d1d5db; background: #fff; white-space: nowrap; }
    .ds-seg a:last-child { border-right: 0; }
    .ds-seg a.active { background: #0D6EFD; color: #fff; }

    /* Table */
    .ds-card { background: #fff; border: 1px solid #e5e7eb; border-radius: .55rem; overflow: hidden; }
    table.ds-table { font-size: .8rem; margin: 0; }
    table.ds-table thead th { font-size: .64rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
        color: #9ca3af; background: #fafbfc; border-bottom: 1px solid #e5e7eb; padding: .55rem .7rem; white-space: nowrap; }
    table.ds-table tbody td { padding: .55rem .7rem; vertical-align: middle; color: #374151; border-color: #f1f2f4; }
    table.ds-table tbody tr:hover { background: #fafcff; }
    table.ds-table tr.is-inactive td { color: #9ca3af; background: #fcfcfd; }
    table.ds-table .sr { color: #adb3ba; width: 3.2rem; white-space: nowrap; }
    .ds-co { display: flex; align-items: center; gap: .55rem; min-width: 210px; }
    .ds-avatar { width: 1.9rem; height: 1.9rem; border-radius: .45rem; background: #EFF6FF; color: #0B5ED7; font-weight: 700; font-size: .78rem;
        display: inline-flex; align-items: center; justify-content: center; flex: none; }
    tr.is-inactive .ds-avatar { background: #f3f4f6; color: #9ca3af; }
    .ds-co a { font-weight: 600; color: #111827; text-decoration: none; }
    .ds-co a:hover { color: #0D6EFD; }
    .ds-co .em { font-size: .72rem; color: #9ca3af; }
    .ds-pill { display: inline-flex; align-items: center; gap: .25rem; font-size: .66rem; font-weight: 600; padding: .14rem .5rem; border-radius: 999px; white-space: nowrap; }
    .ds-pill-green { background: #dcfce7; color: #15803d; } .ds-pill-red { background: #fee2e2; color: #b91c1c; }
    .ds-pill-amber { background: #fef3c7; color: #b45309; } .ds-pill-grey { background: #f3f4f6; color: #6b7280; }
    .ds-pill-blue { background: #EFF6FF; color: #0B5ED7; }
    .ds-last .when { font-size: .7rem; color: #9ca3af; margin-left: .25rem; }
    .ds-last .err { font-size: .7rem; color: #b91c1c; max-width: 230px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ds-switch .form-check-input { width: 2.2em; height: 1.15em; cursor: pointer; }
    .ds-switch .form-check-input:checked { background-color: #0D6EFD; border-color: #0D6EFD; }
    .ds-empty { padding: 2.2rem 1rem; text-align: center; color: #9ca3af; }
    .ds-empty i { font-size: 1.6rem; display: block; margin-bottom: .35rem; }
</style>

<div class="ds-wrap">
@section('page-actions')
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

    {{-- Platform switch --}}
    <div class="ds-banner {{ $globalEnabled ? '' : 'is-off' }}">
        <span class="ds-banner-icon"><i class="bi {{ $globalEnabled ? 'bi-envelope-check' : 'bi-envelope-slash' }}"></i></span>
        <div class="ds-banner-text">
            <h3>Platform switch <span class="ds-state {{ $globalEnabled ? 'on' : 'off' }}">{{ $globalEnabled ? 'On' : 'Off' }}</span></h3>
            <p>
                @if($globalEnabled)
                    Every <strong>active company</strong> gets a month-to-date attendance email each morning (default 09:00, its own timezone) —
                    when its superadmin switch and the company's own switch are both on. Suspended companies and companies without a running plan or trial never get it.
                @else
                    <strong>No company gets the email</strong> while this is off — the per-company switches below are kept as they are.
                @endif
            </p>
        </div>
        @if($canEdit)
            <form method="POST" action="{{ route('daily-summary-email.global') }}"
                  onsubmit="return confirm('{{ $globalEnabled ? 'Stop the daily summary email for EVERY company?' : 'Turn the daily summary email back on for the platform?' }}')">
                @csrf
                <input type="hidden" name="enabled" value="{{ $globalEnabled ? 0 : 1 }}">
                <button class="btn btn-sm {{ $globalEnabled ? 'btn-outline-danger' : 'btn-primary' }}">
                    <i class="bi bi-power"></i> {{ $globalEnabled ? 'Turn off for all companies' : 'Turn on' }}
                </button>
            </form>
        @endif
    </div>

    @if($canEdit)
        {{-- One send time for every company (replaces each company's own time; its own timezone is used) --}}
        <form method="POST" action="{{ route('daily-summary-email.time-all') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3 ds-time-all"
              onsubmit="return confirm('Set this send time for EVERY company? Times companies picked themselves will be replaced.')">
            @csrf
            <span class="fw-semibold small"><i class="bi bi-clock me-1"></i>Send time for all companies</span>
            <input type="time" name="send_time" class="form-control form-control-sm" style="width:130px" value="{{ old('send_time', '09:00') }}" step="900" required>
            <button class="btn btn-sm btn-primary"><i class="bi bi-check2"></i> Apply to all</button>
            <span class="text-secondary small">Company time (each company's own timezone). Changing it does not resend an email already sent today.</span>
            @error('send_time')<span class="text-danger small w-100">{{ $message }}</span>@enderror
        </form>
    @endif

    {{-- KPI tiles --}}
    <div class="ds-kpis">
        <a class="ds-kpi" href="{{ route('daily-summary-email.index', ['client' => 'active']) }}">
            <span class="ds-kpi-icon ic-blue"><i class="bi bi-building-check"></i></span>
            <div><div class="ds-kpi-value">{{ $stats['active'] }}</div><div class="ds-kpi-label">Active companies</div></div>
        </a>
        <a class="ds-kpi" href="{{ route('daily-summary-email.index', ['client' => 'active', 'state' => 'on']) }}">
            <span class="ds-kpi-icon ic-green"><i class="bi bi-envelope-check"></i></span>
            <div><div class="ds-kpi-value">{{ $stats['on'] }}</div><div class="ds-kpi-label">Email on</div></div>
        </a>
        <a class="ds-kpi" href="{{ route('daily-summary-email.index', ['client' => 'active', 'state' => 'off']) }}">
            <span class="ds-kpi-icon ic-grey"><i class="bi bi-envelope-slash"></i></span>
            <div><div class="ds-kpi-value">{{ $stats['off'] }}</div><div class="ds-kpi-label">Email off</div></div>
        </a>
        <a class="ds-kpi" href="{{ route('daily-summary-email.history', ['from' => now()->toDateString()]) }}">
            <span class="ds-kpi-icon ic-green"><i class="bi bi-send-check"></i></span>
            <div><div class="ds-kpi-value">{{ $stats['sent_today'] }}</div><div class="ds-kpi-label">Sent today</div></div>
        </a>
        <a class="ds-kpi" href="{{ route('daily-summary-email.history', ['from' => now()->toDateString(), 'status' => 'failed']) }}">
            <span class="ds-kpi-icon {{ $stats['failed_today'] ? 'ic-red' : 'ic-grey' }}"><i class="bi bi-exclamation-triangle"></i></span>
            <div><div class="ds-kpi-value">{{ $stats['failed_today'] }}</div><div class="ds-kpi-label">Failed today</div></div>
        </a>
        @if($stats['pending'])
            <a class="ds-kpi" href="{{ route('daily-summary-email.history', ['status' => 'requested']) }}">
                <span class="ds-kpi-icon ic-amber"><i class="bi bi-hourglass-split"></i></span>
                <div><div class="ds-kpi-value">{{ $stats['pending'] }}</div><div class="ds-kpi-label">Test sends pending</div></div>
            </a>
        @endif
    </div>

    {{-- Filters --}}
    <div class="ds-filters">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="client" value="{{ $client }}">
            <div class="col-md-auto">
                <label>Companies</label>
                <div class="ds-seg">
                    @foreach(['active' => 'Active ('.$stats['active'].')', 'inactive' => 'Not active ('.$stats['inactive'].')', 'all' => 'All'] as $key => $label)
                        <a href="{{ route('daily-summary-email.index', array_filter(['client' => $key, 'q' => request('q'), 'state' => request('state')])) }}"
                           class="{{ $client === $key ? 'active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="col-md-3">
                <label>Search</label>
                <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Company name or email">
            </div>
            <div class="col-md-2">
                <label>Email</label>
                <select name="state" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Any</option>
                    <option value="on" @selected(request('state') === 'on')>On</option>
                    <option value="off" @selected(request('state') === 'off')>Off</option>
                    <option value="failed" @selected(request('state') === 'failed')>Last send failed</option>
                </select>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button class="btn btn-sm btn-primary" title="Search"><i class="bi bi-search"></i></button>
                @if($hasFilter)
                    <a href="{{ route('daily-summary-email.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                @endif
            </div>
        </form>
    </div>

    {{-- Companies --}}
    <div class="ds-card"><div class="table-responsive">
        <table class="table ds-table align-middle mb-0">
            <thead><tr>
                <th class="sr">Sr. No.</th>
                <th>Company</th>
                <th>Client</th>
                <th title="Superadmin switch for this company">Superadmin</th>
                <th title="The company's own switch in HRM">Company</th>
                <th>Send time</th>
                <th>Last daily email</th>
                <th class="text-end">Test</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr class="{{ $r->active_client ? '' : 'is-inactive' }}">
                    <td class="sr">{{ $rows->firstItem() + $loop->index }}</td>
                    <td>
                        <div class="ds-co">
                            <span class="ds-avatar">{{ strtoupper(mb_substr($r->tenant->company_name ?: '?', 0, 1)) }}</span>
                            <div>
                                <a href="{{ route('tenants.show', $r->tenant) }}">{{ $r->tenant->company_name }}</a>
                                <div class="em">
                                    @if($r->has_email){{ $r->tenant->email }}@else<span class="text-danger"><i class="bi bi-exclamation-circle"></i> no valid company email</span>@endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($r->active_client)
                            <span class="ds-pill ds-pill-green"><i class="bi bi-check-circle-fill"></i> Active</span>
                        @else
                            <span class="ds-pill ds-pill-grey" title="{{ $r->inactive_reason }} — no email is sent"><i class="bi bi-slash-circle"></i> Not active</span>
                            <div class="small mt-1" style="font-size:.68rem;">{{ $r->inactive_reason }}</div>
                        @endif
                    </td>
                    <td>
                        @if($canEdit)
                            <form method="POST" action="{{ route('daily-summary-email.company', $r->tenant) }}" class="ds-switch">
                                @csrf
                                <input type="hidden" name="enabled" value="{{ $r->superadmin_enabled ? 0 : 1 }}">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" @checked($r->superadmin_enabled)
                                           onchange="this.form.submit()" title="{{ $r->superadmin_enabled ? 'Turn off for this company' : 'Turn on for this company' }}">
                                </div>
                            </form>
                        @else
                            <span class="ds-pill {{ $r->superadmin_enabled ? 'ds-pill-green' : 'ds-pill-red' }}">{{ $r->superadmin_enabled ? 'On' : 'Off' }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="ds-pill {{ $r->company_enabled ? 'ds-pill-green' : 'ds-pill-red' }}" title="Set by the company in HRM → Basic Setup → Daily Summary Email">
                            {{ $r->company_enabled ? 'On' : 'Off' }}
                        </span>
                    </td>
                    <td class="text-nowrap">
                        @php $timeLabel = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('H:i', $r->send_time)->format('h:i A'), $r->send_time, false); @endphp
                        @if($canEdit)
                            <form method="POST" action="{{ route('daily-summary-email.time', $r->tenant) }}" class="d-inline-flex align-items-center gap-1 ds-time-form">
                                @csrf
                                <span class="ds-time-view"><i class="bi bi-clock text-secondary me-1"></i>{{ $timeLabel }}
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 ds-time-edit" title="Change send time"><i class="bi bi-pencil"></i></button>
                                </span>
                                <span class="ds-time-inputs d-none">
                                    <input type="time" name="send_time" class="form-control form-control-sm d-inline-block" style="width:115px" value="{{ $r->send_time }}" step="900" required>
                                    <button class="btn btn-sm btn-primary py-0 px-2" title="Save"><i class="bi bi-check2"></i></button>
                                    <button type="button" class="btn btn-sm btn-light py-0 px-2 ds-time-cancel" title="Cancel"><i class="bi bi-x"></i></button>
                                </span>
                            </form>
                        @else
                            <i class="bi bi-clock text-secondary me-1"></i>{{ $timeLabel }}
                        @endif
                    </td>
                    <td class="ds-last">
                        @if($r->last)
                            <span class="ds-pill {{ $statusPill($r->last->status) }}">{{ ucfirst($r->last->status) }}</span>
                            <span class="when">{{ \Illuminate\Support\Carbon::parse($r->last->sent_at ?? $r->last->updated_at)->format('d M, h:i A') }}</span>
                            @if($r->last->error)<div class="err" title="{{ $r->last->error }}">{{ $r->last->error }}</div>@endif
                        @else
                            <span class="text-secondary">Not sent yet</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($canTest)
                            @if($r->active_client)
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#dsTestModal"
                                        data-action="{{ route('daily-summary-email.test', $r->tenant) }}" data-company="{{ $r->tenant->company_name }}">
                                    <i class="bi bi-send"></i> Test
                                </button>
                            @else
                                <span class="d-inline-block" tabindex="0" title="Emails are sent only to active companies">
                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled><i class="bi bi-send-slash"></i> Test</button>
                                </span>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="ds-empty"><i class="bi bi-buildings"></i>No companies match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
        @if ($rows->hasPages())<div class="sa-pager">{{ $rows->links() }}</div>@endif
    </div>
    @endif
</div>

@if($ready && $canTest)
    {{-- One shared "send test" dialog; the row's button fills in the company and the form action. --}}
    <div class="modal fade" id="dsTestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" class="modal-content" id="dsTestForm">
                @csrf
                <div class="modal-header py-2">
                    <h6 class="modal-title"><i class="bi bi-send text-primary me-1"></i> Send a test email</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2">Sends this month's summary (up to today) of <strong id="dsTestCompany"></strong> to one address. It goes out within a minute; the result shows in the send history.</p>
                    <label class="form-label small text-secondary mb-1" for="dsTestEmail">Email address</label>
                    <input type="email" name="email" id="dsTestEmail" required class="form-control form-control-sm" value="{{ auth()->user()->email }}">
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-primary"><i class="bi bi-send"></i> Send test</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@section('scripts')
<script>
    document.getElementById('dsTestModal')?.addEventListener('show.bs.modal', function (e) {
        const btn = e.relatedTarget;
        document.getElementById('dsTestForm').action = btn.dataset.action;
        document.getElementById('dsTestCompany').textContent = btn.dataset.company;
    });
</script>
<script>
    document.addEventListener('click', function (e) {
        const edit = e.target.closest('.ds-time-edit'), cancel = e.target.closest('.ds-time-cancel');
        if (!edit && !cancel) return;
        const form = (edit || cancel).closest('.ds-time-form');
        form.querySelector('.ds-time-view').classList.toggle('d-none', !!edit);
        form.querySelector('.ds-time-inputs').classList.toggle('d-none', !edit);
        if (edit) form.querySelector('input[type=time]').focus();
    });
</script>
@endsection
