<?php

namespace App\Http\Controllers\AkunMitra;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-01 (FOOD-9): semua peran melihat dan memperbarui profil akunnya (Profil saya, SCR-01.1).
 * Selalu memakai akun yang sedang login (tidak ada id di URL). Hanya nama yang bisa diubah;
 * email, kata sandi, dan peran tidak diterima dari form.
 */
class ProfilController extends Controller
{
    /** lihatProfil() */
    public function edit(Request $request): View
    {
        return view('akun_mitra.profil_saya.edit', [
            'pengguna' => $request->user()->load('peran'),
        ]);
    }

    /** ubahProfil() */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:'.Pengguna::MAKS_NAMA],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.string' => 'Nama harus berupa teks.',
            'nama.max' => 'Nama maksimal '.Pengguna::MAKS_NAMA.' karakter.',
        ]);

        $request->user()->ubahNama($data['nama']);

        return redirect()->route('profil.edit')->with('sukses', 'Profil berhasil diperbarui.');
    }
}
