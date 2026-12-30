<?php

use App\Http\Controllers\Superadmin\DashboardController;
use App\Http\Controllers\Superadmin\PlanManagementController;
use App\Http\Controllers\Superadmin\ReportModerationController;
use App\Http\Controllers\Superadmin\UserManagementController;
use App\Http\Controllers\Superadmin\VirusScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Users, quotas, courtesy storage, subscriptions & lifetime grants
Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');
Route::post('/users/{user}/storage', [UserManagementController::class, 'grantCourtesyStorage'])->name('users.storage');
Route::patch('/users/{user}/subscription', [UserManagementController::class, 'updateSubscription'])->name('users.subscription');
Route::post('/users/{user}/lifetime', [UserManagementController::class, 'grantLifetimeStorage'])->name('users.lifetime');

// Plans management
Route::get('/plans', [PlanManagementController::class, 'index'])->name('plans.index');
Route::post('/plans', [PlanManagementController::class, 'store'])->name('plans.store');
Route::patch('/plans/{plan}', [PlanManagementController::class, 'update'])->name('plans.update');

// Copyright violations & abuse reports moderation
Route::get('/reports', [ReportModerationController::class, 'index'])->name('reports.index');
Route::patch('/reports/{report}', [ReportModerationController::class, 'update'])->name('reports.update');

// ClamAV virus scans (per file or folder)
Route::get('/virus-scans', [VirusScanController::class, 'index'])->name('virus-scans.index');
Route::post('/virus-scans/run', [VirusScanController::class, 'run'])->name('virus-scans.run');
