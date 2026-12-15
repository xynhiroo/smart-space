<?php

use App\Http\Controllers\Mahasiswa\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Mahasiswa\RuanganController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:mahasiswa')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('mahasiswa.login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('mahasiswa.login.store');
});

Route::middleware(['auth:mahasiswa', 'prevent-back-history'])->group(function (): void {
    Route::get('/ruangan', [RuanganController::class, 'index'])->name('mahasiswa.home');
    Route::get('/ruangan/daftar', [RuanganController::class, 'daftar'])->name('mahasiswa.ruangan.daftar');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('mahasiswa.logout');
});
