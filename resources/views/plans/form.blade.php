@extends('layouts.app')
@section('title', $plan->exists ? 'Edit plan' : 'New plan')

@section('crumbs')<li><a href="{{ route('plans.index') }}">Subscription Plans</a></li>@endsection

@section('content')
    <div style="max-width:1050px">
        @include('plans._form')
    </div>
@endsection
