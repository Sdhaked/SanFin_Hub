<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('app.name', 'SanFin Hub') }}</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #172034;
            --muted: #68728a;
            --line: #e1e6f0;
            --primary: #4057d6;
            --primary-dark: #2f42ae;
            --danger: #b42318;
            --success: #067647;
            --surface: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: #f3f5fa;
        }

        .auth-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(19rem, .9fr) minmax(24rem, 1.1fr);
        }

        .auth-brand {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: clamp(2rem, 5vw, 5rem);
            color: #fff;
            background: linear-gradient(145deg, #121a3c 0%, #243a83 53%, #4057d6 100%);
        }

        .auth-brand::before,
        .auth-brand::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            background: rgb(255 255 255 / 8%);
        }

        .auth-brand::before { width: 22rem; height: 22rem; top: -10rem; right: -8rem; }
        .auth-brand::after { width: 15rem; height: 15rem; bottom: -6rem; left: -5rem; }

        .brand-mark, .brand-copy { position: relative; z-index: 1; }
        .brand-mark { display: inline-flex; align-items: center; gap: .8rem; font-size: 1.15rem; font-weight: 750; }
        .brand-icon {
            display: grid;
            width: 2.8rem;
            height: 2.8rem;
            place-items: center;
            border: 1px solid rgb(255 255 255 / 35%);
            border-radius: .9rem;
            background: rgb(255 255 255 / 14%);
            letter-spacing: -.05em;
        }

        .brand-copy h1 { max-width: 34rem; margin: 0 0 1rem; font-size: clamp(2rem, 4vw, 3.75rem); line-height: 1.08; letter-spacing: -.04em; }
        .brand-copy p { max-width: 32rem; margin: 0; color: rgb(255 255 255 / 76%); font-size: 1.03rem; line-height: 1.7; }

        .auth-content { display: grid; place-items: center; padding: clamp(1.25rem, 5vw, 5rem); }
        .auth-card { width: min(100%, 29rem); }
        .auth-card h2 { margin: 0 0 .55rem; font-size: clamp(1.75rem, 4vw, 2.35rem); letter-spacing: -.035em; }
        .lead { margin: 0 0 2rem; color: var(--muted); line-height: 1.65; }

        .notice {
            margin-bottom: 1rem;
            padding: .9rem 1rem;
            border: 1px solid #a6e4c5;
            border-radius: .8rem;
            color: var(--success);
            background: #ecfdf3;
            font-size: .92rem;
            line-height: 1.5;
        }

        .field { margin-bottom: 1.15rem; }
        .field label { display: block; margin-bottom: .5rem; font-size: .9rem; font-weight: 700; }
        .field input {
            width: 100%;
            min-height: 3.25rem;
            padding: .78rem .9rem;
            border: 1px solid var(--line);
            border-radius: .78rem;
            outline: none;
            color: var(--ink);
            background: var(--surface);
            font: inherit;
            transition: border-color .15s, box-shadow .15s;
        }

        .field input:focus { border-color: var(--primary); box-shadow: 0 0 0 .22rem rgb(64 87 214 / 13%); }
        .field input[aria-invalid="true"] { border-color: var(--danger); }
        .field-error { margin: .45rem 0 0; color: var(--danger); font-size: .84rem; }
        .field-help { margin: .5rem 0 0; color: var(--muted); font-size: .83rem; }
        .otp-input { text-align: center; letter-spacing: .6rem; font-size: 1.55rem !important; font-weight: 750 !important; padding-left: 1.5rem !important; }

        .button {
            display: inline-flex;
            width: 100%;
            min-height: 3.2rem;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: .78rem;
            padding: .75rem 1rem;
            cursor: pointer;
            color: #fff;
            background: var(--primary);
            font: inherit;
            font-weight: 750;
            text-decoration: none;
            transition: background .15s, transform .15s;
        }

        .button:hover { background: var(--primary-dark); }
        .button:active { transform: translateY(1px); }
        .button-secondary { margin-top: .75rem; border: 1px solid var(--line); color: var(--ink); background: #fff; }
        .button-secondary:hover { background: #f8f9fc; }
        .security-note { display: flex; gap: .55rem; margin: 1.2rem 0 0; color: var(--muted); font-size: .82rem; line-height: 1.5; }
        .security-note svg { flex: 0 0 auto; margin-top: .1rem; }

        @media (max-width: 760px) {
            .auth-shell { display: block; }
            .auth-brand { min-height: 12rem; padding: 1.5rem; justify-content: flex-start; }
            .brand-copy { margin-top: 2rem; }
            .brand-copy h1 { margin-bottom: .5rem; font-size: 1.75rem; }
            .brand-copy p { font-size: .9rem; line-height: 1.5; }
            .auth-content { min-height: calc(100vh - 12rem); padding: 2rem 1.25rem; align-items: start; }
            .auth-card h2 { font-size: 1.65rem; }
            .lead { margin-bottom: 1.4rem; }
        }
    </style>
</head>
<body>
    <main class="auth-shell">
        <aside class="auth-brand" aria-label="SanFin Hub">
            <div class="brand-mark"><span class="brand-icon">SF</span> SanFin Hub</div>
            <div class="brand-copy">
                <h1>Every business. One clear financial view.</h1>
                <p>Securely manage Personal, San Drives, San Cakes and San Trains from one central dashboard.</p>
            </div>
        </aside>

        <section class="auth-content">
            <div class="auth-card">
                @yield('content')
            </div>
        </section>
    </main>

    @stack('scripts')
</body>
</html>
