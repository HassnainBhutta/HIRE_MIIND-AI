@extends('layouts.app')

@section('title', 'Access Denied — ' . config('app.name'))

@section('content')
    <div class="card p-5 text-center mx-auto my-4" style="max-width: 540px;">
        <div class="hm-stat-icon mx-auto mb-3" style="background-color: #fef3c7; color: #92400e;">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <div class="text-uppercase small fw-bold mb-1" style="color: #8c621e;">Error 403</div>
        <h1 class="h3 fw-bold mb-2">Access Restricted</h1>
        <p class="text-muted small mb-4">
            {{ $exception->getMessage() ?: 'You do not have permission to view this page.' }}
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url('/') }}" class="btn btn-primary px-4">Go Home</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary px-4">Browse Jobs</a>
        </div>
    </div>
@endsection
