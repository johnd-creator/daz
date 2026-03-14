<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('raw', 'RawDashboard')->name('raw');
    Route::inertia('trending', 'Trending')->name('trending');
    Route::inertia('parameters', 'Parameters')->name('parameters');
    Route::inertia('settings', 'Settings')->name('settings');
    Route::inertia('reports', 'Reports')->name('reports');
});

// System settings - redirect to unified settings (backward compatibility)
Route::get('system-settings', function () {
    return redirect()->to('/settings?tab=cerobong');
})->name('system-settings');

// Temporary: Test routes without auth (REMOVE IN PRODUCTION!)
Route::get('/test-plain', [\App\Http\Controllers\TestController::class, 'testPlain'])->name('test-plain');
Route::get('/test-inertia', [\App\Http\Controllers\TestController::class, 'testInertia'])->name('test-inertia');
Route::get('/test-parameters', [\App\Http\Controllers\TestController::class, 'parameters'])->name('test-parameters');

require __DIR__.'/settings.php';