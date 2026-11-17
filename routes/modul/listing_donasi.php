<?php

use App\Http\Controllers\Listing\ListingController;
use Illuminate\Support\Facades\Route;

/*
| Modul 2 Listing Donasi (pemilik: Ica, PBI-04, 05, 06).
| File ini dimuat otomatis oleh routes/web.php.
*/

Route::middleware(['auth', 'peran:Mitra/Donatur', 'mitra.terverifikasi'])
    ->prefix('listing-makanan')
    ->name('listing.')
    ->group(function () {
        // Menampilkan daftar listing milik mitra.
        Route::get('/', [ListingController::class, 'index'])
            ->name('index');

        // Menampilkan form tambah listing.
        Route::get('/tambah', [ListingController::class, 'create'])
            ->name('create');

        // Menyimpan listing baru.
        Route::post('/', [ListingController::class, 'store'])
            ->name('store');

        // Menampilkan detail listing milik mitra.
        Route::get('/{listing}', [ListingController::class, 'show'])
            ->name('show');

        // Menampilkan form edit listing.
        Route::get('/{listing}/edit', [ListingController::class, 'edit'])
             ->name('edit');

        // Memperbarui listing.
        Route::put('/{listing}', [ListingController::class, 'update'])
        ->name('update');

        // Menutup listing milik mitra.
        Route::post('/{listing}/tutup', [ListingController::class, 'close'])
        ->name('close');

        // Menghapus listing milik mitra.
        Route::delete('/{listing}', [ListingController::class, 'destroy'])
         ->name('destroy');
    });

        // Katalog listing untuk penerima.
        Route::middleware(['auth', 'peran:Penerima'])
            ->prefix('katalog-makanan')
            ->name('penerima.listing.')
            ->group(function () {
                Route::get('/', [ListingController::class, 'katalog'])
                    ->name('index');
            });

