<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return redirect('/login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportsController;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Homework Routes
    Route::get('/homework', [HomeworkController::class, 'index'])->name('homework.index');
    Route::get('/homework/create', [HomeworkController::class, 'create'])->middleware('role:teacher,admin')->name('homework.create');
    Route::post('/homework', [HomeworkController::class, 'store'])->middleware('role:teacher,admin')->name('homework.store');
    Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->name('homework.show');
    Route::get('/homework/{homework}/stats', [HomeworkController::class, 'studentStats'])->middleware('role:teacher,admin')->name('homework.stats');
    Route::get('/homework/{homework}/edit', [HomeworkController::class, 'edit'])->middleware('role:teacher,admin')->name('homework.edit');
    Route::patch('/homework/{homework}', [HomeworkController::class, 'update'])->middleware('role:teacher,admin')->name('homework.update');
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->middleware('role:teacher,admin')->name('homework.destroy');
    Route::get('/homework/{homework}/download', [HomeworkController::class, 'download'])->name('homework.download');
    
    // Notification Routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    
    // Reports Routes (Admin and Teacher only)
    Route::get('/reports', [ReportsController::class, 'index'])->middleware('role:admin,teacher')->name('reports.index');
    
    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
        Route::get('users-bulk-upload/template', [UserController::class, 'downloadTemplate'])->name('users.template');
        Route::get('users-bulk-upload', [UserController::class, 'showBulkUpload'])->name('users.bulk-upload');
        Route::post('users-bulk-upload', [UserController::class, 'processBulkUpload'])->name('users.bulk-upload.process');
        Route::resource('classes', ClassController::class);
        Route::get('classes/{class}/assign-students', [ClassController::class, 'assignStudents'])->name('classes.assign-students');
        Route::post('classes/{class}/assign-students', [ClassController::class, 'storeStudents'])->name('classes.store-students');
    });
});

require __DIR__.'/auth.php';
