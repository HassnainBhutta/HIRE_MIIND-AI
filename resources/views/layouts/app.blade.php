<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'HIRE_MIIND AI'))</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @stack('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --hm-primary: #c89b3c;
            --hm-primary-hover: #b08328;
            --hm-amber: #d97706;
            --hm-dark: #1c120c;
            --hm-walnut: #2a1b12;
            --hm-surface: #faf7f2;
            --hm-border: #e8dfd1;
            --hm-ink: #1f1610;
            --hm-muted: #6b5b4e;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--hm-surface);
            color: var(--hm-ink);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: clip;
        }
        .text-muted,
        .text-secondary {
            color: var(--hm-muted) !important;
        }
        .text-primary {
            color: #9a6e1c !important;
        }
        .bg-primary {
            background-color: var(--hm-primary) !important;
        }
        .hm-navbar {
            background-color: var(--hm-dark);
            border-bottom: 1px solid rgba(200, 155, 60, 0.2);
        }
        .hm-brand {
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #faf7f2 !important;
        }
        .hm-brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #d4a843, #b45309);
            color: #1c120c;
        }
        .btn-primary {
            background-color: var(--hm-primary);
            border-color: var(--hm-primary);
            color: #1c120c;
            font-weight: 600;
        }
        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: var(--hm-primary-hover) !important;
            border-color: var(--hm-primary-hover) !important;
            color: #1c120c !important;
        }
        .btn-outline-primary {
            color: #8c621e;
            border-color: #c89b3c;
        }
        .btn-outline-primary:hover,
        .btn-outline-primary:focus {
            background-color: #c89b3c;
            border-color: #c89b3c;
            color: #1c120c;
        }
        .btn-check:checked + .btn-outline-primary {
            background-color: #fef3c7;
            border-color: #c89b3c;
            color: #1c120c;
        }
        .card {
            border: 1px solid var(--hm-border);
            border-radius: 0.875rem;
            box-shadow: 0 1px 3px rgba(28, 18, 12, 0.05);
        }
        .hm-card-hover {
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .hm-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px -14px rgba(28, 18, 12, 0.22);
            border-color: #d4a843;
        }
        .hm-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
        }
        .hm-skill-badge {
            background-color: #fef3c7;
            color: #78350f;
            font-weight: 500;
            border: 1px solid #fde68a;
        }
        .hm-hero {
            background:
                radial-gradient(circle at 82% 24%, rgba(200, 155, 60, 0.14), transparent 48%),
                radial-gradient(circle at 14% 85%, rgba(217, 119, 6, 0.1), transparent 44%),
                linear-gradient(135deg, #160e09 0%, #241710 55%, #322016 100%);
            color: #faf7f2;
            position: relative;
            overflow: hidden;
        }
        .hm-glass {
            background: rgba(250, 247, 242, 0.05);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(200, 155, 60, 0.22);
        }
        .hm-text-gradient {
            background: linear-gradient(90deg, #f3d27a 0%, #f59e0b 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .hm-step-number {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            background: linear-gradient(135deg, #c89b3c, #d97706);
            color: #1c120c;
            box-shadow: 0 6px 16px -6px rgba(200, 155, 60, 0.5);
        }
        .hero-3d-stage {
            position: relative;
            width: 100%;
            min-height: 280px;
            height: 330px;
            max-width: 420px;
            margin: 0 auto;
        }
        @media (min-width: 992px) {
            .hero-3d-stage {
                height: 380px;
            }
        }
        #hero-3d-canvas {
            position: absolute;
            inset: 0;
            z-index: 2;
        }
        .hero-3d-fallback {
            position: absolute;
            inset: 0;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: opacity 0.45s ease;
        }
        @keyframes hmSlowSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .hm-orbit-svg {
            width: 100%;
            height: 100%;
            max-width: 320px;
            animation: hmSlowSpin 56s linear infinite;
            filter: drop-shadow(0 0 24px rgba(200, 155, 60, 0.25));
        }
        @media (prefers-reduced-motion: reduce) {
            .hm-orbit-svg {
                animation: none;
            }
        }
        @media (max-width: 575.98px) {
            .table-responsive .btn-group {
                display: inline-flex;
            }
            .hm-hero h1.display-5 {
                font-size: 1.95rem;
            }
        }
        main {
            flex: 1 0 auto;
        }
        footer {
            background-color: #fffdf9;
            border-top: 1px solid var(--hm-border);
        }
        @media print {
            nav, footer, .btn, .btn-close, .modal-footer, .alert-dismissible {
                display: none !important;
            }
            .modal {
                position: static !important;
                display: block !important;
            }
            .modal-dialog {
                max-width: 100% !important;
                margin: 0 !important;
            }
            .modal-backdrop {
                display: none !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @include('layouts.navigation')

    @hasSection('header')
        <div class="bg-white border-bottom py-3">
            <div class="container">
                @yield('header')
            </div>
        </div>
    @elseif(isset($header))
        <div class="bg-white border-bottom py-3">
            <div class="container">
                {{ $header }}
            </div>
        </div>
    @endif

    @hasSection('fullwidth')
        <main class="flex-grow-1">
            @yield('fullwidth')
        </main>
    @else
        <main class="py-4">
            <div class="container">
                @include('layouts.partials.alerts')
                @yield('content')
                {{ $slot ?? '' }}
            </div>
        </main>
    @endif

    <footer class="py-3 mt-auto">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-muted small">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'HIRE_MIIND AI') }}" style="height: 28px; width: auto; object-fit: contain;">
                <span>&copy; {{ date('Y') }} <strong>{{ config('app.name', 'HIRE_MIIND AI') }}</strong>. Smart HR &amp; Automated Recruitment Platform.</span>
            </div>
            <div class="d-flex gap-3">
                <a href="{{ route('jobs.index') }}" class="text-decoration-none text-muted">Browse Jobs</a>
                @auth
                    <a href="{{ route('profile.edit') }}" class="text-decoration-none text-muted">Profile</a>
                @endauth
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
