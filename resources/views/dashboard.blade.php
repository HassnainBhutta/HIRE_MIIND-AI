@extends('layouts.app')

@section('title', 'Dashboard — ' . config('app.name'))

@section('content')
    <div class="card p-4">
        <h1 class="h4 fw-bold mb-1">Welcome, {{ Auth::user()->name }}</h1>
        <p class="text-muted mb-0">You are logged in as <strong>{{ ucfirst(Auth::user()->role) }}</strong>.</p>
    </div>
@endsection
