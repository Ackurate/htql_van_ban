<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentWorkflowController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('documents', DocumentController::class);
    Route::post('/documents/{document}/submit', [DocumentController::class, 'submit'])->name('documents.submit');
    Route::get('/documents/{document}/attachments/{attachment}/download', [DocumentController::class, 'downloadAttachment'])
        ->name('documents.attachments.download');

    Route::get('/approvals', [DocumentWorkflowController::class, 'approvals'])->name('approvals.index');
    Route::post('/documents/{document}/approve', [DocumentWorkflowController::class, 'approve'])->name('documents.approve');
    Route::post('/documents/{document}/reject', [DocumentWorkflowController::class, 'reject'])->name('documents.reject');
    Route::post('/documents/{document}/assignments/{assignment}/progress', [DocumentWorkflowController::class, 'updateProgress'])
        ->name('documents.assignments.progress');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/lock', [UserController::class, 'lock'])->name('users.lock');
        Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->name('users.unlock');

        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
