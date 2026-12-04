<?php

use App\Http\Controllers\PencarianPermintaan\PermintaanController;
use App\Http\Controllers\PencarianPermintaan\PermintaanMasukController;
use App\Http\Controllers\PencarianPermintaan\ProfilMitraController;
use App\Http\Controllers\PencarianPermintaan\PetaSebaranController;
use Illuminate\Support\Facades\Route;

/*
| Modul 3 Pencarian & Permintaan (pemilik: Nico, PBI-07, 08, 09).
| Tulis semua route modul ini di sini. File ini dimuat otomatis oleh routes/web.php,
| jadi jangan menambah route di routes/web.php.
*/

// Sisi Penerima: lihat riwayat, ajukan, batalkan.
Route::middleware(['auth', 'peran:Penerima'])->group(function () {
    Route::get('/permintaan-saya', [PermintaanController::class, 'saya'])
        ->name('permintaan.index');
    // Dari katalog listing (Ica): halaman yang sama, modal Tambah terisi listing terpilih.
    Route::get('/listing/{listing}/permintaan/buat', [PermintaanController::class, 'create'])
        ->name('permintaan.create');
    Route::post('/permintaan', [PermintaanController::class, 'store'])
        ->name('permintaan.store');
    Route::patch('/permintaan/{permintaan}/batalkan', [PermintaanController::class, 'batalkan'])
        ->name('permintaan.batalkan');
    Route::get('/mitra/{mitra}', [ProfilMitraController::class, 'show'])->name('mitra.profil');
    Route::post('/mitra/{mitra}/ikuti', [ProfilMitraController::class, 'ikuti'])->name('mitra.ikuti');
    Route::delete('/mitra/{mitra}/ikuti', [ProfilMitraController::class, 'berhenti'])->name('mitra.berhenti-ikuti');
    Route::get('/peta-sebaran', [PetaSebaranController::class, 'index'])->name('permintaan.peta');
    Route::get('/peta-sebaran/data', [PetaSebaranController::class, 'data'])->name('permintaan.peta.data');
});

// Sisi Donatur: antrean permintaan masuk, setujui, tolak (Mitra terverifikasi saja).
Route::middleware(['auth', 'peran:Mitra/Donatur', 'mitra.terverifikasi'])->group(function () {
    Route::get('/permintaan-masuk', [PermintaanMasukController::class, 'index'])
        ->name('permintaan.masuk');
    Route::patch('/permintaan-masuk/{permintaan}/setujui', [PermintaanMasukController::class, 'setujui'])
        ->name('permintaan.masuk.setujui');
    Route::patch('/permintaan-masuk/{permintaan}/tolak', [PermintaanMasukController::class, 'tolak'])
        ->name('permintaan.masuk.tolak');
});
