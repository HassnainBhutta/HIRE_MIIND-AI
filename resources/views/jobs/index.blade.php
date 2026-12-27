@extends('layouts.app')

@section('title', 'Browse Jobs — ' . config('app.name'))

@section('header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">Job Board</h1>
            <p class="text-muted small mb-0">Discover open engineering roles and apply with your PDF resume.</p>
        </div>
        @auth
            @if (Auth::user()->isCandidate())
                <a href="{{ route('candidate.applications.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-text me-1"></i>My Applications
                </a>
            @elseif (Auth::user()->isRecruiter())
                <a href="{{ route('recruiter.jobs.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Post New Job
                </a>
            @endif
        @endauth
    </div>
@endsection

@section('content')
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('jobs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="search" class="form-label small fw-medium mb-1">Search Keywords</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="search" name="search" value="{{ $search }}"
                           class="form-control border-start-0" placeholder="Search by title, description, or skill (e.g. Laravel)...">
                </div>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-medium mb-1">Job Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="open" @selected($status === 'open')>Open Only</option>
                    <option value="closed" @selected($status === 'closed')>Closed Only</option>
                    <option value="all" @selected($status === 'all')>All Jobs</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Search
                </button>
                <a href="{{ route('jobs.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 small text-muted">
        <div>Showing <strong>{{ $jobs->count() }}</strong> of <strong>{{ $jobs->total() }}</strong> jobs</div>
        @if ($search !== '')
            <div>Filtered by: <span class="badge text-bg-light border text-dark">"{{ $search }}"</span></div>
        @endif
    </div>

    <div class="row g-4">
        @forelse ($jobs as $job)
            <div class="col-md-6 col-lg-4">
                <div class="card hm-card-hover h-100 p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                            {{ $job->status }}
                        </span>
                        @if (in_array($job->id, $appliedJobIds, true))
                            <span class="badge rounded-pill text-bg-primary">
                                <i class="bi bi-check-lg me-1"></i>Applied
                            </span>
                        @endif
                    </div>

                    <h2 class="h5 fw-semibold mb-1">
                        <a href="{{ route('jobs.show', $job) }}" class="text-decoration-none text-dark">
                            {{ $job->title }}
                        </a>
                    </h2>
                    <div class="small text-muted mb-3">
                        <i class="bi bi-building me-1"></i>{{ $job->recruiter->company_name ?? $job->recruiter->name }}
                    </div>

                    <p class="small text-secondary mb-3">
                        {{ \Illuminate\Support\Str::limit($job->description, 120) }}
                    </p>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach (array_slice($job->required_skills ?? [], 0, 4) as $skill)
                            <span class="badge hm-skill-badge rounded-pill">{{ $skill }}</span>
                        @endforeach
                        @if (count($job->required_skills ?? []) > 4)
                            <span class="badge text-bg-light border rounded-pill">+{{ count($job->required_skills) - 4 }}</span>
                        @endif
                    </div>

                    <div class="mt-auto pt-3 border-top">
                        <div class="d-flex justify-content-between small text-muted mb-3">
                            <span><i class="bi bi-award me-1"></i>{{ $job->min_experience_years }}+ yrs</span>
                            <span><i class="bi bi-graph-up me-1"></i>Min {{ $job->min_match_score }}%</span>
                        </div>
                        <a href="{{ route('jobs.show', $job) }}" class="btn btn-outline-primary btn-sm w-100">
                            View Details &amp; Apply <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card p-5 text-center text-muted">
                    <i class="bi bi-search fs-1 mb-2"></i>
                    <h3 class="h6 fw-semibold text-dark">No jobs match your criteria</h3>
                    <p class="small mb-3">Try clearing your search keyword or changing the status filter.</p>
                    <div>
                        <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-sm">View Open Jobs</a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($jobs->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $jobs->links() }}
        </div>
    @endif
@endsection
