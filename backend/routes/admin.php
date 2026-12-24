<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ThresholdController;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('admin.index');

    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('admin.login.store');
    });

    Route::middleware(['auth:admin', AuthenticateSession::class, 'prevent-back-history'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::post('/dashboard/klasifikasi-ulang', [DashboardController::class, 'klasifikasiUlang'])->name('admin.dashboard.klasifikasi-ulang');

        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');

        Route::get('/rooms/{room}/detail', [RoomController::class, 'detail'])->name('admin.rooms.detail');
        Route::resource('rooms', RoomController::class)
            ->except('show')
            ->names('admin.rooms');

        Route::get('/schedules/impor/template', [ScheduleController::class, 'templateImpor'])->name('admin.schedules.import.template');
        Route::post('/schedules/impor/pratinjau', [ScheduleController::class, 'pratinjauImpor'])->name('admin.schedules.import.preview');
        Route::post('/schedules/impor', [ScheduleController::class, 'simpanImpor'])->name('admin.schedules.import.store');
        Route::post('/schedules/impor/batal', [ScheduleController::class, 'batalImpor'])->name('admin.schedules.import.cancel');

        Route::resource('schedules', ScheduleController::class)
            ->except('show')
            ->names('admin.schedules');

        Route::get('/thresholds', [ThresholdController::class, 'index'])->name('admin.thresholds.index');
        Route::put('/thresholds', [ThresholdController::class, 'update'])->name('admin.thresholds.update');

        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/reports/pratinjau', [ReportController::class, 'pratinjau'])->name('admin.reports.preview');
        Route::get('/reports/unduh', [ReportController::class, 'unduh'])->name('admin.reports.download');

        Route::get('/accounts', [AccountController::class, 'index'])->name('admin.accounts.index');
        Route::put('/accounts/profile', [AccountController::class, 'perbaruiProfil'])->name('admin.accounts.profile');
        Route::put('/accounts/password', [AccountController::class, 'gantiKataSandi'])->name('admin.accounts.password');
    });
});
