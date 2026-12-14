<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');

    Route::middleware(['auth:sanctum', 'role'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

        Route::get('/tickets', [TicketController::class, 'index'])->name('api.tickets.index');
        Route::post('/tickets', [TicketController::class, 'store'])->name('api.tickets.store');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('api.tickets.show');

        Route::post('/tickets/{ticket}/claim', [TicketController::class, 'claim'])->whereNumber('ticket')->name('api.tickets.claim');
        Route::post('/tickets/{ticket}/release', [TicketController::class, 'release'])->whereNumber('ticket')->name('api.tickets.release');
        Route::post('/tickets/{ticket}/transfer', [TicketController::class, 'transfer'])->whereNumber('ticket')->name('api.tickets.transfer');
        Route::post('/tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->whereNumber('ticket')->name('api.tickets.resolve');
        Route::post('/tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->whereNumber('ticket')->name('api.tickets.reopen');
        Route::post('/tickets/{ticket}/rate', [TicketController::class, 'rate'])->whereNumber('ticket')->name('api.tickets.rate');
        Route::patch('/tickets/{ticket}/priority', [TicketController::class, 'priority'])->whereNumber('ticket')->name('api.tickets.priority');

        Route::post('/tickets/{ticket}/comments', [TicketController::class, 'comment'])->whereNumber('ticket')->name('api.tickets.comments.store');
        Route::get('/tickets/{ticket}/histories', [TicketController::class, 'histories'])->whereNumber('ticket')->name('api.tickets.histories');
    });
});
