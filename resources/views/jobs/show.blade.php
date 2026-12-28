@extends('layouts.app')

@section('title', $job->title . ' — ' . config('app.name'))

@push('meta')
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $job->title }} — {{ $job->recruiter->company_name ?? config('app.name') }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($job->description), 160) }}">
    <meta property="og:url" content="{{ route('jobs.show', $job) }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
@endpush

@section('header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <a href="{{ route('jobs.index') }}" class="small text-decoration-none text-muted d-inline-block mb-1">
                <i class="bi bi-arrow-left me-1"></i>Back to Job Board
            </a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h4 fw-bold mb-0">{{ $job->title }}</h1>
                <span class="badge rounded-pill {{ $job->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }} text-capitalize">
                    {{ $job->status }}
                </span>
            </div>
            <div class="small text-muted mt-1">
                <i class="bi bi-building me-1"></i>{{ $job->recruiter->company_name ?? $job->recruiter->name }}
                &middot; Posted {{ $job->created_at->diffForHumans() }}
            </div>
        </div>
        <div>
            <button type="button" class="btn btn-outline-primary btn-sm" id="copy-public-job-link"
                    data-url="{{ route('jobs.show', $job) }}">
                <i class="bi bi-share me-1"></i><span>Copy Job Link</span>
            </button>
        </div>
    </div>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">About this Role</h2>
                <div class="text-secondary lh-lg" style="white-space: pre-line;">{{ $job->description }}</div>
            </div>

            <div class="card p-4">
                <h2 class="h5 fw-bold mb-3">Required Skills</h2>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($job->required_skills ?? [] as $skill)
                        <span class="badge hm-skill-badge rounded-pill px-3 py-2">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 mb-4">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Role Highlights</h2>
                <ul class="list-unstyled small mb-0">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted"><i class="bi bi-award me-2"></i>Min Experience</span>
                        <span class="fw-semibold">{{ $job->min_experience_years }} years</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted"><i class="bi bi-graph-up me-2"></i>Min Match Score</span>
                        <span class="fw-semibold">{{ $job->min_match_score }}%</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted"><i class="bi bi-people me-2"></i>Applicants</span>
                        <span class="fw-semibold">{{ $job->applications_count }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted"><i class="bi bi-calendar3 me-2"></i>Posted</span>
                        <span class="fw-semibold">{{ $job->created_at->format('M d, Y') }}</span>
                    </li>
                </ul>
            </div>

            <div class="card p-4 border-primary border-opacity-25">
                <h2 class="h5 fw-bold mb-3"><i class="bi bi-send me-2 text-primary"></i>Apply Now</h2>

                @if ($job->status !== 'open')
                    <div class="alert alert-secondary small mb-0">
                        <i class="bi bi-lock-fill me-1"></i>
                        This position is currently <strong>closed</strong> and not accepting new applications.
                    </div>
                @elseif (auth()->guest())
                    <p class="small text-muted mb-3">
                        Sign in or create a candidate account to upload your PDF resume and apply for this position.
                    </p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('login') }}" class="btn btn-primary">Log In to Apply</a>
                        <a href="{{ route('register') }}" class="btn btn-outline-primary">Create Candidate Account</a>
                    </div>
                @elseif (! Auth::user()->isCandidate())
                    <div class="alert alert-info small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        You are signed in as <strong>{{ Auth::user()->role }}</strong>. Only candidate accounts can submit job applications.
                    </div>
                    @if (Auth::user()->isAdmin() || (int) $job->recruiter_id === (int) Auth::id())
                        <a href="{{ route('recruiter.jobs.show', $job) }}" class="btn btn-outline-primary btn-sm mt-3 w-100">
                            <i class="bi bi-people me-1"></i>Manage Applicants
                        </a>
                    @endif
                @elseif ($existingApplication)
                    <div class="alert alert-success small">
                        <div class="fw-semibold mb-1"><i class="bi bi-check-circle-fill me-1"></i>You have already applied!</div>
                        <div>Submitted on {{ $existingApplication->created_at->format('M d, Y') }}</div>
                        <div class="mt-2">
                            Current Stage:
                            <span class="badge text-bg-primary">{{ ucwords(str_replace('_', ' ', $existingApplication->stage)) }}</span>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="{{ route('applications.cv.download', $existingApplication) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-file-earmark-pdf me-1"></i>Download Submitted CV
                        </a>
                        <a href="{{ route('candidate.applications.index') }}" class="btn btn-primary btn-sm">
                            View My Applications
                        </a>
                    </div>
                @else
                    <p class="small text-muted mb-3">
                        Upload your latest resume in <strong>PDF format</strong> (max 5 MB).
                    </p>
                    <form method="POST" action="{{ route('candidate.applications.store', $job) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="cv" class="form-label small fw-medium">Resume / CV (PDF only) <span class="text-danger">*</span></label>
                            <input type="file" id="cv" name="cv" accept=".pdf,application/pdf" required
                                   class="form-control @error('cv') is-invalid @enderror">
                            <div class="form-text">Accepted: PDF &middot; Maximum file size: 5 MB.</div>
                            @error('cv')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
                            <i class="bi bi-upload me-1"></i>Submit Application
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('copy-public-job-link')?.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(this.dataset.url);
                const label = this.querySelector('span');
                if (label) {
                    label.textContent = 'Link Copied!';
                    setTimeout(() => (label.textContent = 'Copy Job Link'), 2000);
                }
            } catch {}
        });
    </script>
@endpush
