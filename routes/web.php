<?php

use Illuminate\Support\Facades\Route;

/*
| File bersama (milik Nug). Jangan menambah route modul di sini.
| Route tiap modul ditulis di routes/modul/<nama_modul>.php dan dimuat otomatis di bawah.
*/

Route::get('/', function () {
    return view('welcome');
});

// Muat semua file route modul (urut abjad nama file).
foreach (glob(__DIR__.'/modul/*.php') as $fileRouteModul) {
    require $fileRouteModul;
}
