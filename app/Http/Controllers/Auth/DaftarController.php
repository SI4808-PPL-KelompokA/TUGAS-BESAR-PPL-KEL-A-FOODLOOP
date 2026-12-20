<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AkunMitra\DaftarRequest;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Services\DokumenVerifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Pendaftaran Penerima, Relawan dan Mitra/Donatur (FOOD-31). */
class DaftarController extends Controller
{
    public function form(): View
    {
        return view('auth.daftar');
    }

    public function formMitra(): View
    {
        return view('auth.daftar-mitra', ['jenisMitra' => Mitra::JENIS]);
    }

    public function simpan(DaftarRequest $request): RedirectResponse
    {
        $peran = $request->namaPeran();

        if ($peran === Peran::MITRA) {
            $pengguna = $this->daftarMitra($request);
            $pesan = 'Pengajuan mitra berhasil dikirim. Admin akan memverifikasi dalam 1-3 hari kerja.';
        } else {
            $pengguna = Pengguna::daftar($request->validated(), $peran);
            $pesan = 'Akun berhasil dibuat. Selamat datang di FoodLoop!';
        }

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('sukses', $pesan);
    }

    private function daftarMitra(DaftarRequest $request): Pengguna
    {
        return DokumenVerifikasi::denganBerkas(
            $request->file('bukti_pendukung'),
            null,
            fn (string $lokasi) => DB::transaction(fn () => $this->simpanMitra($request->validated(), $lokasi)),
        );
    }

    private function simpanMitra(array $data, string $lokasiBerkas): Pengguna
    {
        $pengguna = Pengguna::daftar($data, Peran::MITRA);
        $mitra = $pengguna->mitra()->create([
            ...Mitra::dataProfil($data),
            'status_mitra' => Mitra::STATUS_MENUNGGU,
        ]);

        $mitra->verifikasi()->create([
            'bukti_pendukung' => $lokasiBerkas,
            'tanggal_pengajuan' => now(),
        ]);

        return $pengguna;
    }
}
