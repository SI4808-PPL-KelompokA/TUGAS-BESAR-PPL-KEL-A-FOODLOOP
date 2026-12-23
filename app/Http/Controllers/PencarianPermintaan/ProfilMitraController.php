<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\JadwalSurplus;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\PengikutMitra;
use App\Models\TitikPengambilan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PBI-08: profil publik Mitra, ikuti / berhenti mengikuti (UC 4.1.8).
 */
class ProfilMitraController extends Controller
{
    /** Profil hanya tampil untuk Mitra Terverifikasi atau Ditangguhkan; selain itu 404. */
    private const STATUS_TAMPIL = [Mitra::STATUS_TERVERIFIKASI, Mitra::STATUS_DITANGGUHKAN];

    public function show(Mitra $mitra)
    {
        abort_unless(in_array($mitra->status_mitra, self::STATUS_TAMPIL, true), 404);

        $listingAktif = Listing::with('kategori')
            ->where('id_mitra', $mitra->getKey())
            ->whereHas('mitra', fn ($pemilik) => $pemilik->where('status_mitra', Mitra::STATUS_TERVERIFIKASI))
            ->where('status_listing', 'Aktif')
            ->where('jumlah_porsi', '>', 0)
            ->where(fn ($w) => $w->whereNull('batas_kedaluwarsa')->orWhere('batas_kedaluwarsa', '>', now()))
            ->orderBy('batas_kedaluwarsa')
            ->get();

        $daftarTitik = TitikPengambilan::where('id_mitra', $mitra->getKey())
            ->orderBy('nama_titik')
            ->get();

        $daftarJadwal = JadwalSurplus::where('id_mitra', $mitra->getKey())
            ->orderBy('id_jadwal_surplus')
            ->get();

        $diikuti = PengikutMitra::where('id_penerima', Auth::id())
            ->where('id_mitra', $mitra->getKey())
            ->exists();

        return view('pencarian_permintaan.mitra.profil', compact(
            'mitra', 'listingAktif', 'daftarTitik', 'daftarJadwal', 'diikuti'
        ));
    }

    /** Ikuti Mitra: simpan relasi (tidak menggandakan kalau sudah diikuti). */
    public function ikuti(Mitra $mitra): RedirectResponse
    {
        if ($mitra->status_mitra !== Mitra::STATUS_TERVERIFIKASI) {
            return back()->with('galat', 'Mitra ini sedang ditangguhkan, sehingga tidak dapat diikuti.');
        }

        try {
            PengikutMitra::firstOrCreate([
                'id_penerima' => Auth::id(),
                'id_mitra'    => $mitra->getKey(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('galat', 'Gagal menyimpan. Silakan coba lagi.');
        }

        return back()->with('sukses', 'Anda sekarang mengikuti ' . $mitra->nama_mitra . '.');
    }

    /** Berhenti mengikuti: hapus relasi. */
    public function berhenti(Mitra $mitra): RedirectResponse
    {
        PengikutMitra::where('id_penerima', Auth::id())
            ->where('id_mitra', $mitra->getKey())
            ->delete();

        return back()->with('sukses', 'Anda berhenti mengikuti ' . $mitra->nama_mitra . '.');
    }
}