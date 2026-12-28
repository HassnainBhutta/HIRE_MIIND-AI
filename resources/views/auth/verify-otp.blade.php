@extends('layouts.guest')

@section('title', 'Verify OTP — ' . config('app.name'))

@section('content')
    <div class="text-center mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
              style="width: 52px; height: 52px; background-color: #fef3c7; color: #92400e; font-size: 1.5rem;">
            <i class="bi bi-envelope-check"></i>
        </span>
        <h1 class="h4 fw-bold mb-1">Verify Your Email</h1>
        <p class="text-muted small mb-0">
            We sent a 6-digit verification code to <strong>{{ $email }}</strong>.
        </p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small py-2">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('otp.verify') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label for="otp" class="form-label fw-medium small">6-Digit OTP Code</label>
            <input id="otp" type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   required autofocus autocomplete="one-time-code"
                   class="form-control form-control-lg text-center fw-bold @error('otp') is-invalid @enderror"
                   style="letter-spacing: 0.45em;" placeholder="000000">
            @error('otp')
                <div class="invalid-feedback text-center">{{ $message }}</div>
            @enderror
            <div class="form-text text-center">Code expires in 10 minutes.</div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            <i class="bi bi-check2-circle me-1"></i>Verify &amp; Continue
        </button>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <form method="POST" action="{{ route('otp.resend') }}">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold" style="color: #8c621e;">
                <i class="bi bi-arrow-repeat me-1"></i>Resend OTP
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-muted text-decoration-none p-0">
                Log Out
            </button>
        </form>
    </div>
@endsection
