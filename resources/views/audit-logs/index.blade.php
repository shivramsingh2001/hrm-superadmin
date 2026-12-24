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
    .actor-pill { font-size: .68rem; font-weight: 600; background: #f3f4f6; color: #374151; padding: .12rem .45rem; border-radius: .3rem; white-space: nowrap; }
    .actor-pill.actor-super_admin { background: #eff6ff; color: #0d6efd; }
    .actor-pill.actor-super_admin_impersonating { background: #fff7ed; color: #c2410c; }
    .actor-pill.actor-tenant_user { background: #ecfdf5; color: #047857; }
    .actor-pill.actor-system { background: #f3f4f6; color: #4b5563; }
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
            <thead><tr><th class="sr">Sr. No.</th><th>When</th><th>Actor</th><th>Actor Type</th><th>Tenant</th><th>Action</th><th>Table Name</th><th>Record ID</th><th class="text-center">Details</th></tr></thead>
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
                        <span class="fw-semibold">{{ $actorName ?? ($log->actor_id ? '#'.$log->actor_id : '—') }}</span>
                    </td>
                    <td>
                        <span class="actor-pill actor-{{ $log->actor_type }}">{{ $typeLabel }}</span>
                        @if($asUser)<div class="small text-secondary mt-1">{{ $asUser }}</div>@endif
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
                <tr><td colspan="9" class="text-secondary">No audit records match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
        @if ($logs->hasPages())<div class="sa-pager">{{ $logs->links() }}</div>@endif
    </div>
</div>
<style>
    #auditDetailModal .modal-content { border: 0; border-radius: .75rem; overflow: hidden; box-shadow: 0 20px 50px rgba(15, 23, 42, .18); }
    #auditDetailModal .ad-head { display: flex; align-items: center; gap: .8rem; padding: 1rem 1.25rem; border-bottom: 1px solid #eef0f3; background: #fff; }
    #auditDetailModal .ad-icon { width: 2.6rem; height: 2.6rem; border-radius: .65rem; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    #auditDetailModal .ad-icon.k-created { background: #ecfdf5; color: #059669; }
    #auditDetailModal .ad-icon.k-updated { background: #eff6ff; color: #0d6efd; }
    #auditDetailModal .ad-icon.k-deleted { background: #fef2f2; color: #dc2626; }
    #auditDetailModal .ad-icon.k-other { background: #f3f4f6; color: #4b5563; }
    #auditDetailModal .ad-title { font-size: 1rem; font-weight: 600; color: #111827; margin: 0; line-height: 1.25; }
    #auditDetailModal .ad-code { font-size: .72rem; color: #6b7280; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    #auditDetailModal .ad-body { padding: 1rem 1.25rem 1.25rem; background: #f8fafc; }
    #auditDetailModal .ad-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .6rem; margin-bottom: 1rem; }
    #auditDetailModal .ad-tile { background: #fff; border: 1px solid #e5e7eb; border-radius: .55rem; padding: .55rem .7rem; display: flex; gap: .55rem; align-items: flex-start; min-width: 0; }
    #auditDetailModal .ad-tile i { color: #94a3b8; font-size: .95rem; margin-top: .1rem; }
    #auditDetailModal .ad-tile .lbl { font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #9ca3af; }
    #auditDetailModal .ad-tile .val { font-size: .82rem; color: #1f2937; font-weight: 500; word-break: break-word; }
    #auditDetailModal .ad-tile .sub { font-size: .7rem; color: #6b7280; }
    #auditDetailModal .ad-card { background: #fff; border: 1px solid #e5e7eb; border-radius: .55rem; overflow: hidden; }
    #auditDetailModal .ad-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; padding: .6rem .8rem; border-bottom: 1px solid #eef0f3; }
    #auditDetailModal .ad-card-head h6 { margin: 0; font-size: .8rem; font-weight: 600; color: #111827; }
    #auditDetailModal .ad-count { font-size: .68rem; font-weight: 600; padding: .12rem .45rem; border-radius: 1rem; background: #eff6ff; color: #0d6efd; margin-left: .35rem; }
    #auditDetailModal .ad-search { width: 170px; font-size: .78rem; }
    #auditDetailModal table.ad-diff { width: 100%; margin: 0; font-size: .78rem; table-layout: fixed; }
    #auditDetailModal table.ad-diff th { font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #9ca3af; background: #fafbfc; padding: .45rem .8rem; border-bottom: 1px solid #eef0f3; position: sticky; top: 0; z-index: 1; }
    #auditDetailModal table.ad-diff td { padding: .5rem .8rem; border-bottom: 1px solid #f1f3f6; vertical-align: top; word-break: break-word; }
    #auditDetailModal table.ad-diff tr:last-child td { border-bottom: 0; }
    #auditDetailModal table.ad-diff tr.is-changed td:first-child { box-shadow: inset 3px 0 0 #0d6efd; }
    #auditDetailModal .ad-field { font-weight: 600; color: #1f2937; }
    #auditDetailModal .ad-key { display: block; font-size: .66rem; color: #9ca3af; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    #auditDetailModal .ad-old { background: #fef2f2; color: #b91c1c; border-radius: .3rem; padding: .1rem .35rem; display: inline-block; text-decoration: line-through; text-decoration-color: rgba(185, 28, 28, .45); }
    #auditDetailModal .ad-new { background: #ecfdf5; color: #047857; border-radius: .3rem; padding: .1rem .35rem; display: inline-block; }
    #auditDetailModal .ad-empty { color: #9ca3af; font-style: italic; }
    #auditDetailModal .ad-bool { font-size: .68rem; font-weight: 600; padding: .1rem .45rem; border-radius: 1rem; }
    #auditDetailModal .ad-bool.yes { background: #ecfdf5; color: #047857; }
    #auditDetailModal .ad-bool.no { background: #f3f4f6; color: #4b5563; }
    #auditDetailModal pre.ad-json { margin: 0; font-size: .72rem; white-space: pre-wrap; background: #f8fafc; border: 1px solid #eef0f3; border-radius: .35rem; padding: .35rem .5rem; max-height: 160px; overflow: auto; }
    #auditDetailModal .ad-scroll { max-height: 46vh; overflow: auto; }
    #auditDetailModal .ad-none { padding: 1.5rem; text-align: center; color: #9ca3af; font-size: .82rem; }
    #auditDetailModal .min-w-0 { min-width: 0; }
    #auditDetailModal .modal-footer { background: #fff; border-top: 1px solid #eef0f3; padding: .6rem 1.25rem; }
</style>
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-labelledby="auditDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="ad-head">
                <div class="ad-icon k-other" id="adIcon"><i class="bi bi-journal-text"></i></div>
                <div class="flex-grow-1 min-w-0">
                    <h5 class="ad-title" id="auditDetailTitle">Change details</h5>
                    <div class="ad-code" id="adCode"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body ad-body">
                <div class="ad-grid" id="adInfo"></div>

                <div class="ad-card">
                    <div class="ad-card-head">
                        <h6><i class="bi bi-arrow-left-right me-1 text-secondary"></i>What changed<span class="ad-count" id="adCount"></span></h6>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-switch m-0 small" id="adOnlyWrap">
                                <input class="form-check-input" type="checkbox" id="adOnlyChanged" checked>
                                <label class="form-check-label" for="adOnlyChanged">Only changed</label>
                            </div>
                            <input type="search" class="form-control form-control-sm ad-search" id="adSearch" placeholder="Find a field…">
                        </div>
                    </div>
                    <div class="ad-scroll">
                        <table class="ad-diff">
                            <thead><tr><th style="width:30%">Field</th><th id="adColOld">Before</th><th id="adColNew">After</th></tr></thead>
                            <tbody id="auditDetailBody"></tbody>
                        </table>
                        <div class="ad-none d-none" id="adNone"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-secondary" id="adFootNote"></span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="adCopy"><i class="bi bi-clipboard"></i> Copy JSON</button>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('auditDetailModal');
    const $ = (id) => document.getElementById(id);
    const parse = (v) => { try { const o = JSON.parse(v || '{}'); return (o && typeof o === 'object' && !Array.isArray(o)) ? o : { value: o }; } catch (_) { return {}; } };
    const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
    const human = (k) => String(k).replace(/[_\.]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
    const ICONS = { Actor: 'bi-person-circle', Time: 'bi-clock', Company: 'bi-building', Action: 'bi-lightning-charge',
        'Table Name': 'bi-database', 'Record ID': 'bi-hash', Source: 'bi-box-arrow-in-right', 'IP Address': 'bi-globe2' };
    let state = { rows: [], before: {}, after: {}, info: {}, action: '' };

    function kindOf(action, before, after) {
        const a = String(action).toLowerCase();
        if (/(^|[._])(created|create|added|provisioned|stored)$/.test(a) || (!Object.keys(before).length && Object.keys(after).length)) return 'created';
        if (/(^|[._])(deleted|delete|removed|destroyed)$/.test(a) || (Object.keys(before).length && !Object.keys(after).length)) return 'deleted';
        if (/(updated|changed|toggled|edit|set)/.test(a) || (Object.keys(before).length && Object.keys(after).length)) return 'updated';
        return 'other';
    }

    function valueNode(v, cls) {
        if (v === undefined) { const s = document.createElement('span'); s.className = 'ad-empty'; s.textContent = '—'; return s; }
        if (v === null || v === '') { const s = document.createElement('span'); s.className = 'ad-empty'; s.textContent = 'empty'; return s; }
        if (typeof v === 'boolean') { const s = document.createElement('span'); s.className = 'ad-bool ' + (v ? 'yes' : 'no'); s.textContent = v ? 'Yes' : 'No'; return s; }
        if (typeof v === 'object') { const p = document.createElement('pre'); p.className = 'ad-json'; p.textContent = JSON.stringify(v, null, 2); return p; }
        const s = document.createElement('span'); s.className = cls || ''; s.textContent = String(v); return s;
    }

    function render() {
        const only = $('adOnlyChanged').checked && !$('adOnlyWrap').classList.contains('d-none');
        const q = $('adSearch').value.trim().toLowerCase();
        const body = $('auditDetailBody');
        body.innerHTML = '';
        const hideOld = !Object.keys(state.before).length, hideNew = !Object.keys(state.after).length;
        $('adColOld').classList.toggle('d-none', hideOld);
        $('adColNew').classList.toggle('d-none', hideNew);
        $('adColOld').textContent = hideNew ? 'Value (removed)' : 'Before';
        $('adColNew').textContent = hideOld ? 'Value' : 'After';
        let shown = 0;
        state.rows.forEach(function (r) {
            if (only && !r.changed) return;
            if (q && !(r.key.toLowerCase().includes(q) || human(r.key).toLowerCase().includes(q))) return;
            shown++;
            const tr = document.createElement('tr');
            if (r.changed && !hideOld && !hideNew) tr.className = 'is-changed';
            const f = document.createElement('td');
            f.innerHTML = '<span class="ad-field"></span><span class="ad-key"></span>';
            f.querySelector('.ad-field').textContent = human(r.key);
            f.querySelector('.ad-key').textContent = r.key;
            tr.appendChild(f);
            if (!hideOld) { const td = document.createElement('td'); td.appendChild(valueNode(r.old, r.changed && !hideNew ? 'ad-old' : '')); tr.appendChild(td); }
            if (!hideNew) { const td = document.createElement('td'); td.appendChild(valueNode(r.new, r.changed && !hideOld ? 'ad-new' : '')); tr.appendChild(td); }
            body.appendChild(tr);
        });
        const none = $('adNone');
        none.classList.toggle('d-none', shown > 0);
        none.textContent = state.rows.length ? (q ? 'No field matches "' + q + '".' : 'No changed fields.') : 'This record has no field details.';
    }

    modal.addEventListener('show.bs.modal', function (e) {
        const btn = e.relatedTarget;
        const before = parse(btn.dataset.old), after = parse(btn.dataset.new), info = parse(btn.dataset.info);
        const keys = [...new Set([...Object.keys(before), ...Object.keys(after)])];
        const rows = keys.map((k) => ({ key: k, old: before[k], new: after[k], changed: !same(before[k], after[k]) }));
        const kind = kindOf(btn.dataset.title, before, after);
        state = { rows, before, after, info, action: btn.dataset.title };

        const icon = { created: 'bi-plus-circle', updated: 'bi-pencil-square', deleted: 'bi-trash3', other: 'bi-journal-text' }[kind];
        $('adIcon').className = 'ad-icon k-' + kind;
        $('adIcon').innerHTML = '<i class="bi ' + icon + '"></i>';
        $('auditDetailTitle').textContent = human(btn.dataset.title || 'Change details');
        $('adCode').textContent = btn.dataset.title || '';

        const grid = $('adInfo');
        grid.innerHTML = '';
        Object.entries(info).forEach(function ([label, value]) {
            if (value === null || value === '' || label === 'Action') return;
            const tile = document.createElement('div');
            tile.className = 'ad-tile';
            tile.innerHTML = '<i class="bi"></i><div class="min-w-0"><div class="lbl"></div><div class="val"></div></div>';
            tile.querySelector('i').classList.add(ICONS[label] || 'bi-info-circle');
            tile.querySelector('.lbl').textContent = label;
            const m = label === 'Actor' ? String(value).match(/^(.*?)\s*\((.*)\)$/) : null;
            tile.querySelector('.val').textContent = m ? m[1] : value;
            if (m) { const sub = document.createElement('div'); sub.className = 'sub'; sub.textContent = m[2]; tile.querySelector('.min-w-0').appendChild(sub); }
            grid.appendChild(tile);
        });

        const changed = rows.filter((r) => r.changed).length;
        const both = Object.keys(before).length && Object.keys(after).length;
        $('adCount').textContent = both ? changed + ' of ' + rows.length + ' changed' : rows.length + ' field' + (rows.length === 1 ? '' : 's');
        $('adOnlyWrap').classList.toggle('d-none', !both || changed === rows.length);
        $('adOnlyChanged').checked = true;
        $('adSearch').value = '';
        $('adFootNote').textContent = kind === 'created' ? 'New record — every value is new.' : (kind === 'deleted' ? 'Removed record — values before it was removed.' : '');
        render();
    });

    $('adOnlyChanged').addEventListener('change', render);
    $('adSearch').addEventListener('input', render);
    $('adCopy').addEventListener('click', function () {
        const btn = this;
        const text = JSON.stringify({ action: state.action, details: state.info, before: state.before, after: state.after }, null, 2);
        navigator.clipboard.writeText(text).then(function () {
            btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
            setTimeout(function () { btn.innerHTML = '<i class="bi bi-clipboard"></i> Copy JSON'; }, 1800);
        });
    });
})();
</script>
@endsection
