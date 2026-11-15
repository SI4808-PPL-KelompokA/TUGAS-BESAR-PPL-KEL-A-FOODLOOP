<?php

use App\Http\Controllers\PencarianPermintaan\PermintaanController;
use App\Http\Controllers\PencarianPermintaan\PermintaanMasukController;
use Illuminate\Support\Facades\Route;

/*
| Modul 3 Pencarian & Permintaan (pemilik: Nico, PBI-07, 08, 09).
| Tulis semua route modul ini di sini. File ini dimuat otomatis oleh routes/web.php,
| jadi jangan menambah route di routes/web.php.
*/

// TODO: setelah middleware peran dari Nug ada, pasang di grup masing-masing
// (sisi Penerima -> peran Penerima, sisi Donatur -> peran Mitra/Donatur).
Route::middleware('auth')->group(function () {
    // PBI-07 sisi Penerima
    Route::get('/permintaan-saya', [PermintaanController::class, 'saya'])
        ->name('permintaan.saya');
    // Dari halaman listing (Ica): buka halaman ini dengan modal terisi listing terpilih.
    Route::get('/listing/{listing}/permintaan/buat', [PermintaanController::class, 'create'])
        ->name('permintaan.create');
    Route::post('/permintaan', [PermintaanController::class, 'store'])
        ->name('permintaan.store');

    // PBI-07 sisi Donatur
    Route::get('/permintaan-masuk', [PermintaanMasukController::class, 'index'])
        ->name('permintaan-masuk.index');
    Route::patch('/permintaan-masuk/{permintaan}/setujui', [PermintaanMasukController::class, 'setujui'])
        ->name('permintaan-masuk.setujui');
    Route::patch('/permintaan-masuk/{permintaan}/tolak', [PermintaanMasukController::class, 'tolak'])
        ->name('permintaan-masuk.tolak');
});