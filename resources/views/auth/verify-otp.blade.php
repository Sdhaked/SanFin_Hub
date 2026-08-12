@extends('auth.layout')

@section('title', 'Verify login code')

@section('content')
    <header class="auth-card__header">
        <h2>Verify OTP <span class="auth-title-shield" aria-hidden="true">✓</span></h2>
        <p>We sent a 6-digit OTP to</p>
        <div class="auth-email-summary">
            <strong>{{ $maskedEmail }}</strong>
            <a href="{{ route('login') }}">Change</a>
        </div>
    </header>

    <div class="auth-progress" aria-label="Login step 2 of 2">
        <strong>Step 2 of 2</strong>
        <span class="auth-progress__track"><i class="auth-progress__fill"></i></span>
    </div>

    <div class="auth-purpose-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24">
            <rect x="5" y="10" width="14" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/>
            <path d="M8 10V7a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M12 14v3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
    </div>

    <div class="auth-form-heading">
        <h3>Enter 6-digit OTP</h3>
        <p>Enter the one-time password sent to your email</p>
    </div>

    @if (session('status'))
        <div class="auth-notice" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.verify') }}" data-auth-form data-otp-form>
        @csrf
        <input type="hidden" name="otp" id="otp" value="{{ old('otp') }}" data-otp-value>

        <fieldset class="otp-fieldset" @error('otp') aria-describedby="otp-error" @enderror>
            <legend class="sr-only">Six-digit one-time password</legend>
            <div class="otp-boxes" role="group" aria-label="Six-digit one-time password">
                @for ($digit = 1; $digit <= 6; $digit++)
                    <input
                        class="otp-digit"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="1"
                        aria-label="OTP digit {{ $digit }}"
                        data-otp-digit
                        @if ($digit === 1) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif
                        @error('otp') aria-invalid="true" @enderror
                    >
                @endfor
            </div>
            @error('otp')
                <p class="auth-field__error auth-field__error--center" id="otp-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <button class="auth-button" type="submit" data-submit-button>
            <span>Verify &amp; Login</span>
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12h14M14 7l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </form>

    <div class="auth-resend">
        <span>Didn’t receive the code?</span>
        <form method="POST" action="{{ route('login.otp.send') }}" data-auth-form>
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <button type="submit" data-resend-button data-cooldown="60">Resend OTP <span data-resend-timer></span></button>
        </form>
    </div>

    <a class="auth-back-link" href="{{ route('login') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m5-5-5 5 5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to email
    </a>

    <div class="auth-security-box">
        <span class="auth-security-box__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <path d="M12 3 5 6v5c0 4.5 2.8 8.4 7 10 4.2-1.6 7-5.5 7-10V6l-7-3Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="m9 12 2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <span><strong>Secure login</strong><small>The code expires in 10 minutes and works only once.</small></span>
    </div>
@endsection
