<?php

namespace App\Http\Controllers\ModerasiKualitas;

use App\Http\Controllers\Controller;
use App\Models\Peran;
use App\Models\Ulasan;

class RiwayatUlasanController extends Controller
{
    /**
     * Menampilkan riwayat ulasan yang diterima Donatur.
     */
    public function index()
    {
        abort_unless(
            auth()->user()->punyaPeran(Peran::MITRA),
            403
        );

        $ulasan = Ulasan::with([
            'penerima',
            'jadwalPickup.permintaan.listing',
        ])
            ->where('id_donatur', auth()->id())
            ->orderByDesc('waktu_ulasan')
            ->get();

        return view(
            'moderasi_kualitas.ulasan.riwayat',
            compact('ulasan')
        );
    }
}
