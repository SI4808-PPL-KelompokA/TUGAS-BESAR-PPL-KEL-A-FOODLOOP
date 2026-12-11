<?php

namespace App\Console\Commands;

use App\Models\PostinganSharing;
use Illuminate\Console\Command;

class PeriksaStatusPostingan extends Command
{
    protected $signature = 'forum:periksa-status';

    protected $description = 'Memperbarui status postingan forum yang sudah melewati batas waktu';

    public function handle()
    {
        $jumlah = PostinganSharing::where(
            'status_postingan',
            PostinganSharing::STATUS_AKTIF
        )
            ->where('batas_waktu', '<=', now())
            ->update([
                'status_postingan' => PostinganSharing::STATUS_KEDALUWARSA,
            ]);

        $this->info("Berhasil memperbarui {$jumlah} postingan menjadi Kedaluwarsa.");

        return self::SUCCESS;
    }
}
