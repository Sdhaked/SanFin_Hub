<?php

use App\Http\Controllers\Auth\OtpAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(OtpAuthenticationController::class)->group(function (): void {
    Route::get('/login', 'showEmailForm')->name('login');
    Route::post('/login/otp', 'send')->middleware('throttle:otp-request')->name('login.otp.send');
    Route::get('/login/verify', 'showVerifyForm')->name('login.otp.verify.form');
    Route::post('/login/verify', 'verify')->middleware('throttle:otp-verify')->name('login.otp.verify');
});

Route::post('/logout', [OtpAuthenticationController::class, 'logout'])
    ->middleware(['auth', 'active.user'])
    ->name('logout');
