<?php

namespace Database\Seeders;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;

class ModerasiKualitasSeeder extends Seeder
{
    public function run(): void
    {
        $pengguna = Pengguna::where('status_akun', 'Aktif')->first();

        if (! $pengguna) {
            $this->command->warn(
                'ModerasiKualitasSeeder dilewati karena belum ada pengguna aktif.'
            );

            return;
        }

        Notifikasi::firstOrCreate([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis_perubahan' => 'Status Permintaan',
            'id_objek' => 1,
            'isi_notifikasi' => 'Status permintaan makanan kamu telah diperbarui.',
        ]);

        Notifikasi::firstOrCreate([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis_perubahan' => 'Status Pickup',
            'id_objek' => 1,
            'isi_notifikasi' => 'Status pickup makanan kamu telah diperbarui.',
        ]);

        $this->command->info(
            'Seeder Moderasi & Kualitas berhasil dijalankan.'
        );
    }
}
