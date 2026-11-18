<?php

use App\Http\Controllers\Pickup\JadwalPickupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/pickup', [JadwalPickupController::class, 'index'])->name('pickup.index');
    Route::post('/pickup', [JadwalPickupController::class, 'store'])->name('pickup.store');
});