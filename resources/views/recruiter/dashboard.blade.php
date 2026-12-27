@extends('layouts.app')

@section('title', 'Recruiter Dashboard — ' . config('app.name'))

@section('header')
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">Recruiter Dashboard</h1>
            <p class="text-muted small mb-0">
                {{ Auth::user()->company_name ?? Auth::user()->name }} &mdash; manage your job postings and applicants.
            </p>
        </div>
        <a href="{{ route('recruiter.jobs.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Post New Job
        </a>
    </div>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="hm-stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-briefcase"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Jobs</div>
                        <div class="fs-3 fw-bold lh-1">{{ $totalJobs }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="hm-stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Open Jobs</div>
                        <div class="fs-3 fw-bold lh-1">{{ $openJobs }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="hm-stat-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-lock"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Closed Jobs</div>
                        <div class="fs-3 fw-bold lh-1">{{ $closedJobs }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="hm-stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Applications</div>
                        <div class="fs-3 fw-bold lh-1">{{ $totalApplications }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Recent Job Postings</h2>
            <a href="{{ route('recruiter.jobs.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Min Exp</th>
                        <th>Min Score</th>
                        <th class="text-center">Applications</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentJobs as $job)
                        <tr>
                            <td>
                                <a href="{{ route('recruiter.jobs.show', $job) }}" class="fw-semibold text-decoration-none text-dark">
                                    {{ $job->title }}
                                </a>
                                <div class="small text-muted">Posted {{ $job->created_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                                    {{ $job->status }}
                                </span>
                            </td>
                            <td class="small">{{ $job->min_experience_years }} yrs</td>
                            <td class="small">{{ $job->min_match_score }}%</td>
                            <td class="text-center">
                                <span class="badge rounded-pill text-bg-light border text-dark">
                                    {{ $job->applications_count }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('recruiter.jobs.show', $job) }}" class="btn btn-outline-primary" title="View & Applications">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('recruiter.jobs.edit', $job) }}" class="btn btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-briefcase fs-2 d-block mb-2"></i>
                                You haven't posted any jobs yet.
                                <div class="mt-2">
                                    <a href="{{ route('recruiter.jobs.create') }}" class="btn btn-primary btn-sm">Create Your First Job</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
