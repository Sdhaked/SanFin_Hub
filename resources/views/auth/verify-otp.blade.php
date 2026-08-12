@extends('auth.layout')

@section('title', 'Verify login code')

@section('content')
    <h2>Check your email</h2>
    <p class="lead">Enter the 6-digit code sent to <strong>{{ $maskedEmail }}</strong>.</p>

    @if (session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.verify') }}">
        @csrf

        <div class="field">
            <label for="otp">One-time code</label>
            <input
                class="otp-input"
                id="otp"
                name="otp"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9]{6}"
                minlength="6"
                maxlength="6"
                required
                autofocus
                @error('otp') aria-invalid="true" aria-describedby="otp-error" @enderror
            >
            @error('otp')
                <p class="field-error" id="otp-error">{{ $message }}</p>
            @enderror
            <p class="field-help">The code expires 10 minutes after it is requested.</p>
        </div>

        <button class="button" type="submit">Verify and sign in</button>
    </form>

    <form method="POST" action="{{ route('login.otp.send') }}">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <button class="button button-secondary" type="submit">Send another code</button>
    </form>
@endsection

@push('scripts')
    <script>
        const otpInput = document.getElementById('otp');
        otpInput?.addEventListener('input', () => {
            otpInput.value = otpInput.value.replace(/\D/g, '').slice(0, 6);
        });
    </script>
@endpush
