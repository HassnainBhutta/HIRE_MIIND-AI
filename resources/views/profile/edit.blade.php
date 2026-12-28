@extends('layouts.app')

@section('title', 'Profile Settings — ' . config('app.name'))

@section('header')
    <h1 class="h4 fw-bold mb-0"><i class="bi bi-person-gear me-2 text-primary"></i>Profile Settings</h1>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4 mb-4">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="card p-4 mb-4">
                @include('profile.partials.update-password-form')
            </div>

            <div class="card border-danger border-opacity-25 p-4">
                @include('profile.partials.delete-user-form')
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4">
                <h2 class="h6 fw-semibold text-uppercase text-muted mb-3">Account Summary</h2>
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if (Auth::user()->avatarUrl())
                        <img src="{{ Auth::user()->avatarUrl() }}" alt="{{ Auth::user()->name }}"
                             class="rounded-circle border object-fit-cover flex-shrink-0"
                             style="width: 52px; height: 52px;">
                    @else
                        <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center fw-bold fs-4 flex-shrink-0"
                             style="width: 52px; height: 52px; color: #1c120c;">
                            {{ Auth::user()->initial() }}
                        </div>
                    @endif
                    <div>
                        <div class="fw-semibold">{{ Auth::user()->name }}</div>
                        <div class="small text-muted">{{ Auth::user()->email }}</div>
                    </div>
                </div>
                <div class="border-top pt-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Role</span>
                        <span class="badge text-bg-primary text-uppercase">{{ Auth::user()->role }}</span>
                    </div>
                    @if (Auth::user()->company_name)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Company</span>
                            <span class="fw-medium">{{ Auth::user()->company_name }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
