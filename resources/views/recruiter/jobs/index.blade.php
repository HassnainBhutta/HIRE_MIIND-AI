@extends('layouts.app')

@section('title', 'Manage Jobs — ' . config('app.name'))

@section('header')
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ Auth::user()->isAdmin() ? 'All Job Postings' : 'My Job Postings' }}</h1>
            <p class="text-muted small mb-0">Create, edit, open/close, and review applicants for your roles.</p>
        </div>
        <a href="{{ route('recruiter.jobs.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Post New Job
        </a>
    </div>
@endsection

@section('content')
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('recruiter.jobs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="search" class="form-label small fw-medium mb-1">Search by Title</label>
                <input type="text" id="search" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="e.g. Laravel Developer">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-medium mb-1">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="open" @selected(request('status') === 'open')>Open</option>
                    <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="{{ route('recruiter.jobs.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Job Title</th>
                        <th>Skills</th>
                        <th>Status</th>
                        <th>Requirements</th>
                        <th class="text-center">Applications</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jobs as $job)
                        <tr>
                            <td>
                                <a href="{{ route('recruiter.jobs.show', $job) }}" class="fw-semibold text-decoration-none text-dark">
                                    {{ $job->title }}
                                </a>
                                <div class="small text-muted">
                                    @if (Auth::user()->isAdmin())
                                        {{ $job->recruiter->company_name ?? $job->recruiter->name }} &middot;
                                    @endif
                                    {{ $job->created_at->format('M d, Y') }}
                                </div>
                            </td>
                            <td style="max-width: 240px;">
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach (array_slice($job->required_skills ?? [], 0, 3) as $skill)
                                        <span class="badge hm-skill-badge rounded-pill">{{ $skill }}</span>
                                    @endforeach
                                    @if (count($job->required_skills ?? []) > 3)
                                        <span class="badge text-bg-light border rounded-pill">+{{ count($job->required_skills) - 3 }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                                    {{ $job->status }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                {{ $job->min_experience_years }}+ yrs &middot; {{ $job->min_match_score }}% match
                            </td>
                            <td class="text-center">
                                <a href="{{ route('recruiter.jobs.show', $job) }}" class="badge rounded-pill text-bg-primary text-decoration-none">
                                    {{ $job->applications_count }}
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('recruiter.jobs.show', $job) }}" class="btn btn-sm btn-outline-primary" title="View Applicants">
                                        <i class="bi bi-people"></i>
                                    </a>
                                    <a href="{{ route('recruiter.jobs.edit', $job) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('recruiter.jobs.toggle-status', $job) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $job->status === 'open' ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                title="{{ $job->status === 'open' ? 'Close Job' : 'Reopen Job' }}">
                                            <i class="bi {{ $job->status === 'open' ? 'bi-lock' : 'bi-unlock' }}"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('recruiter.jobs.destroy', $job) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this job posting and all its applications?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                No matching job postings found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jobs->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
@endsection
