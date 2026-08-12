<?php

use App\Http\Controllers\Auth\OtpAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(OtpAuthenticationController::class)->group(function (): void {
    Route::get('/login', 'showEmailForm')->name('login');
    Route::post('/login/otp', 'send')->middleware('throttle:5,1,otp-request:')->name('login.otp.send');
    Route::get('/login/verify', 'showVerifyForm')->name('login.otp.verify.form');
    Route::post('/login/verify', 'verify')->middleware('throttle:10,1,otp-verify:')->name('login.otp.verify');
});

Route::post('/logout', [OtpAuthenticationController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
