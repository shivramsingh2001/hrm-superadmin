@extends('layouts.app')
@section('title', 'Edit ' . $tenant->company_name)

@section('page-title', 'Edit tenant')
@section('crumbs')<li><a href="{{ route('tenants.index') }}">Tenants</a></li><li><a href="{{ route('tenants.show', $tenant) }}">{{ $tenant->company_name }}</a></li>@endsection

@section('content')
    @section('page-actions')<a href="{{ route('tenants.show', $tenant) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to tenant</a>@endsection
    <div style="max-width:900px">
        @include('tenants._edit_form')
    </div>
@endsection
