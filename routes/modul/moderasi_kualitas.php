<?php

use App\Http\Controllers\ModerasiKualitas\LaporanMasalahController;
use App\Http\Controllers\ModerasiKualitas\NotifikasiController;
use App\Http\Controllers\ModerasiKualitas\UlasanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // PBI-19: Laporan Masalah
    Route::post('/laporan-masalah', [LaporanMasalahController::class, 'store'])
        ->name('laporan-masalah.store');

    // PBI-21: Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])
        ->name('notifikasi.index');

    Route::get('/notifikasi/{id}', [NotifikasiController::class, 'show'])
        ->whereNumber('id')
        ->name('notifikasi.show');

    Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'destroy'])
        ->whereNumber('id')
        ->name('notifikasi.destroy');

    // PBI-20: Ulasan
    Route::get('/ulasan', [UlasanController::class, 'index'])
        ->name('ulasan.index');

    Route::get('/ulasan/{id}/create', [UlasanController::class, 'create'])
        ->whereNumber('id')
        ->name('ulasan.create');

    Route::post('/ulasan/{id}', [UlasanController::class, 'store'])
        ->whereNumber('id')
        ->name('ulasan.store');
});
