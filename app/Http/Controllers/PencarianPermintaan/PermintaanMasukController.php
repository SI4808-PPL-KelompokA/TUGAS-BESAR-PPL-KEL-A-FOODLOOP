<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\Permintaan;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PBI-07 (sisi Donatur): antrean permintaan masuk, setujui (stok berkurang) atau tolak.
 */
class PermintaanMasukController extends Controller
{
    /** Antrean permintaan atas listing milik Donatur yang login. */
    public function index()
    {
        $idMitra = $this->idMitraLogin();

        $permintaan = Permintaan::with(['listing.kategori', 'penerima'])
            ->whereHas('listing', fn ($q) => $q->where('id_mitra', $idMitra))
            ->orderByRaw('status_permintaan = ? desc', [Permintaan::MENUNGGU])
            ->orderByDesc('waktu_pengajuan')
            ->paginate(10);

        return view('pencarian_permintaan.permintaan_masuk.index', compact('permintaan'));
    }

    /** Setujui: status -> Disetujui dan stok listing berkurang (atomik, lihat Permintaan::setujui). */
    public function setujui(Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilik($permintaan);

        if ($galat = $permintaan->setujui()) {
            return back()->with('error', $galat);
        }

        app(NotifikasiService::class)->statusPermintaanBerubah(
            (int) $permintaan->id_penerima, (int) $permintaan->id_permintaan, Permintaan::DISETUJUI
        );

        return back()->with('success', 'Permintaan disetujui. Stok listing telah dikurangi.');
    }

    /** Tolak: status -> Ditolak, stok tidak berubah. */
    public function tolak(Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilik($permintaan);

        if ($galat = $permintaan->tolak()) {
            return back()->with('error', $galat);
        }

        app(NotifikasiService::class)->statusPermintaanBerubah(
            (int) $permintaan->id_penerima, (int) $permintaan->id_permintaan, Permintaan::DITOLAK
        );

        return back()->with('success', 'Permintaan ditolak.');
    }

    /** id_mitra milik pengguna yang login; 403 jika bukan Mitra. */
    private function idMitraLogin(): int
    {
        $idMitra = Mitra::where('id_pengguna', Auth::id())->value('id_mitra');
        abort_if($idMitra === null, 403, 'Hanya Mitra/Donatur yang dapat mengakses halaman ini.');

        return (int) $idMitra;
    }

    /** Pastikan permintaan ini atas listing milik Donatur yang login. */
    private function pastikanPemilik(Permintaan $permintaan): void
    {
        $idMitra = $this->idMitraLogin();
        abort_if((int) $permintaan->listing->id_mitra !== $idMitra, 403);
    }
}