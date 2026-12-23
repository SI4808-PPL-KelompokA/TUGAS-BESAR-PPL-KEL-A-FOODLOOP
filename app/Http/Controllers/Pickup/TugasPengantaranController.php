<?php

namespace App\Http\Controllers\Pickup;

use App\Http\Controllers\Controller;
use App\Models\TugasPengantaran;
use App\Services\NotifikasiService;
use Illuminate\Support\Facades\DB;

class TugasPengantaranController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $tugasTersedia = TugasPengantaran::with([
            'jadwalPickup.titikPengambilan',
            'jadwalPickup.donatur',
            'jadwalPickup.penerima',
            'jadwalPickup.permintaan.listing',
        ])
            ->where('status_pengantaran', 'Tersedia')
            ->whereNull('id_relawan')
            ->whereHas('jadwalPickup', fn ($q) => $q->whereIn('status_jadwal', ['Disetujui', 'Dijadwalkan']))
            ->latest('id_tugas')
            ->get();

        $tugasSaya = TugasPengantaran::with([
            'jadwalPickup.titikPengambilan',
            'jadwalPickup.donatur',
            'jadwalPickup.penerima',
            'jadwalPickup.permintaan.listing',
            'jadwalPickup.konfirmasiSerahTerima',
        ])
            ->where('id_relawan', $user->id_pengguna)
            ->latest('id_tugas')
            ->get();

        return view('pickup.pengantaran', compact('tugasTersedia', 'tugasSaya'));
    }

    public function ambil(TugasPengantaran $tugas)
    {
        if (! $tugas->jadwalPickup || in_array($tugas->jadwalPickup->status_jadwal, ['Dibatalkan', 'Selesai'], true)) {
            return back()->with('galat', 'Jadwal pickup untuk tugas ini sudah tidak aktif.');
        }

        $berhasil = DB::transaction(function () use ($tugas) {
            $updated = TugasPengantaran::whereKey($tugas->id_tugas)
                ->where('status_pengantaran', 'Tersedia')
                ->whereNull('id_relawan')
                ->update([
                    'id_relawan' => auth()->id(),
                    'status_pengantaran' => 'Diambil',
                ]);

            if (! $updated) {
                return false;
            }

            if (in_array($tugas->jadwalPickup->status_jadwal, ['Disetujui', 'Dijadwalkan'], true)) {
                $tugas->jadwalPickup->update([
                    'status_jadwal' => 'Dalam pengantaran',
                ]);

                app(NotifikasiService::class)->statusPickupBerubah(
                    (int) $tugas->jadwalPickup->id_penerima,
                    (int) $tugas->jadwalPickup->id_jadwal_pickup,
                    'Dalam pengantaran'
                );
            }

            return true;
        });

        if (! $berhasil) {
            return back()->with('galat', 'Tugas pengantaran ini sudah diambil relawan lain atau tidak tersedia.');
        }

        return redirect()
            ->route('pickup.pengantaran.index')
            ->with('sukses', 'Tugas pengantaran berhasil diambil. Silakan menuju titik pengambilan.');
    }

    public function selesai(TugasPengantaran $tugas)
    {
        if ((int) $tugas->id_relawan !== (int) auth()->id()) {
            return back()->with('galat', 'Anda tidak memiliki akses untuk memperbarui tugas pengantaran ini.');
        }

        if ($tugas->status_pengantaran !== 'Diambil') {
            return back()->with('galat', 'Hanya tugas berstatus Diambil yang dapat diselesaikan.');
        }

        DB::transaction(function () use ($tugas) {
            $tugas->update([
                'status_pengantaran' => 'Selesai',
            ]);

            if ($tugas->jadwalPickup && ! in_array($tugas->jadwalPickup->status_jadwal, ['Selesai', 'Dibatalkan'], true)) {
                $tugas->jadwalPickup->update([
                    'status_jadwal' => 'Diserahkan',
                ]);

                app(NotifikasiService::class)->statusPickupBerubah(
                    (int) $tugas->jadwalPickup->id_penerima,
                    (int) $tugas->jadwalPickup->id_jadwal_pickup,
                    'Diserahkan'
                );
            }
        });

        return redirect()
            ->route('pickup.pengantaran.index')
            ->with('sukses', 'Pengantaran selesai! Minta donatur memvalidasi kode pickup saat serah terima.');
    }
}