@extends('layouts.app')
@section('title', 'Create tenant')

@section('crumbs')<li><a href="{{ route('tenants.index') }}">Tenants</a></li>@endsection

@section('content')
    <div style="max-width:900px">
        @include('tenants._form')
    </div>
@endsection
