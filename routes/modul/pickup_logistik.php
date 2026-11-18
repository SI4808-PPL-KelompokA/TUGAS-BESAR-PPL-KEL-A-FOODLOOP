<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pickup\JadwalPickupController;

Route::middleware(['web', 'auth'])->group(function () {
    // PBI-10: Penjadwalan Pickup
    Route::get('/pickup', [JadwalPickupController::class, 'index'])->name('pickup.index');
    Route::post('/pickup', [JadwalPickupController::class, 'store'])->name('pickup.store');

    // PBI-12: Konfirmasi Kode Pickup
    Route::get('/pickup/konfirmasi', [JadwalPickupController::class, 'konfirmasi'])->name('pickup.konfirmasi');
    Route::post('/pickup/konfirmasi', [JadwalPickupController::class, 'storeKonfirmasi'])->name('pickup.konfirmasi.store');
});
