@extends('layouts.app')
@section('title', 'New feature template')

@section('crumbs')<li><a href="{{ route('feature-templates.index') }}">Feature Templates</a></li>@endsection

@section('content')
    <div style="max-width:700px">
        @include('feature-templates._form')
    </div>
@endsection
