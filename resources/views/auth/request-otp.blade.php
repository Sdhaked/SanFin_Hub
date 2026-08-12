@extends('auth.layout')

@section('title', 'Sign in')

@section('content')
    <h2>Welcome back</h2>
    <p class="lead">Enter your registered email address. We will send you a secure one-time login code.</p>

    @if (session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.send') }}">
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                inputmode="email"
                maxlength="255"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="field-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="button" type="submit">Email me a login code</button>
    </form>

    <p class="security-note">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M7 10V8a5 5 0 0 1 10 0v2m-11 0h12v10H6V10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        No password is required. Codes expire after 10 minutes and work only once.
    </p>
@endsection
