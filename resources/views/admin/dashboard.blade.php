@extends('layouts.app')

@section('title', 'Admin Overview — ' . config('app.name'))

@section('header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 fw-bold mb-1">Admin Overview</h1>
            <p class="text-muted small mb-0">Platform-wide users, job postings, and application activity.</p>
        </div>
        <a href="{{ route('recruiter.jobs.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-kanban me-1"></i>Manage All Jobs
        </a>
    </div>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Total Users</div>
                <div class="fs-3 fw-bold">{{ $stats['totalUsers'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Recruiters</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['recruiters'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Candidates</div>
                <div class="fs-3 fw-bold text-info">{{ $stats['candidates'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Total Jobs</div>
                <div class="fs-3 fw-bold">{{ $stats['totalJobs'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Open Jobs</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['openJobs'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card p-3 text-center h-100">
                <div class="text-muted small">Applications</div>
                <div class="fs-3 fw-bold text-warning">{{ $stats['totalApplications'] }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-white py-3 fw-bold">Recent Jobs</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Title</th>
                                <th>Company</th>
                                <th>Status</th>
                                <th class="text-center">Apps</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentJobs as $job)
                                <tr>
                                    <td>
                                        <a href="{{ route('recruiter.jobs.show', $job) }}" class="text-decoration-none fw-semibold text-dark">
                                            {{ $job->title }}
                                        </a>
                                    </td>
                                    <td class="small text-muted">{{ $job->recruiter->company_name ?? $job->recruiter->name }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                                            {{ $job->status }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $job->applications_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4 text-muted">No jobs yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header bg-white py-3 fw-bold">Recent Users</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentUsers as $user)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $user->name }}</div>
                                        <div class="small text-muted">{{ $user->email }}</div>
                                    </td>
                                    <td>
                                        <span class="badge text-bg-light border text-dark text-uppercase">{{ $user->role }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
