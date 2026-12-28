@extends('layouts.app')

@section('title', 'Page Not Found — ' . config('app.name'))

@section('content')
    <div class="card p-5 text-center mx-auto my-4" style="max-width: 540px;">
        <div class="hm-stat-icon mx-auto mb-3" style="background-color: #fef3c7; color: #92400e;">
            <i class="bi bi-compass"></i>
        </div>
        <div class="text-uppercase small fw-bold mb-1" style="color: #8c621e;">Error 404</div>
        <h1 class="h3 fw-bold mb-2">Page Not Found</h1>
        <p class="text-muted small mb-4">
            The page or link you are looking for may have moved, expired, or no longer exists.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url('/') }}" class="btn btn-primary px-4">Back to Home</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary px-4">Browse Jobs</a>
        </div>
    </div>
@endsection
