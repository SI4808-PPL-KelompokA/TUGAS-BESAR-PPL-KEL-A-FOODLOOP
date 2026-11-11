<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\VerifikasiMitra;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh Modul 1 Akun & Mitra (pemilik: Nug).
 * Dipanggil otomatis dari DatabaseSeeder, jadi cukup isi run() di sini.
 *
 * KHUSUS lokal: akun mitra@foodloop.test diberi data usaha yang sudah Terverifikasi,
 * supaya modul lain (mis. listing) bisa langsung diuji tanpa lewat verifikasi Admin.
 */
class AkunMitraSeeder extends Seeder
{
    private const BERKAS_CONTOH = 'verifikasi_mitra/contoh-mitra.pdf';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $penggunaMitra = Pengguna::where('email', 'mitra@foodloop.test')->first();
        $admin = Pengguna::where('email', 'admin@foodloop.test')->first();

        if (! $penggunaMitra) {
            $this->command?->warn('AkunMitraSeeder dilewati: akun mitra contoh belum ada.');

            return;
        }

        $mitra = Mitra::updateOrCreate(
            ['id_pengguna' => $penggunaMitra->id_pengguna],
            [
                'nama_mitra' => 'Warung Bu Sari',
                'jenis_mitra' => 'Restoran',
                'alamat' => Mitra::gabungAlamat('Jl. Dipatiukur No. 12, Coblong', 'Bandung', '40132'),
                'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
            ],
        );

        // Berkas bukti contoh (PDF kosong) supaya halaman verifikasi Admin punya sesuatu untuk dibuka.
        Storage::disk('local')->put(self::BERKAS_CONTOH, "%PDF-1.4\n%Contoh dokumen verifikasi FoodLoop (data dummy)\n%%EOF\n");

        VerifikasiMitra::updateOrCreate(
            ['id_mitra' => $mitra->id_mitra],
            [
                'bukti_pendukung' => self::BERKAS_CONTOH,
                'tanggal_pengajuan' => now()->subDays(3),
                'keputusan' => Mitra::STATUS_TERVERIFIKASI,
                'alasan' => null,
                'id_admin' => $admin?->id_pengguna,
                'tanggal_keputusan' => now()->subDays(2),
            ],
        );
    }
}
