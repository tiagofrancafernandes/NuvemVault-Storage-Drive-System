<?php

use App\Http\Controllers\Public\AbuseReportController;
use App\Http\Controllers\Public\AuthController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\PublicShareController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Locale & theme switchers
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::post('/theme', [LocaleController::class, 'updateTheme'])->name('theme.update');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('drive.index');
})->middleware(['auth', 'signed'])->name('verification.verify');

// Public shared links (/s/{token})
Route::prefix('s')->name('share.')->group(function () {
    Route::get('/{token}', [PublicShareController::class, 'show'])->name('show');
    Route::get('/{token}/stream/{item?}', [PublicShareController::class, 'stream'])->name('stream');
    Route::get('/{token}/download/{item?}', [PublicShareController::class, 'download'])->name('download');
    Route::post('/{token}/comments', [PublicShareController::class, 'storeComment'])->name('comments.store');
});

// Abuse & copyright violation reporting
Route::get('/report', [AbuseReportController::class, 'create'])->name('report.create');
Route::post('/report', [AbuseReportController::class, 'store'])->name('report.store');
