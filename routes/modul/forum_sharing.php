<?php

use App\Http\Controllers\ForumSharing\PostinganSharingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('forum-sharing')->name('forum.')->group(function () {
    Route::get('/', [PostinganSharingController::class, 'index'])->name('index');
    Route::get('/buat', [PostinganSharingController::class, 'create'])->name('create');
    Route::post('/', [PostinganSharingController::class, 'store'])->name('store');
    Route::get('/{postingan}', [PostinganSharingController::class, 'show'])->name('show');
    Route::get('/{postingan}/ubah', [PostinganSharingController::class, 'edit'])->name('edit');
    Route::put('/{postingan}', [PostinganSharingController::class, 'update'])->name('update');
    Route::patch('/{postingan}/tutup', [PostinganSharingController::class, 'tutup'])->name('tutup');
    Route::delete('/{postingan}', [PostinganSharingController::class, 'destroy'])->name('destroy');
});
