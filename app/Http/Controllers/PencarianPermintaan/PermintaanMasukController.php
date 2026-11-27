<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Permintaan;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

    /** Setujui: status -> Disetujui dan stok listing berkurang (atomik). */
    public function setujui(Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilik($permintaan);

        // Closure mengembalikan teks error, atau null jika berhasil.
        $galat = DB::transaction(function () use ($permintaan) {
            $listing = Listing::whereKey($permintaan->id_listing)->lockForUpdate()->firstOrFail();
            $saatIni = Permintaan::whereKey($permintaan->getKey())->lockForUpdate()->firstOrFail();

            if ($saatIni->status_permintaan !== Permintaan::MENUNGGU) {
                return 'Permintaan ini sudah diproses.';
            }
            if ($listing->status_listing !== 'Aktif') {
                return 'Listing sudah tidak aktif, permintaan tidak dapat disetujui.';
            }
            if ($listing->batas_kedaluwarsa && Carbon::parse($listing->batas_kedaluwarsa)->isPast()) {
                return 'Listing sudah melewati batas kedaluwarsa.';
            }
            if ((int) $listing->jumlah_porsi < (int) $saatIni->jumlah_porsi) {
                return 'Stok tidak cukup untuk menyetujui permintaan ini.';
            }

            $sisa = (int) $listing->jumlah_porsi - (int) $saatIni->jumlah_porsi;
            // Stok habis -> listing ditandai Habis (satu query, dalam transaksi yang sama).
            $listing->decrement(
                'jumlah_porsi',
                $saatIni->jumlah_porsi,
                $sisa <= 0 ? ['status_listing' => 'Habis'] : []
            );
            $saatIni->update(['status_permintaan' => Permintaan::DISETUJUI]);

            return null;
        });

        if ($galat) {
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

        $galat = DB::transaction(function () use ($permintaan) {
            $saatIni = Permintaan::whereKey($permintaan->getKey())->lockForUpdate()->firstOrFail();

            if ($saatIni->status_permintaan !== Permintaan::MENUNGGU) {
                return 'Permintaan ini sudah diproses.';
            }

            $saatIni->update(['status_permintaan' => Permintaan::DITOLAK]);

            return null;
        });

        if ($galat) {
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