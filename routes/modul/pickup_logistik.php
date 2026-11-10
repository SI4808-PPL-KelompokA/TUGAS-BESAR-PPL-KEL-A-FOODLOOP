<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pickup\JadwalPickupController;

Route::middleware(['web'])->group(function () {
    Route::get('/pickup', [JadwalPickupController::class, 'index'])->name('pickup.index');
    Route::post('/pickup', [JadwalPickupController::class, 'store'])->name('pickup.store');
});
