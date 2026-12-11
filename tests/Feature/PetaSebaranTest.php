<?php

namespace Tests\Feature;

use App\Models\KategoriMakanan;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TitikPengambilan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaSebaranTest extends TestCase
{
    use RefreshDatabase;

    // Pusat pencarian: sekitar Bandung. 0,02 derajat lintang = sekitar 2,2 km.
    private const LAT = -6.914744;
    private const LNG = 107.609810;
    private const SELISIH_2_KM = 0.02;
    private const SELISIH_JAUH = 0.5;

    private Pengguna $penerima;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
    }

    private function buatPengguna(string $namaPeran): Pengguna
    {
        $peran = Peran::where('nama_peran', $namaPeran)->firstOrFail();

        return Pengguna::create([
            'id_peran' => $peran->id_peran,
            'nama' => 'Pengguna Test',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => 'Aktif',
        ]);
    }

    private function buatMitra(string $status = 'Terverifikasi'): Mitra
    {
        $donatur = $this->buatPengguna(Peran::MITRA);

        return Mitra::create([
            'id_pengguna' => $donatur->id_pengguna,
            'nama_mitra' => 'Mitra Test',
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => $status,
        ]);
    }

    /**
     * Buat satu titik pengambilan beserta satu listing.
     * $selisihLat menggeser titik ke utara dari pusat pencarian.
     */
    private function buatListing(float $selisihLat = 0.0, array $listing = [], string $statusMitra = 'Terverifikasi'): Listing
    {
        $mitra = $this->buatMitra($statusMitra);

        $titik = TitikPengambilan::create([
            'id_mitra' => $mitra->id_mitra,
            'nama_titik' => 'Titik ' . fake()->unique()->word(),
            'alamat' => 'Bandung',
            'latitude' => self::LAT + $selisihLat,
            'longitude' => self::LNG,
        ]);

        $kategori = KategoriMakanan::firstOrCreate(['nama_kategori' => 'Makanan Test']);

        return Listing::create(array_merge([
            'id_mitra' => $mitra->id_mitra,
            'id_titik' => $titik->id_titik,
            'id_kategori_makanan' => $kategori->id_kategori_makanan,
            'nama_makanan' => 'Nasi Test',
            'foto' => 'test.jpg',
            'jumlah_porsi' => 5,
            'tipe_listing' => 'Gratis',
            'harga' => null,
            'batas_kedaluwarsa' => now()->addDay(),
            'status_listing' => 'Aktif',
        ], $listing));
    }

    private function ambilData(int $radius, ?Pengguna $sebagai = null)
    {
        return $this->actingAs($sebagai ?? $this->penerima)
            ->getJson(route('peta.data', [
                'lat' => self::LAT,
                'lng' => self::LNG,
                'radius' => $radius,
            ]));
    }

    // ---------- Akses ----------

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('peta.index'))->assertRedirect(route('login'));

        $this->get(route('peta.data', ['lat' => self::LAT, 'lng' => self::LNG, 'radius' => 5]))
            ->assertRedirect(route('login'));
    }

    public function test_penerima_dapat_membuka_halaman_peta(): void
    {
        $this->actingAs($this->penerima)
            ->get(route('peta.index'))
            ->assertOk();
    }

    public function test_peran_lain_ditolak(): void
    {
        foreach ([Peran::MITRA, Peran::RELAWAN] as $namaPeran) {
            $pengguna = $this->buatPengguna($namaPeran);

            $this->actingAs($pengguna)->get(route('peta.index'))->assertForbidden();
            $this->ambilData(5, $pengguna)->assertForbidden();
        }
    }

    // ---------- Validasi ----------

    public function test_radius_di_luar_pilihan_ditolak(): void
    {
        $this->ambilData(3)->assertStatus(422)->assertJsonValidationErrors('radius');
    }

    public function test_koordinat_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->penerima)
            ->getJson(route('peta.data', ['lat' => 120, 'lng' => 107.6, 'radius' => 5]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('lat');

        $this->actingAs($this->penerima)
            ->getJson(route('peta.data'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat', 'lng', 'radius']);
    }

    // ---------- Hasil pencarian ----------

    public function test_listing_dalam_radius_ikut(): void
    {
        $this->buatListing();

        $this->ambilData(1)
            ->assertOk()
            ->assertJsonPath('total_listing', 1)
            ->assertJsonPath('total_area', 1)
            ->assertJsonPath('radius_km', 1)
            ->assertJsonPath('kelompok.0.listing.0.nama_makanan', 'Nasi Test');
    }

    public function test_listing_di_luar_radius_tidak_ikut(): void
    {
        $this->buatListing(0.0);                          // sekitar 0 km
        $this->buatListing(self::SELISIH_2_KM);           // sekitar 2,2 km
        $this->buatListing(self::SELISIH_JAUH);           // sekitar 55 km

        $this->ambilData(1)->assertOk()->assertJsonPath('total_area', 1);
        $this->ambilData(5)->assertOk()->assertJsonPath('total_area', 2);
    }

    public function test_hasil_diurutkan_dari_yang_terdekat(): void
    {
        $this->buatListing(self::SELISIH_2_KM, ['nama_makanan' => 'Roti Jauh']);
        $this->buatListing(0.0, ['nama_makanan' => 'Nasi Dekat']);

        $this->ambilData(5)
            ->assertOk()
            ->assertJsonPath('kelompok.0.listing.0.nama_makanan', 'Nasi Dekat')
            ->assertJsonPath('kelompok.1.listing.0.nama_makanan', 'Roti Jauh');
    }

    public function test_listing_kedaluwarsa_tidak_ikut(): void
    {
        $this->buatListing(0.0, ['batas_kedaluwarsa' => now()->subHour()]);

        $this->ambilData(5)->assertOk()->assertJsonPath('total_listing', 0);
    }

    public function test_listing_yang_tidak_aktif_atau_habis_tidak_ikut(): void
    {
        $this->buatListing(0.0, ['status_listing' => 'Ditutup']);
        $this->buatListing(0.0, ['status_listing' => 'Habis', 'jumlah_porsi' => 0]);
        $this->buatListing(0.0, ['jumlah_porsi' => 0]);

        $this->ambilData(5)->assertOk()->assertJsonPath('total_listing', 0);
    }

    public function test_listing_mitra_tidak_terverifikasi_tidak_ikut(): void
    {
        $this->buatListing(0.0, [], 'Ditangguhkan');

        $this->ambilData(5)->assertOk()->assertJsonPath('total_listing', 0);
    }
}
