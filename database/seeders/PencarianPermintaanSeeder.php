<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\Pengguna;
use App\Models\Permintaan;
use App\Models\Mitra;
use App\Models\PengikutMitra;
use Illuminate\Database\Seeder;

/**
 * Modul 3 (Nico): permintaan contoh untuk demo, satu per status.
 * KHUSUS pengembangan lokal, tidak dibuat di server (sama seperti AkunContohSeeder).
 *
 * Butuh: akun penerima@foodloop.test (AkunContohSeeder) dan minimal satu listing
 * (seeder modul Listing). Kalau belum ada, seeder ini dilewati tanpa error.
 * Aman dijalankan berulang (tidak menggandakan data).
 */
class PencarianPermintaanSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $penerima = Pengguna::where('email', 'penerima@foodloop.test')->first();

        if ($penerima) {
            $mitraContoh = Mitra::where('status_mitra', Mitra::STATUS_TERVERIFIKASI)
                ->orderBy('id_mitra')
                ->first();

            if ($mitraContoh) {
                PengikutMitra::firstOrCreate([
                    'id_penerima' => $penerima->getKey(),
                    'id_mitra'    => $mitraContoh->getKey(),
                ]);
            }
        }

        $daftarListing = Listing::orderBy('id_listing')->take(4)->get();

        if (! $penerima || $daftarListing->isEmpty()) {
            $this->command?->warn('PencarianPermintaanSeeder dilewati: akun penerima atau listing belum ada.');

            return;
        }

        // [status, catatan, berapa hari lalu diajukan]
        $contoh = [
            [Permintaan::MENUNGGU,   'Untuk kegiatan panti asuhan akhir pekan.', 0],
            [Permintaan::DISETUJUI,  'Akan kami ambil sore ini.',                1],
            [Permintaan::DITOLAK,    'Untuk dibagikan ke warga sekitar.',        3],
            [Permintaan::DIBATALKAN, 'Jadwal kegiatan berubah, kami batalkan.',  5],
        ];

        foreach ($contoh as $i => [$status, $catatan, $hariLalu]) {
            $listing = $daftarListing[$i % $daftarListing->count()];

            $permintaan = Permintaan::firstOrCreate(
                [
                    'id_listing'        => $listing->getKey(),
                    'id_penerima'       => $penerima->getKey(),
                    'status_permintaan' => $status,
                ],
                [
                    'jumlah_porsi' => max(1, min(2, (int) $listing->jumlah_porsi)),
                    'catatan'      => $catatan,
                ],
            );

            if ($permintaan->wasRecentlyCreated) {
                $permintaan->forceFill(['waktu_pengajuan' => now()->subDays($hariLalu)])->save();

                // Permintaan Disetujui berarti stok listing sudah berkurang (sinkron dengan alur setujui).
                $porsi = (int) $permintaan->jumlah_porsi;
                if ($status === Permintaan::DISETUJUI && (int) $listing->jumlah_porsi >= $porsi) {
                    $sisa = (int) $listing->jumlah_porsi - $porsi;
                    $listing->decrement('jumlah_porsi', $porsi, $sisa <= 0 ? ['status_listing' => 'Habis'] : []);
                }
            }
        }
    }
}
