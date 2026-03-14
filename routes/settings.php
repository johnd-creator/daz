<?php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Redirect to unified settings page with appropriate tab
    Route::get('settings/profile', function () {
        return redirect()->to('/settings?tab=profile');
    })->name('profile.edit');

    Route::get('settings/password', function () {
        return redirect()->to('/settings?tab=password');
    })->name('user-password.edit');

    Route::get('settings/appearance', function () {
        return redirect()->to('/settings?tab=appearance');
    })->name('appearance.edit');

    // Form submission endpoints (keep these - forms still submit here)
    Route::post('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Redirect to unified settings page with appropriate tab
    Route::get('settings/two-factor', function () {
        return redirect()->to('/settings?tab=two-factor');
    })->name('two-factor.show');

    // Form submission endpoints (keep these - forms still submit here)
    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
});
