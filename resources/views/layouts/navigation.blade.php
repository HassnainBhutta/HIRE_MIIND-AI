<nav class="navbar navbar-expand-lg navbar-dark hm-navbar sticky-top py-2">
    <div class="container">
        <a class="navbar-brand hm-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'HIRE_MIIND AI') }} Logo"
                 style="height: 38px; width: auto; object-fit: contain;" class="rounded-2">
            <span>{{ config('app.name', 'HIRE_MIIND AI') }}</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('jobs.*') ? 'active fw-semibold' : '' }}" href="{{ route('jobs.index') }}">
                        <i class="bi bi-search me-1"></i>Browse Jobs
                    </a>
                </li>

                @auth
                    @if (Auth::user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-shield-check me-1"></i>Admin Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('recruiter.jobs.*') ? 'active fw-semibold' : '' }}" href="{{ route('recruiter.jobs.index') }}">
                                <i class="bi bi-kanban me-1"></i>All Jobs
                            </a>
                        </li>
                    @endif

                    @if (Auth::user()->isRecruiter())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('recruiter.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('recruiter.dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i>Recruiter Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('recruiter.jobs.index', 'recruiter.jobs.show', 'recruiter.jobs.edit') ? 'active fw-semibold' : '' }}" href="{{ route('recruiter.jobs.index') }}">
                                <i class="bi bi-list-task me-1"></i>My Jobs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('recruiter.jobs.create') ? 'active fw-semibold' : '' }}" href="{{ route('recruiter.jobs.create') }}">
                                <i class="bi bi-plus-circle me-1"></i>Post Job
                            </a>
                        </li>
                    @endif

                    @if (Auth::user()->isCandidate())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('candidate.applications.*') ? 'active fw-semibold' : '' }}" href="{{ route('candidate.applications.index') }}">
                                <i class="bi bi-file-earmark-text me-1"></i>My Applications
                            </a>
                        </li>
                    @endif
                @endauth
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-2 mt-lg-0">
                @guest
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3 w-100" href="{{ route('login') }}">Log In</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm px-3 w-100" href="{{ route('register') }}">Register</a>
                    </li>
                @else
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white" href="#"
                           id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            @if (Auth::user()->avatarUrl())
                                <img src="{{ Auth::user()->avatarUrl() }}" alt="{{ Auth::user()->name }}"
                                     class="rounded-circle border border-warning border-opacity-50 object-fit-cover"
                                     style="width: 32px; height: 32px;">
                            @else
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary fw-bold"
                                      style="width: 32px; height: 32px; font-size: 0.85rem; color: #1c120c;">
                                    {{ Auth::user()->initial() }}
                                </span>
                            @endif
                            <span class="d-lg-inline">{{ Auth::user()->name }}</span>
                            <span class="badge rounded-pill text-bg-light text-uppercase" style="font-size: 0.65rem;">
                                {{ Auth::user()->role }}
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userMenu">
                            <li>
                                <div class="dropdown-header">
                                    <div class="fw-semibold text-dark">{{ Auth::user()->name }}</div>
                                    <div class="small text-muted">{{ Auth::user()->email }}</div>
                                    @if (Auth::user()->company_name)
                                        <div class="small text-primary mt-1">{{ Auth::user()->company_name }}</div>
                                    @endif
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person-gear me-2"></i>Profile Settings
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Log Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @endguest
            </ul>
        </div>
    </div>
</nav>
