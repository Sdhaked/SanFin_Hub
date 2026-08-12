<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RequestLoginOtpRequest;
use App\Http\Requests\Auth\VerifyLoginOtpRequest;
use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class OtpAuthenticationController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    private const OTP_MAX_ATTEMPTS = 5;

    private const GENERIC_SENT_MESSAGE = 'If this email is linked to an active account, a 6-digit code has been sent. It expires in 10 minutes.';

    private const INVALID_OTP_MESSAGE = 'The code is invalid or expired. Please request a new code.';

    public function showEmailForm(): View
    {
        return view('auth.request-otp');
    }

    public function send(RequestLoginOtpRequest $request): RedirectResponse
    {
        $email = $request->string('email')->lower()->toString();
        $requestedIp = $request->ip();

        /** @var array{0: User, 1: string, 2: int}|null $delivery */
        $delivery = DB::transaction(function () use ($email, $requestedIp): ?array {
            $user = User::query()
                ->where('email', $email)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $user) {
                return null;
            }

            $latestOtp = EmailOtp::query()
                ->validFor($email)
                ->latest('created_at')
                ->first();

            if ($latestOtp?->created_at
                && Carbon::parse($latestOtp->created_at)->isAfter(now()->subSeconds(self::OTP_RESEND_COOLDOWN_SECONDS))) {
                return null;
            }

            $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $otp = new EmailOtp;
            $otp->forceFill([
                'user_id' => $user->getKey(),
                'email' => $email,
                'otp_hash' => Hash::make($plainOtp),
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'attempts' => 0,
                'max_attempts' => self::OTP_MAX_ATTEMPTS,
                'consumed_at' => null,
                'requested_ip' => $requestedIp,
            ]);
            $otp->save();

            return [$user, $plainOtp, (int) $otp->getKey()];
        }, 3);

        if ($delivery) {
            [$user, $plainOtp, $otpId] = $delivery;

            try {
                $user->notify(new LoginOtpNotification($plainOtp));
            } catch (Throwable $exception) {
                EmailOtp::query()
                    ->whereKey($otpId)
                    ->delete();

                $request->session()->put('auth.otp.email', $email);

                Log::warning('Login OTP delivery failed.', [
                    'otp_id' => $otpId,
                    'exception' => $exception::class,
                ]);

                return redirect()
                    ->route('login.otp.verify.form')
                    ->with('status', self::GENERIC_SENT_MESSAGE);
            }

            EmailOtp::query()
                ->where('email', $email)
                ->whereKeyNot($otpId)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);
        }

        $request->session()->put('auth.otp.email', $email);

        return redirect()
            ->route('login.otp.verify.form')
            ->with('status', self::GENERIC_SENT_MESSAGE);
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('auth.otp.email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('login');
        }

        return view('auth.verify-otp', [
            'email' => $email,
            'maskedEmail' => $this->maskEmail($email),
        ]);
    }

    public function verify(VerifyLoginOtpRequest $request): RedirectResponse
    {
        $email = $request->session()->get('auth.otp.email');

        if (! is_string($email) || $email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Please request a new login code.']);
        }

        $plainOtp = (string) $request->validated('otp');

        $user = DB::transaction(function () use ($email, $plainOtp): ?User {
            $otp = EmailOtp::query()
                ->where('email', $email)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return null;
            }

            $maxAttempts = max(1, (int) $otp->max_attempts);

            if (Carbon::parse($otp->expires_at)->isPast() || (int) $otp->attempts >= $maxAttempts) {
                $otp->forceFill(['consumed_at' => now()])->save();

                return null;
            }

            if (! Hash::check($plainOtp, (string) $otp->otp_hash)) {
                $attempts = (int) $otp->attempts + 1;
                $changes = ['attempts' => $attempts];

                if ($attempts >= $maxAttempts) {
                    $changes['consumed_at'] = now();
                }

                $otp->forceFill($changes)->save();

                return null;
            }

            $user = User::query()
                ->where('email', $email)
                ->where('is_active', true)
                ->first();

            $otp->forceFill(['consumed_at' => now()])->save();

            return $user;
        }, 3);

        if (! $user) {
            return back()->withErrors(['otp' => self::INVALID_OTP_MESSAGE]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('auth.otp.email');

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visibleCharacters = min(2, mb_strlen($localPart));
        $visible = mb_substr($localPart, 0, $visibleCharacters);
        $hiddenLength = max(3, mb_strlen($localPart) - $visibleCharacters);

        return $visible.str_repeat("\u{2022}", $hiddenLength).'@'.$domain;
    }
}
