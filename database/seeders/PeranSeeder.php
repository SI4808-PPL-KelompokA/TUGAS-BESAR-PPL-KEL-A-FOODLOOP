<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PeranSeeder extends Seeder
{
    /**
     * Isi data awal tabel peran (ERD 4.3.1).
     * Periksa nama peran terlebih dahulu agar tidak terjadi duplikasi.
     */
    public function run(): void
    {
        $now = now();

        $daftarPeran = [
            [
                'nama_peran' => 'Admin',
                'keterangan' => 'Mengelola verifikasi mitra, moderasi laporan, serta konten edukasi dan kampanye.',
            ],
            [
                'nama_peran' => 'Mitra/Donatur',
                'keterangan' => 'Mengelola profil usaha, titik pengambilan, listing makanan, dan jadwal surplus.',
            ],
            [
                'nama_peran' => 'Penerima',
                'keterangan' => 'Mencari listing, mengajukan permintaan, dan mengikuti mitra.',
            ],
            [
                'nama_peran' => 'Relawan',
                'keterangan' => 'Mengambil dan menyelesaikan tugas pengantaran makanan.',
            ],
        ];

        foreach ($daftarPeran as $peran) {
            $sudahAda = DB::table('peran')
                ->where('nama_peran', $peran['nama_peran'])
                ->exists();

            if (! $sudahAda) {
                DB::table('peran')->insert([
                    'nama_peran' => $peran['nama_peran'],
                    'keterangan' => $peran['keterangan'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
