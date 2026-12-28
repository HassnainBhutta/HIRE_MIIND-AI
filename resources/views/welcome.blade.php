@extends('layouts.app')

@section('title', config('app.name') . ' — AI-Powered CV Filtration & Automated Interviews')

@section('fullwidth')
    @php
        $viteReady = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp

    {{-- Clean, Executive Walnut & Gold Hero Section --}}
    <section class="hm-hero py-5 border-bottom border-warning border-opacity-25">
        <div class="container py-lg-5">
            @include('layouts.partials.alerts')

            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="text-uppercase fw-semibold small mb-3" style="letter-spacing: 0.12em; color: #e6c27a;">
                        Smart HR &amp; Automated Recruitment
                    </div>

                    <h1 class="display-5 fw-bold lh-sm mb-3 text-white">
                        AI-Powered <span class="hm-text-gradient">CV Filtration</span> &amp; Automated Interviews.
                    </h1>

                    <p class="lead mb-4" style="color: #d6c8b8; max-width: 560px;">
                        Screen PDF resumes in seconds, rank candidates by verified skill fit, and run structured 6-question AI interviews—built for modern hiring teams.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        @guest
                            <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-lg px-4 shadow-sm">
                                Explore Open Roles <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4" style="border-color: rgba(230, 194, 122, 0.45); color: #faf7f2;">
                                Recruiter Portal
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg px-4 shadow-sm">
                                Open My Portal <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                            <a href="{{ route('jobs.index') }}" class="btn btn-outline-light btn-lg px-4" style="border-color: rgba(230, 194, 122, 0.45); color: #faf7f2;">
                                Browse Jobs
                            </a>
                        @endguest
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4 pt-3 border-top small" style="border-color: rgba(230, 194, 122, 0.18) !important; color: #c7b6a3;">
                        <span><strong class="text-white">{{ $openJobsCount ?? 0 }}</strong> Open Roles</span>
                        <span>&middot;</span>
                        <span><strong class="text-white">{{ $companiesCount ?? 0 }}</strong> Hiring Teams</span>
                        <span>&middot;</span>
                        <span>Instant AI CV Screening</span>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="hero-3d-stage">
                        {{-- Graceful Gold/Amber Neural Sphere Fallback --}}
                        <div class="hero-3d-fallback" aria-hidden="true">
                            <svg class="hm-orbit-svg" viewBox="0 0 360 360" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <radialGradient id="coreGlow" cx="50%" cy="50%" r="50%">
                                        <stop offset="0%" stop-color="#c89b3c" stop-opacity="0.45" />
                                        <stop offset="60%" stop-color="#d97706" stop-opacity="0.12" />
                                        <stop offset="100%" stop-color="#1c120c" stop-opacity="0" />
                                    </radialGradient>
                                </defs>
                                <circle cx="180" cy="180" r="145" fill="url(#coreGlow)" />
                                <circle cx="180" cy="180" r="118" stroke="#c89b3c" stroke-opacity="0.35" stroke-dasharray="6 8" />
                                <ellipse cx="180" cy="180" rx="132" ry="54" transform="rotate(-24 180 180)" stroke="#f59e0b" stroke-opacity="0.4" />
                                <ellipse cx="180" cy="180" rx="132" ry="54" transform="rotate(34 180 180)" stroke="#fde68a" stroke-opacity="0.3" />
                                <ellipse cx="180" cy="180" rx="92" ry="92" stroke="#d97706" stroke-opacity="0.25" />
                                <g fill="#f3d27a">
                                    <circle cx="180" cy="62" r="5" />
                                    <circle cx="290" cy="148" r="4" />
                                    <circle cx="256" cy="272" r="5" />
                                    <circle cx="102" cy="276" r="4" />
                                    <circle cx="72" cy="138" r="5" />
                                    <circle cx="180" cy="180" r="8" fill="#f59e0b" />
                                </g>
                                <g stroke="#e6c27a" stroke-opacity="0.25" stroke-width="1">
                                    <line x1="180" y1="180" x2="180" y2="62" />
                                    <line x1="180" y1="180" x2="290" y2="148" />
                                    <line x1="180" y1="180" x2="256" y2="272" />
                                    <line x1="180" y1="180" x2="102" y2="276" />
                                    <line x1="180" y1="180" x2="72" y2="138" />
                                    <line x1="180" y1="62" x2="290" y2="148" />
                                    <line x1="290" y1="148" x2="256" y2="272" />
                                    <line x1="102" y1="276" x2="72" y2="138" />
                                </g>
                            </svg>
                        </div>

                        {{-- Three.js Interactive Canvas --}}
                        <div id="hero-3d-canvas" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How It Works (3-Step Section) --}}
    <section class="py-5 bg-white border-bottom">
        <div class="container py-lg-3">
            <div class="text-center mx-auto mb-5" style="max-width: 620px;">
                <span class="badge hm-skill-badge rounded-pill px-3 py-2 mb-2">How It Works</span>
                <h2 class="h2 fw-bold mb-2">From Resume Upload to Shortlist in Minutes</h2>
                <p class="text-muted mb-0">
                    An automated, transparent workflow built for modern HR teams and busy candidates.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card hm-card-hover h-100 p-4 border-0" style="background-color: #faf7f2;">
                        <div class="hm-step-number mb-3">1</div>
                        <h3 class="h5 fw-bold mb-2">Post Role &amp; Apply</h3>
                        <p class="text-secondary small mb-0">
                            Recruiters define required skills, experience, and minimum match score. Candidates apply effortlessly by uploading their PDF resume (max 5 MB).
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card hm-card-hover h-100 p-4 border-0" style="background-color: #faf7f2;">
                        <div class="hm-step-number mb-3">2</div>
                        <h3 class="h5 fw-bold mb-2">AI CV Filtration</h3>
                        <p class="text-secondary small mb-0">
                            Our AI parses the PDF instantly and scores the candidate against job requirements—extracting matched skills, gaps, and a concise 2-line HR summary.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card hm-card-hover h-100 p-4 border-0" style="background-color: #faf7f2;">
                        <div class="hm-step-number mb-3">3</div>
                        <h3 class="h5 fw-bold mb-2">Automated Interview &amp; ATS</h3>
                        <p class="text-secondary small mb-0">
                            Qualified candidates receive a private 6-question AI interview link. Completed transcripts generate a scored Hire / No Hire report inside your ATS board.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Feature Highlights --}}
    <section class="py-5">
        <div class="container py-lg-3">
            <div class="text-center mx-auto mb-5" style="max-width: 620px;">
                <span class="badge hm-skill-badge rounded-pill px-3 py-2 mb-2">Platform Capabilities</span>
                <h2 class="h2 fw-bold mb-2">Built for Speed, Accuracy &amp; Security</h2>
                <p class="text-muted mb-0">
                    Every layer—from PDF parsing to role-based authorization—is engineered cleanly on Laravel, MySQL, Bootstrap 5, and React.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Smart PDF Parsing</h3>
                        <p class="small text-muted mb-0">
                            Strict PDF MIME validation, secure storage, and resilient text extraction that handles unreadable scans gracefully.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-cpu"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Dual LLM Support</h3>
                        <p class="small text-muted mb-0">
                            Switch seamlessly between Gemini and OpenAI via <code>.env</code>, with strict JSON validation and safe Demo Mode fallback.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-kanban"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Interactive React ATS</h3>
                        <p class="small text-muted mb-0">
                            Live search, stage tabs, score-range filters, Kanban/card views, skill chips, and reload-free stage switching.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">24/7 AI Interviewer</h3>
                        <p class="small text-muted mb-0">
                            Distraction-free React interview room asking targeted technical and behavioral questions with real-time progress tracking.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-clipboard-data"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Structured Hiring Reports</h3>
                        <p class="small text-muted mb-0">
                            Automatic scoring (0–100) with Strengths, Weaknesses, and clear Hire / No Hire recommendations for recruiters.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hm-card-hover h-100 p-4 bg-white">
                        <div class="hm-stat-icon mb-3" style="background-color: #fef3c7; color: #92400e;">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Role &amp; Token Security</h3>
                        <p class="small text-muted mb-0">
                            Strict middleware separating Admin, Recruiter, and Candidate portals, authorized CV downloads, and unique interview tokens.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Latest Open Positions --}}
    <section class="py-5 bg-white border-top border-bottom">
        <div class="container py-lg-2">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                <div>
                    <h2 class="h3 fw-bold mb-1">Latest Open Positions</h2>
                    <p class="text-muted small mb-0">Apply in seconds with your PDF resume.</p>
                </div>
                <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary btn-sm">
                    View All Open Jobs <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                @forelse ($latestJobs as $job)
                    <div class="col-md-6">
                        <div class="card hm-card-hover h-100 p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <h3 class="h5 fw-semibold mb-1">
                                        <a href="{{ route('jobs.show', $job) }}" class="text-decoration-none text-dark stretched-link">
                                            {{ $job->title }}
                                        </a>
                                    </h3>
                                    <div class="small text-muted">
                                        <i class="bi bi-building me-1"></i>{{ $job->recruiter->company_name ?? $job->recruiter->name }}
                                    </div>
                                </div>
                                <span class="badge rounded-pill text-bg-success text-capitalize">{{ $job->status }}</span>
                            </div>

                            <p class="text-secondary small mb-3">
                                {{ \Illuminate\Support\Str::limit($job->description, 140) }}
                            </p>

                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @foreach (array_slice($job->required_skills ?? [], 0, 5) as $skill)
                                    <span class="badge hm-skill-badge rounded-pill">{{ $skill }}</span>
                                @endforeach
                            </div>

                            <div class="mt-auto d-flex justify-content-between align-items-center small text-muted pt-2 border-top">
                                <span><i class="bi bi-award me-1"></i>{{ $job->min_experience_years }}+ yrs exp</span>
                                <span><i class="bi bi-graph-up me-1"></i>Min match: {{ $job->min_match_score }}%</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card p-5 text-center text-muted border-0" style="background-color: #faf7f2;">
                            <i class="bi bi-briefcase fs-1 mb-2"></i>
                            <p class="mb-0">No open positions right now. Check back soon!</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Executive FAQ Section --}}
    <section class="py-5">
        <div class="container" style="max-width: 820px;">
            <div class="text-center mb-4">
                <span class="badge hm-skill-badge rounded-pill px-3 py-2 mb-2">FAQ</span>
                <h2 class="h3 fw-bold mb-1">Frequently Asked Questions</h2>
                <p class="text-muted small mb-0">Everything hiring teams and candidates ask before getting started.</p>
            </div>

            <div class="accordion shadow-sm" id="landingFaq">
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            How fast are uploaded PDF resumes evaluated?
                        </button>
                    </h3>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#landingFaq">
                        <div class="accordion-body small text-secondary">
                            Resumes are parsed and scored immediately upon submission. Candidates receive instant feedback, and qualified applicants are invited to the AI Interview right away.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            How does the Automated AI Interview work?
                        </button>
                    </h3>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#landingFaq">
                        <div class="accordion-body small text-secondary">
                            Candidates open their private token-secured link and answer 6 tailored technical and behavioral questions. Once finished, the platform generates an overall score, strengths/weaknesses report, and a clear Hire / No Hire recommendation for the recruiter.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            Can recruiters export reports and collaborate internally?
                        </button>
                    </h3>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#landingFaq">
                        <div class="accordion-body small text-secondary">
                            Yes. Recruiters can export all ranked applicants to Excel-ready CSV, print or save individual AI evaluation reports as PDF, and store private internal recruiter notes.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Dual CTA Band --}}
    <section class="py-5">
        <div class="container">
            <div class="hm-hero rounded-4 p-4 p-md-5 text-center shadow">
                <h2 class="h2 fw-bold text-white mb-2">Ready to Transform Your Hiring Workflow?</h2>
                <p class="mx-auto mb-4" style="max-width: 560px; color: #d6c8b8;">
                    Launch your next search with automated AI screening, or find your next opportunity today.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2 gap-sm-3">
                    <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-lg px-4">
                        Explore Open Roles
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-lg px-4" style="border-color: rgba(230, 194, 122, 0.45);">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg px-4" style="border-color: rgba(230, 194, 122, 0.45);">
                            Get Started Free
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    @if ($viteReady)
        @push('scripts')
            @vite('resources/js/hero-3d.js')
        @endpush
    @endif
@endsection
