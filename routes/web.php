<?php

use App\Http\Controllers\Api\RekapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OperatorDashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\EnsureOperatorApi;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('guest')
    ->name('login.store');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/api/rekap', RekapController::class)
    ->middleware(EnsureOperatorApi::class)
    ->name('api.rekap');

Route::get('/operator/dashboard', OperatorDashboardController::class)
    ->middleware(['auth', 'role:operator'])
    ->name('operator.dashboard');

Route::middleware(['auth', 'role:operator'])
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.update-status');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    });

Route::middleware(['auth', 'role:opd'])
    ->prefix('opd')
    ->name('opd.')
    ->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    });
