<?php

namespace App\Http\Controllers\AkunMitra;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\VerifikasiMitra;
use App\Services\DokumenVerifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-01 dan PBI-02 memakai identitas akun yang sedang login.
 * Data usaha dan pengajuan ulang hanya tersedia lewat route khusus Mitra/Donatur.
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

    /** lihatProfilMitra() */
    public function editMitra(Request $request): View
    {
        $mitra = $request->user()->wajibMitra();
        $mitra->load('verifikasiTerakhir');

        return view('akun_mitra.profil.edit', [
            'mitra' => $mitra,
            'jenisMitra' => Mitra::JENIS,
        ]);
    }

    /** ubahProfilMitra() */
    public function updateMitra(Request $request): RedirectResponse
    {
        $data = $request->validate(Mitra::aturanDataUsaha(), Mitra::pesanDataUsaha());

        $mitra = $request->user()->wajibMitra();
        $mitra->ubahProfilMitra($data);

        return redirect()->route('profil-mitra.edit')->with('sukses', 'Profil usaha berhasil diperbarui.');
    }

    /** Pengajuan verifikasi ulang setelah ditolak (buatPengajuan). */
    public function ajukanUlang(Request $request): RedirectResponse
    {
        $mitra = $request->user()->wajibMitra();
        $mitra->load('verifikasiTerakhir');

        if ($mitra->status_mitra !== Mitra::STATUS_DITOLAK) {
            return redirect()->route('profil-mitra.edit')
                ->with('galat', 'Pengajuan ulang hanya bisa dilakukan setelah pengajuan sebelumnya ditolak.');
        }

        $request->validate(DokumenVerifikasi::aturanDokumen(wajib: false), DokumenVerifikasi::pesanDokumen());

        DokumenVerifikasi::denganBerkas(
            $request->file('bukti_pendukung'),
            $mitra->verifikasiTerakhir?->bukti_pendukung,
            fn (string $berkas) => VerifikasiMitra::buatPengajuan($mitra, $berkas),
        );

        return redirect()->route('profil-mitra.edit')
            ->with('sukses', 'Pengajuan verifikasi ulang terkirim. Admin akan meninjaunya dalam 1-3 hari kerja.');
    }
}
