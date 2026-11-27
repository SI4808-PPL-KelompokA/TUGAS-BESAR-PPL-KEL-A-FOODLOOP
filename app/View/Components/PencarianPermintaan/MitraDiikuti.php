<?php

namespace App\View\Components\PencarianPermintaan;

use App\Models\PengikutMitra;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * Panel "Mitra yang Anda ikuti" (PBI-08).
 * Pemakaian:  <x-pencarian-permintaan.mitra-diikuti />
 */
class MitraDiikuti extends Component
{
    public function __construct(public int $batas = 3)
    {
    }

    public function render(): View
    {
        $mitraDiikuti = PengikutMitra::with('mitra')
            ->where('id_penerima', Auth::id())
            ->orderByDesc('waktu_mengikuti')
            ->limit($this->batas)
            ->get();

        return view('pencarian_permintaan.mitra._panel_diikuti', compact('mitraDiikuti'));
    }
}
