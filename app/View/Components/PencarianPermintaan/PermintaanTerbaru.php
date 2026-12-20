<?php

namespace App\View\Components\PencarianPermintaan;

use App\Models\Mitra;
use App\Models\Permintaan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * Panel "Permintaan terbaru" untuk Dashboard Mitra (PBI-07).
 * Pemakaian di dashboard (milik Nug):  <x-pencarian-permintaan.permintaan-terbaru />
 */
class PermintaanTerbaru extends Component
{
    public function __construct(public int $batas = 3)
    {
    }

    public function render(): View
    {
        $idMitra = Mitra::where('id_pengguna', Auth::id())->value('id_mitra');

        $permintaanTerbaru = $idMitra
            ? Permintaan::with(['listing.kategori', 'penerima'])
                ->whereHas('listing', fn ($q) => $q->where('id_mitra', $idMitra))
                ->orderByDesc('waktu_pengajuan')
                ->limit($this->batas)
                ->get()
            : collect();

        return view('pencarian_permintaan.permintaan_masuk._panel_terbaru', compact('permintaanTerbaru'));
    }
}