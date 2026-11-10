<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JadwalPickupController;

Route::get('/', function () {
    return view('welcome');
});

// Jalur (Routes) untuk Modul Pickup & Logistik (Bitha)
Route::get('/jadwal-pickup', [JadwalPickupController::class, 'index']);
Route::post('/jadwal-pickup', [JadwalPickupController::class, 'store']);
Route::put('/jadwal-pickup/{id_jadwal_pickup}', [JadwalPickupController::class, 'update']);
Route::delete('/jadwal-pickup/{id_jadwal_pickup}', [JadwalPickupController::class, 'destroy']);