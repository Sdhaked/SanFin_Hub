<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>@yield('title') | {{ config('app.name', 'SanFin Hub') }}</title>
    <link rel="stylesheet" href="{{ asset('admin/css/auth.css') }}">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <aside class="auth-brand" aria-label="About SanFin Hub">
            <div class="auth-brand__glow auth-brand__glow--top" aria-hidden="true"></div>
            <div class="auth-brand__glow auth-brand__glow--bottom" aria-hidden="true"></div>

            <div class="auth-brand__header">
                <a class="auth-logo" href="{{ route('login') }}" aria-label="SanFin Hub login">
                    <span class="auth-logo__mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" focusable="false">
                            <path d="M7 24V17h4v7H7Zm7 0V11h4v13h-4Zm7 0V7h4v17h-4Z" fill="currentColor"/>
                            <path d="m7.5 13.5 6-5 4 2 7-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span>
                        <strong>SanFin <em>Hub</em></strong>
                        <small>Accounting • Finance • Business</small>
                    </span>
                </a>
            </div>

            <div class="auth-brand__copy">
                <h1>Smart finances.<br>Clear insights.<br><span>Better decisions.</span></h1>
                <span class="auth-brand__rule" aria-hidden="true"></span>
                <p>Manage your personal finances and every business from one secure, central workspace.</p>
            </div>

            <div class="auth-visual" aria-hidden="true">
                <img
                    src="{{ asset('admin/images/auth-finance-illustration.svg') }}"
                    width="760"
                    height="520"
                    alt=""
                    fetchpriority="high"
                >
            </div>

            <div class="auth-brand__trust" aria-label="Secure, reliable and trusted">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3 5 6v5c0 4.5 2.8 8.4 7 10 4.2-1.6 7-5.5 7-10V6l-7-3Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                    <path d="m9 12 2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Secure</span><i></i><span>Reliable</span><i></i><span>Trusted</span>
            </div>
        </aside>

        <section class="auth-content">
            <div class="auth-sheet-handle" aria-hidden="true"></div>
            <div class="auth-card">
                @yield('content')
            </div>
            <footer class="auth-footer">© {{ now()->year }} SanFin Hub. All rights reserved.</footer>
        </section>
    </main>

    <script src="{{ asset('admin/js/auth.js') }}" defer></script>
</body>
</html>
