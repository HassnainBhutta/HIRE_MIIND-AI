@extends('layouts.guest')

@section('title', 'Register — ' . config('app.name'))

@section('content')
    @php
        $selectedRole = old('role', 'candidate');
    @endphp

    <h1 class="h4 fw-bold mb-1">Create your account</h1>
    <p class="text-muted small mb-4">Choose your account type to get started with {{ config('app.name') }}.</p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        {{-- Role Selector --}}
        <div class="mb-3">
            <label class="form-label fw-medium small d-block mb-2">Register as <span class="text-danger">*</span></label>
            <div class="row g-2">
                <div class="col-6">
                    <input type="radio" class="btn-check" name="role" id="role_candidate" value="candidate"
                           @checked($selectedRole === 'candidate')>
                    <label class="btn btn-outline-primary w-100 py-2 px-2 text-start d-flex align-items-center gap-2 h-100"
                           for="role_candidate">
                        <i class="bi bi-person-badge fs-5 flex-shrink-0"></i>
                        <span class="lh-sm">
                            <span class="d-block fw-semibold small">Job Seeker</span>
                            <span class="d-block opacity-75" style="font-size: 0.7rem;">Candidate</span>
                        </span>
                    </label>
                </div>
                <div class="col-6">
                    <input type="radio" class="btn-check" name="role" id="role_recruiter" value="recruiter"
                           @checked($selectedRole === 'recruiter')>
                    <label class="btn btn-outline-primary w-100 py-2 px-2 text-start d-flex align-items-center gap-2 h-100"
                           for="role_recruiter">
                        <i class="bi bi-building fs-5 flex-shrink-0"></i>
                        <span class="lh-sm">
                            <span class="d-block fw-semibold small">Company</span>
                            <span class="d-block opacity-75" style="font-size: 0.7rem;">Recruiter</span>
                        </span>
                    </label>
                </div>
            </div>
            @error('role')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        {{-- Conditional Company Name Field (Recruiter Only) --}}
        <div class="mb-3 {{ $selectedRole === 'recruiter' ? '' : 'd-none' }}" id="company_name_group">
            <label for="company_name" class="form-label fw-medium small">
                Company Name <span class="text-danger">*</span>
            </label>
            <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}"
                   autocomplete="organization" @required($selectedRole === 'recruiter')
                   class="form-control @error('company_name') is-invalid @enderror"
                   placeholder="e.g. TechCorp Solutions">
            @error('company_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="name" class="form-label fw-medium small">Full Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="form-control @error('name') is-invalid @enderror" placeholder="Ali Raza">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-medium small">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-medium small">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="form-control @error('password') is-invalid @enderror" placeholder="At least 8 characters">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label fw-medium small">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="form-control @error('password_confirmation') is-invalid @enderror" placeholder="Repeat password">
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            <i class="bi bi-person-plus me-1"></i>Register
        </button>
    </form>

    <hr class="my-4">
    <p class="text-center small text-muted mb-0">
        Already registered?
        <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Log in</a>
    </p>

    <script>
        (function () {
            const candidateRadio = document.getElementById('role_candidate');
            const recruiterRadio = document.getElementById('role_recruiter');
            const companyGroup = document.getElementById('company_name_group');
            const companyInput = document.getElementById('company_name');

            function syncCompanyField() {
                const isRecruiter = recruiterRadio.checked;
                companyGroup.classList.toggle('d-none', !isRecruiter);
                companyInput.required = isRecruiter;
                if (!isRecruiter) {
                    companyInput.setCustomValidity('');
                }
            }

            candidateRadio.addEventListener('change', syncCompanyField);
            recruiterRadio.addEventListener('change', syncCompanyField);
            syncCompanyField();
        })();
    </script>
@endsection
