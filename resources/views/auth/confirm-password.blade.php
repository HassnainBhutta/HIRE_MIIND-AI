@extends('layouts.guest')

@section('title', 'Confirm Password — ' . config('app.name'))

@section('content')
    <h1 class="h4 fw-bold mb-1">Confirm password</h1>
    <p class="text-muted small mb-4">This is a secure area. Please confirm your password before continuing.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-4">
            <label for="password" class="form-label fw-medium small">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">Confirm</button>
    </form>
@endsection
