@extends('layouts.app')

@section('title', 'Server Error — ' . config('app.name'))

@section('content')
    <div class="card p-5 text-center mx-auto my-4" style="max-width: 540px;">
        <div class="hm-stat-icon mx-auto mb-3" style="background-color: #fef3c7; color: #92400e;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <div class="text-uppercase small fw-bold mb-1" style="color: #8c621e;">Error 500</div>
        <h1 class="h3 fw-bold mb-2">Something Went Wrong</h1>
        <p class="text-muted small mb-4">
            We encountered an unexpected server error. Please try again in a moment.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url('/') }}" class="btn btn-primary px-4">Back to Home</a>
        </div>
    </div>
@endsection
