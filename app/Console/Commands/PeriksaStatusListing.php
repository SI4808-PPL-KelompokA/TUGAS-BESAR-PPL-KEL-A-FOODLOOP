<?php

namespace App\Console\Commands;

use App\Models\Listing;
use Illuminate\Console\Command;

class PeriksaStatusListing extends Command
{
    protected $signature = 'listing:periksa-status';

    protected $description = 'Memeriksa dan memperbarui status listing yang habis atau kedaluwarsa';

    public function handle(): int
    {
        $sekarang = now();

        // Stok 0 menjadi Habis, termasuk jika sudah kedaluwarsa.
        $jumlahHabis = Listing::where(
            'status_listing',
            Listing::STATUS_AKTIF
        )
            ->where('jumlah_porsi', 0)
            ->update([
                'status_listing' => Listing::STATUS_HABIS,
            ]);

        // Kedaluwarsa hanya jika stok masih tersedia.
        $jumlahKedaluwarsa = Listing::where(
            'status_listing',
            Listing::STATUS_AKTIF
        )
            ->where('jumlah_porsi', '>', 0)
            ->where('batas_kedaluwarsa', '<=', $sekarang)
            ->update([
                'status_listing' => Listing::STATUS_KEDALUWARSA,
            ]);

        $this->info("Listing berstatus Habis: {$jumlahHabis}");
        $this->info("Listing berstatus Kedaluwarsa: {$jumlahKedaluwarsa}");

        return self::SUCCESS;
    }
}

