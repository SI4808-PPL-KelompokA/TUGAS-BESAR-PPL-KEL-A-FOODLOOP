<?php

namespace Tests\Feature;

use App\Models\KategoriMakanan;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\TitikPengambilan;
use Database\Seeders\AkunContohSeeder;
use Database\Seeders\AkunMitraSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ListingDonasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(AkunContohSeeder::class);
        $this->seed(AkunMitraSeeder::class);
        $this->seed(ListingDonasiSeeder::class);
    }

    private function buatListing(
        int $jumlahPorsi,
        string $batasKedaluwarsa,
        string $status = Listing::STATUS_AKTIF
    ): Listing {
        $pengguna = Pengguna::where('email', 'mitra@foodloop.test')->firstOrFail();
        $mitra = Mitra::where('id_pengguna', $pengguna->id_pengguna)->firstOrFail();

        $titik = TitikPengambilan::where('id_mitra', $mitra->id_mitra)->firstOrFail();
        $kategori = KategoriMakanan::firstOrFail();

        return Listing::create([
            'id_mitra' => $mitra->id_mitra,
            'id_titik' => $titik->id_titik,
            'id_kategori_makanan' => $kategori->id_kategori_makanan,
            'nama_makanan' => 'Makanan Uji',
            'foto' => '',
            'jumlah_porsi' => $jumlahPorsi,
            'tipe_listing' => Listing::TIPE_GRATIS,
            'harga' => null,
            'batas_kedaluwarsa' => $batasKedaluwarsa,
            'status_listing' => $status,
        ]);
    }

    public function test_listing_dengan_stok_nol_berubah_menjadi_habis(): void
    {
        $listing = $this->buatListing(0, now()->addDay()->toDateTimeString());

        $this->artisan('listing:periksa-status')
            ->assertSuccessful();

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_HABIS,
        ]);
    }

    public function test_listing_kedaluwarsa_dengan_stok_tersisa_berubah_menjadi_kedaluwarsa(): void
    {
        $listing = $this->buatListing(5, now()->subMinute()->toDateTimeString());

        $this->artisan('listing:periksa-status')
            ->assertSuccessful();

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_KEDALUWARSA,
        ]);
    }

    public function test_listing_yang_stoknya_nol_dan_kedaluwarsa_berubah_menjadi_habis(): void
    {
        $listing = $this->buatListing(0, now()->subMinute()->toDateTimeString());

        $this->artisan('listing:periksa-status')
            ->assertSuccessful();

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_HABIS,
        ]);
    }

    public function test_listing_ditutup_dan_ditangguhkan_tidak_diubah(): void
    {
        $ditutup = $this->buatListing(
            0,
            now()->subDay()->toDateTimeString(),
            Listing::STATUS_DITUTUP
        );

        $ditangguhkan = $this->buatListing(
            0,
            now()->subDay()->toDateTimeString(),
            Listing::STATUS_DITANGGUHKAN
        );

        $this->artisan('listing:periksa-status')
            ->assertSuccessful();

        $this->assertDatabaseHas('listing', [
            'id_listing' => $ditutup->id_listing,
            'status_listing' => Listing::STATUS_DITUTUP,
        ]);

        $this->assertDatabaseHas('listing', [
            'id_listing' => $ditangguhkan->id_listing,
            'status_listing' => Listing::STATUS_DITANGGUHKAN,
        ]);
    }

    public function test_listing_yang_sudah_diperbarui_statusnya_tetap_tersimpan(): void
    {
        $listing = $this->buatListing(5, now()->subMinute()->toDateTimeString());

        $this->artisan('listing:periksa-status')
            ->assertSuccessful();

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_KEDALUWARSA,
        ]);

    }
}

