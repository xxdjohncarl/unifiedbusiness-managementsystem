<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/ubms.css') }}">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-brand" aria-label="High-End Retail">
            <a class="brand-lockup" href="{{ route('login') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M3 5h4l3.2 15.1a2 2 0 0 0 2 1.6h12.7a2 2 0 0 0 1.9-1.4L30 10H9" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="13" cy="27" r="2" fill="currentColor"/><circle cx="24" cy="27" r="2" fill="currentColor"/>
                    </svg>
                </span>
                <span><strong>High-End Retail</strong><small>Unified Business Management</small></span>
            </a>
            <div class="auth-brand-copy">
                <span class="eyebrow">UBMS · SECURE WORKSPACE</span>
                <h1>Smarter business.<br>Greater growth.</h1>
                <p>One connected workspace for retail, services, inventory, and your team.</p>
            </div>
            <div class="auth-brand-foot">© {{ now()->year }} High-End Retail</div>
        </section>

        <section class="auth-content">
            <div class="auth-card">
                @yield('content')
            </div>
            <p class="auth-security"><span aria-hidden="true">●</span> Protected access · Your activity is recorded</p>
        </section>
    </main>
</body>
</html>
