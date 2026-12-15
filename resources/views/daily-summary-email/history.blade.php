@extends('layouts.app')
@section('title', 'Daily Summary Email — Send history')

@section('content')
@php
    $badge = fn ($s) => ['sent' => 'success', 'partial' => 'warning text-dark', 'failed' => 'danger', 'skipped' => 'secondary',
        'requested' => 'info text-dark', 'sending' => 'info text-dark'][$s] ?? 'secondary';
@endphp

<style>
    .ds-filters { background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .7rem .9rem; margin-bottom: .75rem; }
    .ds-filters label { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; margin-bottom: .2rem; display: block; }
    table.ds-table { font-size: .8rem; margin: 0; }
    table.ds-table thead th { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
        color: #9ca3af; background: #fafbfc; border-bottom: 1px solid #e5e7eb; padding: .55rem .7rem; white-space: nowrap; }
    table.ds-table tbody td { padding: .5rem .7rem; vertical-align: top; color: #374151; }
    table.ds-table .sr { color: #adb3ba; width: 2.6rem; }
    table.ds-table .err { font-size: .72rem; color: #9ca3af; white-space: pre-line; max-width: 320px; }
</style>

@section('page-actions')
    <a href="{{ route('daily-summary-email.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
@endsection

<div class="ds-filters">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label>Company</label>
            <select name="tenant_id" class="form-select form-select-sm">
                <option value="">Any company</option>
                @foreach($tenants as $id => $name)<option value="{{ $id }}" @selected(request('tenant_id') == $id)>{{ $name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label>Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Any status</option>
                @foreach(['sent', 'partial', 'failed', 'skipped', 'requested', 'sending'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label>Type</label>
            <select name="trigger" class="form-select form-select-sm">
                <option value="">Any type</option>
                <option value="schedule" @selected(request('trigger') === 'schedule')>Daily</option>
                <option value="manual" @selected(request('trigger') === 'manual')>Manual</option>
                <option value="test" @selected(request('trigger') === 'test')>Test</option>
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
            <a href="{{ route('daily-summary-email.history') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="card"><div class="table-responsive">
    <table class="table ds-table mb-0">
        <thead><tr><th class="sr">Sr. No.</th><th>When</th><th>Company</th><th>Covers</th><th>Type</th><th>Status</th><th>Recipients</th><th>Tries</th><th>Note</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            @php $to = json_decode((string) $l->recipients, true) ?: []; $d = \Illuminate\Support\Carbon::parse($l->summary_date); @endphp
            <tr>
                <td class="sr">{{ $logs->firstItem() + $loop->index }}</td>
                <td class="text-nowrap text-secondary">{{ \Illuminate\Support\Carbon::parse($l->sent_at ?? $l->updated_at)->format('d M Y H:i') }}</td>
                <td>{{ $l->company_name ?? '#'.$l->tenant_id }}</td>
                <td class="text-nowrap">{{ $d->copy()->startOfMonth()->format('d M') }} – {{ $d->format('d M Y') }}</td>
                <td>{{ $l->trigger === 'schedule' ? 'Daily' : ucfirst($l->trigger) }}</td>
                <td><span class="badge bg-{{ $badge($l->status) }}">{{ ucfirst($l->status) }}</span></td>
                <td>{{ implode(', ', $to) ?: '—' }}@if($l->recipient_count && count($to) > 1)<div class="text-secondary small">{{ $l->recipient_count }} delivered</div>@endif</td>
                <td>{{ $l->attempts }}</td>
                <td class="err">{{ \Illuminate\Support\Str::limit((string) $l->error, 300) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-secondary">No emails match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
    @if ($logs->hasPages())<div class="sa-pager">{{ $logs->links() }}</div>@endif
</div>
@endsection
