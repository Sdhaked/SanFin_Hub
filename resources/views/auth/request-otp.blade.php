@extends('auth.layout')

@section('title', 'Secure sign in')

@section('content')
    <header class="auth-card__header">
        <h2>Welcome back! <span aria-hidden="true">👋</span></h2>
        <p>Sign in to your account using a secure email OTP</p>
    </header>

    <div class="auth-progress" aria-label="Login step 1 of 2">
        <strong>Step 1 of 2</strong>
        <span class="auth-progress__track"><i class="auth-progress__fill auth-progress__fill--half"></i></span>
    </div>

    <div class="auth-purpose-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24">
            <path d="M4 6h16v12H4V6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            <path d="m5 7 7 6 7-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

    <div class="auth-form-heading">
        <h3>Enter your email</h3>
        <p>We’ll send you a one-time password (OTP)</p>
    </div>

    @if (session('status'))
        <div class="auth-notice" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.send') }}" data-auth-form>
        @csrf

        <div class="auth-field">
            <label class="sr-only" for="email">Email address</label>
            <span class="auth-field__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M4 6h16v12H4V6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    <path d="m5 7 7 6 7-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                inputmode="email"
                maxlength="255"
                placeholder="Enter your email address"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="auth-field__error" id="email-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-button" type="submit" data-submit-button>
            <span>Send OTP</span>
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m21 3-7.4 18-3.2-7.4L3 10.4 21 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="m10.4 13.6 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </button>
    </form>

    <div class="auth-separator"><span>Protected access</span></div>

    <div class="auth-security-box">
        <span class="auth-security-box__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <path d="M12 3 5 6v5c0 4.5 2.8 8.4 7 10 4.2-1.6 7-5.5 7-10V6l-7-3Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="m9 12 2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <span><strong>Secure login</strong><small>Password-free access with expiring, one-time verification codes.</small></span>
    </div>
@endsection
