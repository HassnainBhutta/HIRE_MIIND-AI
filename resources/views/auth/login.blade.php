@extends('layouts.guest')

@section('title', 'Log In — ' . config('app.name'))

@section('content')
    <h1 class="h4 fw-bold mb-1">Welcome back</h1>
    <p class="text-muted small mb-4">Sign in to access your hiring or candidate portal.</p>

    @if (session('status'))
        <div class="alert alert-success small py-2">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-medium small">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label fw-medium small mb-0">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                @endif
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror" placeholder="••••••••">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-4">
            <input id="remember_me" type="checkbox" name="remember" class="form-check-input">
            <label for="remember_me" class="form-check-label small text-muted">Remember me</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            <i class="bi bi-box-arrow-in-right me-1"></i>Log In
        </button>
    </form>

    <hr class="my-4">
    <p class="text-center small text-muted mb-0">
        Don't have an account?
        <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Create one</a>
    </p>
@endsection
