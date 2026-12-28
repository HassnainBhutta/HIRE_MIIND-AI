<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>AI Interview — {{ $job->title }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background-color: #faf7f2;
            color: #1f1610;
            min-height: 100vh;
            margin: 0;
        }
        .btn-primary {
            background-color: #c89b3c;
            border-color: #c89b3c;
            color: #1c120c;
            font-weight: 600;
        }
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #b08328;
            border-color: #b08328;
            color: #1c120c;
        }
        .hm-typing-dots {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .hm-typing-dots span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: #c89b3c;
            animation: hmBounce 1.2s infinite ease-in-out both;
        }
        .hm-typing-dots span:nth-child(2) {
            animation-delay: 0.16s;
        }
        .hm-typing-dots span:nth-child(3) {
            animation-delay: 0.32s;
        }
        @keyframes hmBounce {
            0%, 80%, 100% {
                transform: scale(0.6);
                opacity: 0.45;
            }
            40% {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    @php
        $viteReady = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp

    @if ($viteReady)
        <div
            id="interview-room-root"
            data-state-url="{{ route('interview.api.state', $interview->access_token) }}"
            data-start-url="{{ route('interview.api.start', $interview->access_token) }}"
            data-message-url="{{ route('interview.api.message', $interview->access_token) }}"
            data-tab-switch-url="{{ route('interview.api.tab-switch', $interview->access_token) }}"
            data-jobs-url="{{ route('jobs.index') }}"
            data-logo-url="{{ asset('images/logo.png') }}"
            data-csrf-token="{{ csrf_token() }}"
        ></div>

        @viteReactRefresh
        @vite('resources/js/interview-room.jsx')
    @else
        <div class="container py-5" style="max-width: 680px;">
            <div class="card p-4 shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'HIRE_MIIND AI') }} Logo"
                         style="height: 42px; width: auto; object-fit: contain;" class="rounded-2">
                    <div>
                        <h1 class="h5 fw-bold mb-0">{{ $job->title }}</h1>
                        <div class="small text-muted">Automated AI Interview &middot; Status: {{ ucfirst(str_replace('_', ' ', $interview->status)) }}</div>
                    </div>
                </div>
                <div class="alert alert-info small mb-3">
                    <strong>Interactive React Interview Room is ready.</strong>
                    Install Node.js and run <code>npm install &amp;&amp; npm run build</code> to activate the live chat interface.
                </div>
                @if ($interview->status === 'completed')
                    <div class="alert alert-success small mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        This interview has already been completed and submitted to the hiring team.
                    </div>
                @else
                    <p class="small text-muted mb-0">
                        Valid interview link verified for <strong>{{ $candidate->name }}</strong> ({{ $totalQuestions }} questions).
                    </p>
                @endif
            </div>
        </div>
    @endif
</body>
</html>
