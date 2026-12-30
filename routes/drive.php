<?php

use App\Http\Controllers\Drive\BillingController;
use App\Http\Controllers\Drive\DriveController;
use App\Http\Controllers\Drive\FileController;
use App\Http\Controllers\Drive\FolderController;
use App\Http\Controllers\Drive\ShareController;
use App\Http\Controllers\Drive\TeamController;
use App\Http\Controllers\Drive\TrashController;
use Illuminate\Support\Facades\Route;

// Drive browser
Route::get('/', [DriveController::class, 'index'])->name('index');
Route::get('/folders/{folder}', [DriveController::class, 'showFolder'])->name('folder.show');
Route::get('/folders-tree', [FolderController::class, 'tree'])->name('folders.tree');
Route::get('/linkable-items', [FileController::class, 'linkableItems'])->name('items.linkable');

// Folders & item updates
Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
Route::post('/items/move-batch', [FolderController::class, 'moveBatch'])->name('items.move-batch');
Route::patch('/items/{item}', [FolderController::class, 'update'])->name('items.update');
Route::post('/items/{item}/move', [FolderController::class, 'move'])->name('items.move');

// Files & symlinks
Route::post('/items/upload', [FileController::class, 'upload'])->name('items.upload');
Route::post('/items/symlink', [FileController::class, 'storeSymlink'])->name('items.symlink');
Route::get('/items/{item}/stream', [FileController::class, 'stream'])->name('items.stream');
Route::get('/items/{item}/download', [FileController::class, 'download'])->name('items.download');

// Comments
Route::get('/items/{item}/comments', [FileController::class, 'comments'])->name('items.comments.index');
Route::post('/items/{item}/comments', [FileController::class, 'storeComment'])->name('items.comments.store');
Route::patch('/items/{item}/comments/{comment}', [FileController::class, 'updateComment'])->name('items.comments.update');
Route::delete('/items/{item}/comments/{comment}', [FileController::class, 'destroyComment'])->name('items.comments.destroy');
Route::patch('/items/{item}/comments/{comment}/visibility', [FileController::class, 'toggleCommentVisibility'])->name('items.comments.visibility');

// Soft delete & Trash (30-day retention)
Route::delete('/items/{item}', [TrashController::class, 'destroy'])->name('items.destroy');
Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
Route::post('/trash/{uuid}/restore', [TrashController::class, 'restore'])->name('trash.restore');
Route::delete('/trash/{uuid}/force', [TrashController::class, 'forceDelete'])->name('trash.force');
Route::delete('/trash/empty', [TrashController::class, 'empty'])->name('trash.empty');

// Sharing (user email, team, public link)
Route::get('/items/{item}/shares', [ShareController::class, 'index'])->name('items.shares.index');
Route::post('/items/{item}/shares', [ShareController::class, 'store'])->name('items.shares.store');
Route::patch('/items/{item}/shares/{share}', [ShareController::class, 'update'])->name('items.shares.update');
Route::delete('/items/{item}/shares/{share}', [ShareController::class, 'destroy'])->name('items.shares.destroy');

// GitHub-style Teams
Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
Route::post('/teams/{team}/members', [TeamController::class, 'addMember'])->name('teams.members.store');
Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.destroy');

// Billing, plans & lifetime storage
Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
Route::post('/billing/lifetime', [BillingController::class, 'purchaseLifetime'])->name('billing.lifetime');
