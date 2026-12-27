@extends('layouts.guest')

@section('title', 'Verify Email — ' . config('app.name'))

@section('content')
    <h1 class="h4 fw-bold mb-1">Verify your email</h1>
    <p class="text-muted small mb-4">
        Thanks for signing up! Please verify your email address by clicking the link we just sent you.
    </p>

    @if (session('status') === 'verification-link-sent')
        <div class="alert alert-success small py-2">
            A new verification link has been sent to the email address you provided during registration.
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center gap-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm px-3">Resend Verification Email</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link text-secondary btn-sm text-decoration-none">Log Out</button>
        </form>
    </div>
@endsection
