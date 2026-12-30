<?php

use Illuminate\Support\Facades\Route;

// Public routes: homepage, auth, shared links, abuse reports, locale/theme switching
require __DIR__ . '/public.php';

// Drive workspace routes (/drive/**)
Route::prefix('drive')
    ->name('drive.')
    ->middleware(['auth', 'not.suspended'])
    ->group(base_path('routes/drive.php'));

// Superadmin moderation & operations routes (/admin/**)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'not.suspended', 'can:access-admin'])
    ->group(base_path('routes/superadmin.php'));
