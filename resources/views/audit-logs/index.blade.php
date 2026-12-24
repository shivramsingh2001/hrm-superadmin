@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
<style>
    .al-wrap { font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    .al-head { display: flex; align-items: center; justify-content: space-between;
        padding: .55rem .9rem; background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; margin-bottom: .75rem; }
    .al-head h2 { font-size: .92rem; font-weight: 600; margin: 0; color: #1f2937; }
    .al-head .sub { font-size: .72rem; color: #9ca3af; }
    .al-filters { background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .7rem .9rem; margin-bottom: .75rem; }
    .al-filters label { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; margin-bottom: .2rem; display: block; }
    .al-filters .form-control, .al-filters .form-select { font-size: .82rem; }
    table.al-table { font-size: .8rem; margin: 0; }
    table.al-table thead th { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
        color: #9ca3af; background: #fafbfc; border-bottom: 1px solid #e5e7eb; padding: .55rem .7rem; white-space: nowrap; }
    table.al-table tbody td { padding: .55rem .7rem; vertical-align: middle; color: #374151; }
    table.al-table tbody tr:hover { background: #fafbfc; }
    table.al-table code { font-size: .72rem; color: #4338ca; background: #eef2ff; padding: .1rem .35rem; border-radius: .3rem; }
    table.al-table .sr { color: #adb3ba; width: 2.6rem; white-space: nowrap; }
    table.al-table .diff { max-width: 340px; font-size: .72rem; color: #9ca3af; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .actor-pill { font-size: .68rem; font-weight: 600; background: #f3f4f6; color: #374151; padding: .1rem .4rem; border-radius: .3rem; }
</style>

<div class="al-wrap">
@section('page-actions')
    <a href="{{ route('audit-logs.export', request()->query()) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i> Export CSV</a>
@endsection

    <div class="al-filters">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label>Actor</label>
                <select name="actor_id" class="form-select form-select-sm">
                    <option value="">Any actor</option>
                    @foreach($admins as $id => $name)<option value="{{ $id }}" @selected(request('actor_id')==$id)>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Tenant</label>
                <select name="tenant_id" class="form-select form-select-sm">
                    <option value="">Any tenant</option>
                    @foreach($tenants as $id => $name)<option value="{{ $id }}" @selected(request('tenant_id')==$id)>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>Action</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">Any action</option>
                    @foreach($actions as $a)<option value="{{ $a }}" @selected(request('action')===$a)>{{ $a }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>From</label>
                <input name="from" type="date" value="{{ request('from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label>To</label>
                <input name="to" type="date" value="{{ request('to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-2">
                <button class="btn btn-sm btn-primary" title="Filter"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>

    <div class="card"><div class="table-responsive">
        <table class="table al-table align-middle mb-0">
            <thead><tr><th class="sr">Sr. No.</th><th>When</th><th>Actor</th><th>Tenant</th><th>Action</th><th>Table Name</th><th>Record ID</th><th class="text-center">Details</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="sr">{{ $logs->firstItem() + $loop->index }}</td>
                    <td class="text-secondary text-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                    @php
                        $actorName = match ($log->actor_type) {
                            'super_admin', 'super_admin_impersonating' => $names['admins'][$log->actor_id] ?? null,
                            'tenant_user' => $names['users'][$log->actor_id] ?? null,
                            'system' => 'System',
                            default => null,
                        };
                        $asUser = $log->impersonating_user_id ? ($names['users'][$log->impersonating_user_id] ?? '#'.$log->impersonating_user_id) : null;
                        $typeLabel = ['super_admin' => 'Super admin', 'super_admin_impersonating' => 'Logged in as', 'tenant_user' => 'Company user', 'system' => 'Automatic'][$log->actor_type] ?? $log->actor_type;
                        // what the eye popup lists above the Before / After table
                        $info = [
                            "Actor" => ($actorName ?? ($log->actor_id ? "#".$log->actor_id : "—")) . " (" . $typeLabel . ($asUser ? " " . $asUser : "") . ")",
                            "Time" => $log->created_at?->format("d M Y, h:i:s A"),
                            "Company" => $tenants[$log->tenant_id] ?? ($log->tenant_id ? "#".$log->tenant_id : "—"),
                            "Action" => $log->action,
                            "Table Name" => $log->entity_type ?: "—",
                            "Record ID" => $log->entity_id ?? "—",
                            "Source" => $log->source ?: null,
                            "IP Address" => $log->ip_address ?: null,
                        ];
                    @endphp
                    <td>
                        <div class="fw-semibold">{{ $actorName ?? ($log->actor_id ? '#'.$log->actor_id : '—') }}</div>
                        <span class="actor-pill">{{ $typeLabel }}{{ $asUser ? ' '.$asUser : '' }}</span>
                    </td>
                    <td>{{ $tenants[$log->tenant_id] ?? ($log->tenant_id ? '#'.$log->tenant_id : '—') }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td><code>{{ $log->entity_type ?: '—' }}</code></td>
                    <td class="text-secondary">{{ $log->entity_id ?? '—' }}</td>
                    <td class="text-center">
                        @if($log->old_values || $log->new_values)
                            <button type="button" class="btn btn-sm btn-light al-eye" title="View change details"
                                    data-bs-toggle="modal" data-bs-target="#auditDetailModal"
                                    data-title="{{ $log->action }}"
                                    data-info='@json($info)'
                                    data-old='@json($log->old_values ?? new \stdClass)'
                                    data-new='@json($log->new_values ?? new \stdClass)'>
                                <i class="bi bi-eye"></i>
                            </button>
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-secondary">No audit records match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
        @if ($logs->hasPages())<div class="sa-pager">{{ $logs->links() }}</div>@endif
    </div>
</div>
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-labelledby="auditDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div>
                    <h6 class="modal-title mb-0" id="auditDetailTitle">Change details</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-sm mb-0 al-info"><tbody id="auditDetailInfo"></tbody></table>
                <div class="px-3 py-2 fw-semibold small text-uppercase text-secondary border-top bg-light">What changed</div>
                <table class="table table-sm mb-0 align-top">
                    <thead class="table-light"><tr><th class="ps-3" style="width:28%">Field</th><th style="width:36%">Before</th><th style="width:36%">After</th></tr></thead>
                    <tbody id="auditDetailBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    document.getElementById('auditDetailModal').addEventListener('show.bs.modal', function (e) {
        const btn = e.relatedTarget;
        const parse = (v) => { try { const o = JSON.parse(v || '{}'); return (o && typeof o === 'object') ? o : { value: o }; } catch (_) { return {}; } };
        const show = (v) => v === undefined ? '' : (v === null ? 'null' : (typeof v === 'object' ? JSON.stringify(v, null, 1) : String(v)));
        const before = parse(btn.dataset.old), after = parse(btn.dataset.new);
        const keys = [...new Set([...Object.keys(before), ...Object.keys(after)])];
        document.getElementById('auditDetailTitle').textContent = btn.dataset.title;
        const info = document.getElementById('auditDetailInfo');
        info.innerHTML = '';
        Object.entries(parse(btn.dataset.info)).forEach(function ([label, value]) {
            if (value === null || value === '') return;
            const tr = document.createElement('tr');
            const th = document.createElement('th'); th.textContent = label; th.className = 'ps-3 text-secondary fw-semibold'; th.style.width = '28%';
            const td = document.createElement('td'); td.textContent = value;
            tr.append(th, td); info.appendChild(tr);
        });
        const body = document.getElementById('auditDetailBody');
        body.innerHTML = '';
        keys.forEach(function (k) {
            const tr = document.createElement('tr');
            const changed = show(before[k]) !== show(after[k]);
            [k, show(before[k]), show(after[k])].forEach(function (text, i) {
                const td = document.createElement('td');
                td.textContent = text === '' && i > 0 ? '—' : text;
                td.style.whiteSpace = 'pre-wrap';
                td.style.wordBreak = 'break-word';
                if (i === 0) td.className = 'fw-semibold';
                if (i === 2 && changed) td.className = 'text-success';
                if (i === 1 && changed && text !== '') td.className = 'text-danger';
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });
        if (!keys.length) body.innerHTML = '<tr><td colspan="3" class="text-secondary">No field details.</td></tr>';
    });
</script>
@endsection
