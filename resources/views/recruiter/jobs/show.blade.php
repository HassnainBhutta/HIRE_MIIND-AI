@extends('layouts.app')

@section('title', $job->title . ' — Recruiter ATS Board')

@section('header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold mb-0">{{ $job->title }}</h1>
                <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                    {{ $job->status }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                Posted by {{ $job->recruiter->company_name ?? $job->recruiter->name }} &middot;
                {{ $job->created_at->format('M d, Y') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="copy-recruiter-job-link"
                    data-url="{{ route('jobs.show', $job) }}">
                <i class="bi bi-link-45deg me-1"></i><span>Copy Share Link</span>
            </button>
            <a href="{{ route('jobs.show', $job) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Public Page
            </a>
            <a href="{{ route('recruiter.jobs.edit', $job) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i>Edit
            </a>
            <form method="POST" action="{{ route('recruiter.jobs.toggle-status', $job) }}" class="d-inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $job->status === 'open' ? 'btn-warning' : 'btn-success' }}">
                    <i class="bi {{ $job->status === 'open' ? 'bi-lock' : 'bi-unlock' }} me-1"></i>
                    {{ $job->status === 'open' ? 'Close Job' : 'Reopen Job' }}
                </button>
            </form>
            <form method="POST" action="{{ route('recruiter.jobs.destroy', $job) }}" class="d-inline"
                  onsubmit="return confirm('Delete this job posting and all its applications?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i>Delete
                </button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card p-4 h-100">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Job Description</h2>
                <div class="text-secondary" style="white-space: pre-line;">{{ $job->description }}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card p-4 h-100">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Requirements</h2>
                <ul class="list-unstyled small mb-3">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Min Experience</span>
                        <span class="fw-semibold">{{ $job->min_experience_years }} years</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Min Match Score</span>
                        <span class="fw-semibold">{{ $job->min_match_score }}%</span>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted">Total Applicants</span>
                        <span class="fw-semibold">{{ $applications->total() }}</span>
                    </li>
                </ul>
                <h3 class="h6 fw-bold text-uppercase text-muted mb-2">Required Skills</h3>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($job->required_skills ?? [] as $skill)
                        <span class="badge hm-skill-badge rounded-pill">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @php
        $viteReady = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp

    @if ($viteReady)
        {{-- Interactive React ATS Board --}}
        <div
            id="ats-board-root"
            data-job-id="{{ $job->id }}"
            data-job-title="{{ $job->title }}"
            data-min-match-score="{{ $job->min_match_score }}"
            data-applications-url="{{ route('recruiter.api.jobs.applications.index', $job) }}"
            data-stage-url-template="{{ url('/recruiter/api/applications/__ID__/stage') }}"
            data-notes-url-template="{{ url('/recruiter/api/applications/__ID__/notes') }}"
            data-analysis-url-template="{{ url('/recruiter/api/applications/__ID__/analysis') }}"
            data-reanalyze-url-template="{{ url('/recruiter/api/applications/__ID__/reanalyze') }}"
            data-export-url="{{ route('recruiter.jobs.export', $job) }}"
            data-csrf-token="{{ csrf_token() }}"
        ></div>

        @push('scripts')
            <script>
                document.getElementById('copy-recruiter-job-link')?.addEventListener('click', async function () {
                    try {
                        await navigator.clipboard.writeText(this.dataset.url);
                        const label = this.querySelector('span');
                        if (label) {
                            label.textContent = 'Copied!';
                            setTimeout(() => (label.textContent = 'Copy Share Link'), 2000);
                        }
                    } catch {}
                });
            </script>
            @viteReactRefresh
            @vite('resources/js/ats-board.jsx')
        @endpush
    @else
        {{-- Graceful server-rendered fallback until Vite assets are built (npm install && npm run build) --}}
        <div class="alert alert-info d-flex align-items-start gap-2 small shadow-sm mb-3">
            <i class="bi bi-info-circle-fill mt-1"></i>
            <div>
                <strong>Interactive React ATS Board is configured and ready.</strong>
                Install Node.js and run <code>npm install &amp;&amp; npm run build</code> to activate the live Kanban board, skill chips, and AI analysis modal. Showing the standard table view in the meantime.
            </div>
        </div>

        @php
            $stageBadges = [
                'applied' => 'text-bg-primary',
                'shortlisted' => 'text-bg-info',
                'interview_pending' => 'text-bg-warning',
                'interviewed' => 'text-bg-dark',
                'rejected' => 'text-bg-danger',
                'hired' => 'text-bg-success',
            ];
        @endphp

        <div class="card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-people me-2 text-primary"></i>Applications ({{ $applications->total() }})
                </h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th>Candidate</th>
                            <th>Email</th>
                            <th>AI Match</th>
                            <th>Stage</th>
                            <th>Applied At</th>
                            <th class="text-end">Resume</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td class="fw-semibold">{{ $application->candidate->name }}</td>
                                <td class="small text-muted">{{ $application->candidate->email }}</td>
                                <td>
                                    @if (! is_null($application->ai_match_score))
                                        <span class="badge rounded-pill {{ $application->ai_match_score >= $job->min_match_score ? 'text-bg-success' : 'text-bg-secondary' }}"
                                              title="{{ $application->ai_summary }}">
                                            {{ $application->ai_match_score }}%
                                        </span>
                                    @else
                                        <span class="badge rounded-pill text-bg-light border text-muted">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $stageBadges[$application->stage] ?? 'text-bg-secondary' }}">
                                        {{ ucwords(str_replace('_', ' ', $application->stage)) }}
                                    </span>
                                </td>
                                <td class="small text-muted">{{ $application->created_at->format('M d, Y h:i A') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('applications.cv.download', $application) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>Download CV
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    No applications received for this job yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($applications->hasPages())
                <div class="card-footer bg-white py-3">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
