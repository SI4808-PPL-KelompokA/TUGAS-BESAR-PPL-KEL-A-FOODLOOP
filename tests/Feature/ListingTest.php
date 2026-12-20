<?php

namespace Tests\Feature;

use App\Models\KategoriMakanan;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\Permintaan;
use App\Models\TitikPengambilan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_yang_memiliki_permintaan_tidak_bisa_dihapus(): void
    {
        $this->seed(\Database\Seeders\PeranSeeder::class);

        $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();
        $peranPenerima = Peran::where('nama_peran', Peran::PENERIMA)->firstOrFail();

        $donatur = Pengguna::create([
            'id_peran' => $peranMitra->id_peran,
            'nama' => 'Donatur Test',
            'email' => 'donatur@test.com',
            'kata_sandi' => 'rahasia123',
            'status_akun' => 'Aktif',
        ]);

        $penerima = Pengguna::create([
            'id_peran' => $peranPenerima->id_peran,
            'nama' => 'Penerima Test',
            'email' => 'penerima@test.com',
            'kata_sandi' => 'rahasia123',
            'status_akun' => 'Aktif',
        ]);

        $mitra = Mitra::create([
            'id_pengguna' => $donatur->id_pengguna,
            'nama_mitra' => 'Mitra Test',
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
        ]);

        $titik = TitikPengambilan::create([
            'id_mitra' => $mitra->id_mitra,
            'nama_titik' => 'Titik Test',
            'alamat' => 'Bandung',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
        ]);

        $kategori = KategoriMakanan::firstOrCreate([
            'nama_kategori' => 'Makanan Test',
        ]);

        $listing = Listing::create([
            'id_mitra' => $mitra->id_mitra,
            'id_titik' => $titik->id_titik,
            'id_kategori_makanan' => $kategori->id_kategori_makanan,
            'nama_makanan' => 'Nasi Test',
            'foto' => 'test.jpg',
            'jumlah_porsi' => 5,
            'tipe_listing' => 'Gratis',
            'harga' => null,
            'batas_kedaluwarsa' => now()->addDay(),
            'status_listing' => Listing::STATUS_AKTIF,
        ]);

        $permintaan = Permintaan::create([
            'id_listing' => $listing->id_listing,
            'id_penerima' => $penerima->id_pengguna,
            'jumlah_porsi' => 2,
            'catatan' => null,
            'status_permintaan' => Permintaan::MENUNGGU,
        ]);

        $this->actingAs($donatur)
            ->delete(route('listing.destroy', $listing))
            ->assertRedirect(route('listing.index'))
            ->assertSessionHas('galat', 'Gunakan Tutup Listing');

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
        ]);

        $this->assertDatabaseHas('permintaan', [
            'id_permintaan' => $permintaan->id_permintaan,
        ]);
    }
}