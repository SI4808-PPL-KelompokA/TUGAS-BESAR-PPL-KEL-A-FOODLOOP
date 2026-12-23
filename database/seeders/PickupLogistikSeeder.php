<?php

namespace Database\Seeders;

use App\Models\JadwalPickup;
use App\Models\KonfirmasiSerahTerima;
use App\Models\Pengguna;
use App\Models\Permintaan;
use App\Models\TitikPengambilan;
use App\Models\TugasPengantaran;
use Illuminate\Database\Seeder;

class PickupLogistikSeeder extends Seeder
{
    public function run(): void
    {
        $donatur = Pengguna::where('email', 'mitra@foodloop.test')->first();
        $penerima = Pengguna::whereHas('peran', fn ($q) => $q->where('nama_peran', 'Penerima'))->first();
        $titik = TitikPengambilan::whereHas('mitra', fn ($q) => $q->where('id_pengguna', $donatur?->id_pengguna))->first()
            ?? TitikPengambilan::first();

        if (! $donatur || ! $penerima || ! $titik) {
            return;
        }

        // Dibuat PencarianPermintaanSeeder, supaya konfirmasi FL-1001 menaikkan Laporan Dampak.
        $permintaan = Permintaan::where('id_penerima', $penerima->id_pengguna)
            ->where('status_permintaan', Permintaan::DISETUJUI)
            ->first();

        $jadwal = JadwalPickup::firstOrCreate(
            [
                'id_donatur' => $donatur->id_pengguna,
                'id_penerima' => $penerima->id_pengguna,
                'id_titik' => $titik->id_titik,
                'status_jadwal' => 'Dijadwalkan',
            ],
            [
                'id_permintaan' => $permintaan?->id_permintaan,
                'slot_waktu' => now()->addHours(2)->startOfHour(),
            ]
        );

        KonfirmasiSerahTerima::firstOrCreate(
            ['kode_pickup' => 'FL-1001'],
            [
                'id_jadwal_pickup' => $jadwal->id_jadwal_pickup,
                'status_serah_terima' => 'Menunggu',
            ]
        );

        TugasPengantaran::firstOrCreate(
            ['id_jadwal_pickup' => $jadwal->id_jadwal_pickup],
            [
                'id_relawan' => null,
                'status_pengantaran' => 'Tersedia',
            ]
        );

        $jadwalMenunggu = JadwalPickup::firstOrCreate(
            [
                'id_donatur' => $donatur->id_pengguna,
                'id_penerima' => $penerima->id_pengguna,
                'id_titik' => $titik->id_titik,
                'status_jadwal' => 'Menunggu',
            ],
            [
                'id_permintaan' => null,
                'slot_waktu' => now()->addDays(2)->setTime(11, 0),
            ]
        );

        KonfirmasiSerahTerima::firstOrCreate(
            ['kode_pickup' => 'FL-1002'],
            [
                'id_jadwal_pickup' => $jadwalMenunggu->id_jadwal_pickup,
                'status_serah_terima' => 'Menunggu',
            ]
        );
    }
}