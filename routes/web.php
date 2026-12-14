<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SlaController;
use App\Http\Controllers\Admin\TicketActionController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\TicketController as StudentTicketController;
use App\Http\Controllers\TicketAttachmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/notifications/{id}', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'show'])
        ->whereNumber('ticket')
        ->whereNumber('attachment')
        ->name('attachments.download');
});

Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('/dashboard', StudentDashboardController::class)->name('dashboard');

    Route::get('/tickets', [StudentTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [StudentTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [StudentTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [StudentTicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');

    Route::post('/tickets/{ticket}/comments', [StudentTicketController::class, 'comment'])->whereNumber('ticket')->name('tickets.comments.store');
    Route::post('/tickets/{ticket}/reopen', [StudentTicketController::class, 'reopen'])->whereNumber('ticket')->name('tickets.reopen');
    Route::post('/tickets/{ticket}/rating', [StudentTicketController::class, 'rate'])->whereNumber('ticket')->name('tickets.rate');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
    Route::post('/tickets/{ticket}/comments', [AdminTicketController::class, 'comment'])->whereNumber('ticket')->name('tickets.comments.store');

    Route::post('/tickets/{ticket}/claim', [TicketActionController::class, 'claim'])->whereNumber('ticket')->name('tickets.claim');
    Route::post('/tickets/{ticket}/release', [TicketActionController::class, 'release'])->whereNumber('ticket')->name('tickets.release');
    Route::post('/tickets/{ticket}/transfer', [TicketActionController::class, 'transfer'])->whereNumber('ticket')->name('tickets.transfer');
    Route::post('/tickets/{ticket}/resolve', [TicketActionController::class, 'resolve'])->whereNumber('ticket')->name('tickets.resolve');
    Route::post('/tickets/{ticket}/priority', [TicketActionController::class, 'priority'])->whereNumber('ticket')->name('tickets.priority');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');

    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    Route::post('/locations/{location}/toggle', [LocationController::class, 'toggle'])->name('locations.toggle');

    Route::get('/sla', [SlaController::class, 'index'])->name('sla.index');
    Route::put('/sla', [SlaController::class, 'update'])->name('sla.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->whereNumber('user')->name('users.password');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->whereNumber('user')->name('users.toggle');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
});
