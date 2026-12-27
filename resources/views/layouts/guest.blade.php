<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'HIRE_MIIND AI'))</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #faf7f2 0%, #f1e6d2 100%);
            min-height: 100vh;
            color: #1f1610;
        }
        .btn-primary {
            background-color: #c89b3c;
            border-color: #c89b3c;
            color: #1c120c;
            font-weight: 600;
        }
        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: #b08328 !important;
            border-color: #b08328 !important;
            color: #1c120c !important;
        }
        .btn-outline-primary {
            color: #8c621e;
            border-color: #c89b3c;
        }
        .btn-outline-primary:hover {
            background-color: #c89b3c;
            border-color: #c89b3c;
            color: #1c120c;
        }
        .btn-check:checked + .btn-outline-primary {
            background-color: #fef3c7;
            border-color: #c89b3c;
            color: #1c120c;
        }
        .auth-card {
            max-width: 440px;
            width: 100%;
            border: 1px solid #e8dfd1;
            border-radius: 1rem;
            box-shadow: 0 14px 36px -18px rgba(28, 18, 12, 0.22);
        }
    </style>
</head>
<body class="d-flex flex-column justify-content-center align-items-center py-5 px-3">
    <div class="mb-4 text-center">
        <a href="{{ url('/') }}" class="text-decoration-none d-inline-flex align-items-center gap-2 text-dark">
            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'HIRE_MIIND AI') }} Logo"
                 style="height: 44px; width: auto; object-fit: contain;" class="rounded-2">
            <span class="fs-4 fw-bold">{{ config('app.name', 'HIRE_MIIND AI') }}</span>
        </a>
    </div>

    <div class="card auth-card bg-white p-4">
        @yield('content')
        {{ $slot ?? '' }}
    </div>

    <div class="mt-4 text-center small">
        <a href="{{ route('jobs.index') }}" class="text-decoration-none text-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Job Board
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
