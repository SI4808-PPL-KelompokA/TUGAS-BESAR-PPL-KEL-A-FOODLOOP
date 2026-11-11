<?php

namespace App\Http\Controllers\AkunMitra;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-02 (FOOD-10): Mitra/Donatur melihat dan memperbarui profil usahanya.
 * Use case 4.1.2, FR-02, mockup 4.5.9. Selalu memakai data mitra yang sedang login
 * (tidak ada id di URL). Mengubah profil tidak mengubah status dan tidak memicu verifikasi ulang.
 */
class ProfilMitraController extends Controller
{
    /** lihatProfilMitra() */
    public function edit(Request $request): View
    {
        $mitra = $this->mitra($request)->load('verifikasiTerakhir');

        return view('akun_mitra.profil.edit', [
            'mitra' => $mitra,
            'jenisMitra' => Mitra::JENIS,
        ]);
    }

    /** ubahProfilMitra() */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(Mitra::aturanDataUsaha(), Mitra::pesanDataUsaha());

        $this->mitra($request)->ubahProfilMitra($data);

        return redirect()->route('profil-mitra.edit')->with('sukses', 'Profil usaha berhasil diperbarui.');
    }

    /** Data usaha mitra yang sedang login. */
    private function mitra(Request $request): Mitra
    {
        $mitra = $request->user()->mitra;

        abort_unless($mitra, 403, 'Akun ini belum punya data usaha mitra.');

        return $mitra;
    }
}
