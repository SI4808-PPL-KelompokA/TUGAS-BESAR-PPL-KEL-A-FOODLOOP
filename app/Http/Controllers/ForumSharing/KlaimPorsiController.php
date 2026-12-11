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
        $data = $request->validate([
            'jumlah_porsi' => ['required', 'integer', 'min:1'],
        ], [
            'jumlah_porsi.required' => 'Jumlah porsi wajib diisi.',
            'jumlah_porsi.integer' => 'Jumlah porsi harus berupa angka.',
            'jumlah_porsi.min' => 'Jumlah porsi minimal 1.',
        ]);

        return DB::transaction(function () use ($postingan, $data) {
            $postingan = PostinganSharing::whereKey($postingan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($postingan->dimilikiOleh(auth()->id())) {
                return back()->with('galat', 'Anda tidak dapat mengklaim postingan sendiri.');
            }

            if (!$postingan->berstatusAktif()) {
                return back()->with('galat', 'Postingan ini sudah tidak aktif.');
            }

            if ($postingan->batas_waktu->lessThanOrEqualTo(now())) {
                return back()->with('galat', 'Batas waktu pengambilan makanan sudah berakhir.');
            }

            if ($postingan->sisa_porsi < 1) {
                return back()->with('galat', 'Porsi makanan sudah habis.');
            }

            if ($data['jumlah_porsi'] > $postingan->sisa_porsi) {
                return back()->with(
                    'galat',
                    'Jumlah klaim melebihi sisa porsi yang tersedia.'
                );
            }

            KlaimPorsi::create([
                'id_postingan_sharing' => $postingan->id_postingan_sharing,
                'id_pengklaim' => auth()->id(),
                'jumlah_porsi' => $data['jumlah_porsi'],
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
        abort_unless(
            (int) $klaimPorsi->id_postingan_sharing ===
            (int) $postingan->id_postingan_sharing,
            404
        );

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

        $klaimPorsi->update([
            'status_klaim' => KlaimPorsi::STATUS_DIBATALKAN,
        ]);

        return redirect()
            ->route('forum.show', $postingan)
            ->with('sukses', 'Klaim berhasil dibatalkan.');
    }

    /**
     * PBI-15: Menampilkan klaim yang masuk pada postingan milik pengguna.
     */
    public function klaimMasuk(PostinganSharing $postingan)
    {
        abort_unless(
            $postingan->dimilikiOleh(auth()->id()),
            403,
            'Anda tidak dapat melihat klaim pada postingan pengguna lain.'
        );

        $klaimPorsi = $postingan->klaimPorsi()
            ->with('pengklaim')
            ->orderByDesc('waktu_pengajuan')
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
        abort_unless(
            (int) $klaimPorsi->id_postingan_sharing ===
            (int) $postingan->id_postingan_sharing,
            404
        );

        return DB::transaction(function () use ($postingan, $klaimPorsi) {
            $postingan = PostinganSharing::whereKey($postingan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $klaimPorsi = KlaimPorsi::whereKey($klaimPorsi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $postingan->dimilikiOleh(auth()->id()),
                403,
                'Anda tidak dapat mengelola klaim pada postingan pengguna lain.'
            );

            if ($klaimPorsi->id_postingan_sharing != $postingan->id_postingan_sharing) {
                abort(404);
            }

            if ($klaimPorsi->status_klaim !== KlaimPorsi::STATUS_MENUNGGU) {
                return back()->with('galat', 'Klaim ini sudah tidak menunggu persetujuan.');
            }

            if (!$postingan->berstatusAktif()) {
                return back()->with('galat', 'Postingan sudah tidak aktif.');
            }

            if ($klaimPorsi->jumlah_porsi > $postingan->sisa_porsi) {
                return back()->with(
                    'galat',
                    'Sisa porsi tidak mencukupi untuk menyetujui klaim ini.'
                );
            }

            $sisaPorsi = $postingan->sisa_porsi - $klaimPorsi->jumlah_porsi;

            $klaimPorsi->update([
                'status_klaim' => KlaimPorsi::STATUS_DISETUJUI,
            ]);

            $postingan->update([
                'sisa_porsi' => $sisaPorsi,
                'status_postingan' => $sisaPorsi == 0
                    ? PostinganSharing::STATUS_HABIS
                    : $postingan->status_postingan,
            ]);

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
        abort_unless(
            (int) $klaimPorsi->id_postingan_sharing ===
            (int) $postingan->id_postingan_sharing,
            404
        );

        return DB::transaction(function () use ($postingan, $klaimPorsi) {
            $postingan = PostinganSharing::whereKey($postingan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $klaimPorsi = KlaimPorsi::whereKey($klaimPorsi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $postingan->dimilikiOleh(auth()->id()),
                403,
                'Anda tidak dapat mengelola klaim pada postingan pengguna lain.'
            );

            if ($klaimPorsi->id_postingan_sharing != $postingan->id_postingan_sharing) {
                abort(404);
            }

            if ($klaimPorsi->status_klaim !== KlaimPorsi::STATUS_MENUNGGU) {
                return back()->with('galat', 'Klaim ini sudah tidak menunggu persetujuan.');
            }

            $klaimPorsi->update([
                'status_klaim' => KlaimPorsi::STATUS_DITOLAK,
            ]);
            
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
            ->orderByDesc('waktu_pengajuan')
            ->get();

        return view('forum_sharing.riwayat_klaim', compact('klaimPorsi'));
    }
}
