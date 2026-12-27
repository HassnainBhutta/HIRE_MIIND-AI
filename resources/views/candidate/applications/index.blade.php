@extends('layouts.app')

@section('title', 'My Applications — ' . config('app.name'))

@section('header')
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h4 fw-bold mb-1">My Applications</h1>
            <p class="text-muted small mb-0">
                CV analysis runs instantly upon upload. Qualified candidates can start their AI interview right away.
            </p>
        </div>
        <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-search me-1"></i>Browse Open Jobs
        </a>
    </div>
@endsection

@section('content')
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

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-muted">Total Applied</div>
                <div class="fs-3 fw-bold">{{ $totalApplications }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-muted">In Review</div>
                <div class="fs-3 fw-bold text-primary">{{ $stageCounts['applied'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-muted">Shortlisted / Interview</div>
                <div class="fs-3 fw-bold text-info">
                    {{ ($stageCounts['shortlisted'] ?? 0) + ($stageCounts['interview_pending'] ?? 0) + ($stageCounts['interviewed'] ?? 0) }}
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-muted">Hired</div>
                <div class="fs-3 fw-bold text-success">{{ $stageCounts['hired'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white py-3 fw-bold">
            Application History
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Position</th>
                        <th>Company</th>
                        <th>AI Match</th>
                        <th>Current Stage</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>
                                <a href="{{ route('jobs.show', $application->job) }}" class="fw-semibold text-decoration-none text-dark">
                                    {{ $application->job->title }}
                                </a>
                                <div class="small text-muted">
                                    Job Status:
                                    <span class="text-capitalize {{ $application->job->status === 'open' ? 'text-success' : 'text-secondary' }}">
                                        {{ $application->job->status }}
                                    </span>
                                </div>
                            </td>
                            <td class="small text-muted">
                                {{ $application->job->recruiter->company_name ?? $application->job->recruiter->name }}
                            </td>
                            <td>
                                @if (! is_null($application->ai_match_score))
                                    <span class="badge rounded-pill {{ $application->ai_match_score >= $application->job->min_match_score ? 'text-bg-success' : 'text-bg-secondary' }}"
                                          title="{{ $application->ai_summary }}">
                                        {{ $application->ai_match_score }}%
                                    </span>
                                    <div class="text-muted" style="font-size: 0.7rem;">
                                        Min {{ $application->job->min_match_score }}%
                                    </div>
                                @else
                                    <span class="badge rounded-pill text-bg-light border text-muted">Pending</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $stageBadges[$application->stage] ?? 'text-bg-secondary' }}">
                                    {{ ucwords(str_replace('_', ' ', $application->stage)) }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $application->created_at->format('M d, Y') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @if ($application->interview && $application->interview->status !== 'completed')
                                        <a href="{{ route('interview.show', $application->interview->access_token) }}" class="btn btn-sm btn-primary">
                                            <i class="bi bi-chat-dots me-1"></i>
                                            {{ $application->interview->status === 'in_progress' ? 'Resume Interview' : 'Start Interview' }}
                                        </a>
                                    @elseif ($application->interview && $application->interview->status === 'completed')
                                        <span class="badge text-bg-success align-self-center px-2 py-2">
                                            <i class="bi bi-check-circle me-1"></i>Interview Completed
                                        </span>
                                    @endif
                                    <a href="{{ route('applications.cv.download', $application) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>Download CV
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-text fs-2 d-block mb-2"></i>
                                You haven't applied for any jobs yet.
                                <div class="mt-2">
                                    <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-sm">Explore Open Jobs</a>
                                </div>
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
@endsection
