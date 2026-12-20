<?php

namespace App\Http\Controllers\ForumSharing;

use App\Http\Controllers\Controller;
use App\Models\KlaimPorsi;
use App\Models\PostinganSharing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KlaimPorsiController extends Controller
{
    /**
     * Mengajukan klaim porsi.
     */
    public function store(Request $request, PostinganSharing $postingan)
    {
        $data = $request->validate(
            ['jumlah_porsi' => ['required', 'integer', 'min:1']],
            __('forum_sharing.klaim', [], 'id')
        );

        return DB::transaction(function () use ($postingan, $data) {
            $postingan = PostinganSharing::whereKey($postingan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($galat = $postingan->alasanTidakBisaDiklaim(auth()->id(), (int) $data['jumlah_porsi'])) {
                return back()->with('galat', $galat);
            }

            $postingan->klaimPorsi()->create([
                'id_pengklaim' => auth()->id(),
                'jumlah_porsi' => (int) $data['jumlah_porsi'],
                'status_klaim' => KlaimPorsi::STATUS_MENUNGGU,
            ]);

            return redirect()
                ->route('forum.show', $postingan)
                ->with('sukses', 'Klaim porsi berhasil diajukan.');
        });
    }

    /**
     * Membatalkan klaim milik pengguna.
     */
    public function destroy(
        PostinganSharing $postingan,
        KlaimPorsi $klaimPorsi
    ) {
        $this->pastikanKlaimMilikPostingan($postingan, $klaimPorsi);

        abort_unless(
            (int) $klaimPorsi->id_pengklaim === (int) auth()->id(),
            403,
            'Anda tidak dapat membatalkan klaim milik pengguna lain.'
        );

        if ($klaimPorsi->status_klaim !== KlaimPorsi::STATUS_MENUNGGU) {
            return back()->with(
                'galat',
                'Klaim hanya dapat dibatalkan selama menunggu persetujuan.'
            );
        }

        $klaimPorsi->batalkan();

        return redirect()
            ->route('forum.show', $postingan)
            ->with('sukses', 'Klaim berhasil dibatalkan.');
    }

    /**
     * PBI-15: Menampilkan klaim yang masuk pada postingan milik pengguna.
     */
    public function klaimMasuk(PostinganSharing $postingan)
    {
        $this->pastikanPemilikPostingan(
            $postingan,
            'Anda tidak dapat melihat klaim pada postingan pengguna lain.'
        );

        $klaimPorsi = $postingan->klaimPorsi()
            ->with('pengklaim')
            ->orderBy('waktu_pengajuan', 'desc')
            ->get();

        return view('forum_sharing.klaim_masuk', compact(
            'postingan',
            'klaimPorsi'
        ));
    }

    /**
     * PBI-15: Menyetujui klaim dan memperbarui sisa porsi.
     */
    public function setujui(
        PostinganSharing $postingan,
        KlaimPorsi $klaimPorsi
    ) {
        return $this->prosesKeputusan($postingan, $klaimPorsi, function (
            PostinganSharing $postingan,
            KlaimPorsi $klaimPorsi
        ) {
            if ($galat = $postingan->alasanTidakBisaSetujuiKlaim($klaimPorsi->jumlah_porsi)) {
                return back()->with('galat', $galat);
            }

            $klaimPorsi->setujui($postingan);

            return redirect()
                ->route('forum.klaim.masuk', $postingan)
                ->with('sukses', 'Klaim berhasil disetujui.');
        });
    }

    /**
     * PBI-15: Menolak klaim yang masuk.
     */
    public function tolak(
        PostinganSharing $postingan,
        KlaimPorsi $klaimPorsi
    ) {
        return $this->prosesKeputusan($postingan, $klaimPorsi, function (
            PostinganSharing $postingan,
            KlaimPorsi $klaimPorsi
        ) {
            $klaimPorsi->tolak();

            return redirect()
                ->route('forum.klaim.masuk', $postingan)
                ->with('sukses', 'Klaim berhasil ditolak.');
        });
    }

    /**
     * PBI-15: Menampilkan riwayat klaim milik pengguna.
     */
    public function riwayatSaya()
    {
        $klaimPorsi = KlaimPorsi::with('postingan.pengunggah')
            ->where('id_pengklaim', auth()->id())
            ->orderBy('waktu_pengajuan', 'desc')
            ->get();

        return view('forum_sharing.riwayat_klaim', compact('klaimPorsi'));
    }

    private function pastikanPemilikPostingan(PostinganSharing $postingan, string $pesan): void
    {
        abort_unless($postingan->dimilikiOleh(auth()->id()), 403, $pesan);
    }

    private function pastikanKlaimMilikPostingan(PostinganSharing $postingan, KlaimPorsi $klaimPorsi): void
    {
        abort_unless(
            (int) $klaimPorsi->id_postingan_sharing === (int) $postingan->id_postingan_sharing,
            404
        );
    }

    /** Jalankan keputusan pemilik atas klaim dengan kunci transaksi dan validasi status bersama. */
    private function prosesKeputusan(
        PostinganSharing $postingan,
        KlaimPorsi $klaimPorsi,
        callable $aksi
    ) {
        $this->pastikanKlaimMilikPostingan($postingan, $klaimPorsi);

        return DB::transaction(function () use ($postingan, $klaimPorsi, $aksi) {
            $postingan = PostinganSharing::whereKey($postingan->getKey())->lockForUpdate()->firstOrFail();
            $klaimPorsi = KlaimPorsi::whereKey($klaimPorsi->getKey())->lockForUpdate()->firstOrFail();

            $this->pastikanPemilikPostingan(
                $postingan,
                'Anda tidak dapat mengelola klaim pada postingan pengguna lain.'
            );
            $this->pastikanKlaimMilikPostingan($postingan, $klaimPorsi);

            if ($klaimPorsi->status_klaim !== KlaimPorsi::STATUS_MENUNGGU) {
                return back()->with('galat', 'Klaim ini sudah tidak menunggu persetujuan.');
            }

            return $aksi($postingan, $klaimPorsi);
        });
    }
}
