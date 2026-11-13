<?php

namespace Database\Seeders;

use App\Models\KategoriMakanan;
use Illuminate\Database\Seeder;

class ListingDonasiSeeder extends Seeder
{
    public function run(): void
    {
        $daftarKategori = [
            'Makanan berat',
            'Roti & kue',
            'Buah & sayur',
            'Minuman',
            'Lainnya',
        ];

        foreach ($daftarKategori as $namaKategori) {
            KategoriMakanan::firstOrCreate([
                'nama_kategori' => $namaKategori,
            ]);
        }
    }
}
