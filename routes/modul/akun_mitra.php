<?php

use App\Http\Controllers\AkunMitra\VerifikasiMitraController;
use Illuminate\Support\Facades\Route;

/*
| Modul 1 Akun & Mitra (pemilik: Nug, PBI-01, 02, 03).
| Tulis semua route modul ini di sini. File ini dimuat otomatis oleh routes/web.php,
| jadi jangan menambah route di routes/web.php.
*/

// Fondasi (FOOD-33): verifikasi mitra oleh Admin.
Route::middleware(['auth', 'peran:Admin'])
    ->prefix('verifikasi-mitra')
    ->name('verifikasi-mitra.')
    ->group(function () {
        Route::get('/', [VerifikasiMitraController::class, 'index'])->name('index');
        Route::get('/{pengajuan}', [VerifikasiMitraController::class, 'show'])->whereNumber('pengajuan')->name('show');
        Route::get('/{pengajuan}/dokumen', [VerifikasiMitraController::class, 'dokumen'])->whereNumber('pengajuan')->name('dokumen');
        Route::post('/{pengajuan}/keputusan', [VerifikasiMitraController::class, 'putuskan'])->whereNumber('pengajuan')->name('putuskan');
    });
