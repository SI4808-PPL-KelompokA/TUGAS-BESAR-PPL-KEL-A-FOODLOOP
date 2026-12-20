<?php

namespace Tests\Feature;

use App\Models\KategoriMakanan;
use App\Models\JadwalSurplus;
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
    public function test_listing_gratis_disimpan_dengan_harga_null(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Test',
        'email' => 'donatur-gratis@test.com',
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

    \Illuminate\Support\Facades\Storage::fake('public');

    $response = $this->actingAs($donatur)->post(route('listing.store'), [
        'nama_makanan' => 'Nasi Gratis',
        'foto' => \Illuminate\Http\UploadedFile::fake()->create('nasi.jpg', 100, 'image/jpeg'),
        'jumlah_porsi' => 10,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => 50000,
        'batas_kedaluwarsa' => now()->addDay()->format('Y-m-d H:i:s'),
        'id_kategori_makanan' => $kategori->id_kategori_makanan,
        'id_titik' => $titik->id_titik,
    ]);

    $response->assertRedirect(route('listing.index'))
        ->assertSessionHas('sukses');

    $this->assertDatabaseHas('listing', [
        'id_mitra' => $mitra->id_mitra,
        'nama_makanan' => 'Nasi Gratis',
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'status_listing' => Listing::STATUS_AKTIF,
    ]);
}

public function test_mitra_lain_tidak_bisa_melihat_atau_mengedit_listing(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $pemilik = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Pemilik Listing',
        'email' => 'pemilik@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitraPemilik = Mitra::create([
        'id_pengguna' => $pemilik->id_pengguna,
        'nama_mitra' => 'Mitra Pemilik',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $penggunaLain = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Mitra Lain',
        'email' => 'lain@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    Mitra::create([
        'id_pengguna' => $penggunaLain->id_pengguna,
        'nama_mitra' => 'Mitra Lain',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $titik = TitikPengambilan::create([
        'id_mitra' => $mitraPemilik->id_mitra,
        'nama_titik' => 'Titik Pemilik',
        'alamat' => 'Bandung',
        'latitude' => -6.914744,
        'longitude' => 107.609810,
    ]);

    $kategori = KategoriMakanan::firstOrCreate([
        'nama_kategori' => 'Makanan Test',
    ]);

    $listing = Listing::create([
        'id_mitra' => $mitraPemilik->id_mitra,
        'id_titik' => $titik->id_titik,
        'id_kategori_makanan' => $kategori->id_kategori_makanan,
        'nama_makanan' => 'Nasi Pemilik',
        'foto' => 'test.jpg',
        'jumlah_porsi' => 5,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
        'status_listing' => Listing::STATUS_AKTIF,
    ]);

    $this->actingAs($penggunaLain)
        ->get(route('listing.show', $listing))
        ->assertNotFound();

    $this->get(route('listing.edit', $listing))
        ->assertNotFound();
    }

    public function test_listing_ditutup_tidak_bisa_diedit(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Test',
        'email' => 'donatur-ditutup@test.com',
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
        'nama_makanan' => 'Nasi Ditutup',
        'foto' => 'test.jpg',
        'jumlah_porsi' => 5,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
        'status_listing' => Listing::STATUS_DITUTUP,
    ]);

    $this->actingAs($donatur)
        ->get(route('listing.edit', $listing))
        ->assertForbidden();
    }

public function test_pemilik_bisa_menutup_listing_aktif(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Test',
        'email' => 'donatur-tutup@test.com',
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
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
        'status_listing' => Listing::STATUS_AKTIF,
    ]);

    $this->actingAs($donatur)
        ->post(route('listing.close', $listing))
        ->assertRedirect(route('listing.show', $listing))
        ->assertSessionHas('sukses');

    $this->assertDatabaseHas('listing', [
        'id_listing' => $listing->id_listing,
        'status_listing' => Listing::STATUS_DITUTUP,
    ]);
    }

public function test_mitra_belum_terverifikasi_tidak_bisa_membuat_listing(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Belum Verifikasi',
        'email' => 'donatur-belum-verifikasi@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Belum Verifikasi',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_MENUNGGU,
    ]);

    $this->actingAs($donatur)
        ->get(route('listing.create'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(
            'galat',
            'Fitur ini bisa dipakai setelah data usahamu diverifikasi Admin.'
        );

    $this->post(route('listing.store'), [])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(
            'galat',
            'Fitur ini bisa dipakai setelah data usahamu diverifikasi Admin.'
        );
    }

    public function test_katalog_hanya_menampilkan_listing_yang_masih_tersedia(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();
    $peranPenerima = Peran::where('nama_peran', Peran::PENERIMA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Test',
        'email' => 'donatur-katalog@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $penerima = Pengguna::create([
        'id_peran' => $peranPenerima->id_peran,
        'nama' => 'Penerima Test',
        'email' => 'penerima-katalog@test.com',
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

    $dataListing = [
        'id_mitra' => $mitra->id_mitra,
        'id_titik' => $titik->id_titik,
        'id_kategori_makanan' => $kategori->id_kategori_makanan,
        'foto' => 'test.jpg',
        'jumlah_porsi' => 5,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
    ];

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Nasi Aktif',
        'status_listing' => Listing::STATUS_AKTIF,
    ]));

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Nasi Ditutup',
        'status_listing' => Listing::STATUS_DITUTUP,
    ]));

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Nasi Habis',
        'jumlah_porsi' => 0,
        'status_listing' => Listing::STATUS_HABIS,
    ]));

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Nasi Kedaluwarsa',
        'batas_kedaluwarsa' => now()->subDay(),
        'status_listing' => Listing::STATUS_KEDALUWARSA,
    ]));

    $response = $this->actingAs($penerima)
        ->get(route('cari.index'));

    $response->assertOk()
        ->assertViewHas('daftarListing', function ($daftarListing) {
            return $daftarListing->count() === 1
                && $daftarListing->first()->nama_makanan === 'Nasi Aktif';
        });
    }
    public function test_katalog_bisa_difilter_berdasarkan_nama_makanan(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();
    $peranPenerima = Peran::where('nama_peran', Peran::PENERIMA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Filter',
        'email' => 'donatur-filter@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $penerima = Pengguna::create([
        'id_peran' => $peranPenerima->id_peran,
        'nama' => 'Penerima Filter',
        'email' => 'penerima-filter@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitra = Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Filter',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $titik = TitikPengambilan::create([
        'id_mitra' => $mitra->id_mitra,
        'nama_titik' => 'Titik Filter',
        'alamat' => 'Bandung',
        'latitude' => -6.914744,
        'longitude' => 107.609810,
    ]);

    $kategori = KategoriMakanan::firstOrCreate([
        'nama_kategori' => 'Makanan Filter',
    ]);

    $dataListing = [
        'id_mitra' => $mitra->id_mitra,
        'id_titik' => $titik->id_titik,
        'id_kategori_makanan' => $kategori->id_kategori_makanan,
        'foto' => 'test.jpg',
        'jumlah_porsi' => 5,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
        'status_listing' => Listing::STATUS_AKTIF,
    ];

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Nasi Kuning',
    ]));

    Listing::create(array_merge($dataListing, [
        'nama_makanan' => 'Soto Ayam',
    ]));

    $response = $this->actingAs($penerima)
        ->get(route('cari.index', ['cari' => 'Nasi']));

    $response->assertOk()
        ->assertViewHas('daftarListing', function ($daftarListing) {
            return $daftarListing->count() === 1
                && $daftarListing->first()->nama_makanan === 'Nasi Kuning';
        });
    }
    public function test_katalog_bisa_difilter_berdasarkan_kategori(): void
    
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();
    $peranPenerima = Peran::where('nama_peran', Peran::PENERIMA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Kategori',
        'email' => 'donatur-kategori@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $penerima = Pengguna::create([
        'id_peran' => $peranPenerima->id_peran,
        'nama' => 'Penerima Kategori',
        'email' => 'penerima-kategori@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitra = Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Kategori',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $titik = TitikPengambilan::create([
        'id_mitra' => $mitra->id_mitra,
        'nama_titik' => 'Titik Kategori',
        'alamat' => 'Bandung',
        'latitude' => -6.914744,
        'longitude' => 107.609810,
    ]);

    $kategoriBuah = KategoriMakanan::firstOrCreate([
        'nama_kategori' => 'Buah Test',
    ]);

    $kategoriRoti = KategoriMakanan::firstOrCreate([
        'nama_kategori' => 'Roti Test',
    ]);

    $dataListing = [
        'id_mitra' => $mitra->id_mitra,
        'id_titik' => $titik->id_titik,
        'foto' => 'test.jpg',
        'jumlah_porsi' => 5,
        'tipe_listing' => Listing::TIPE_GRATIS,
        'harga' => null,
        'batas_kedaluwarsa' => now()->addDay(),
        'status_listing' => Listing::STATUS_AKTIF,
    ];

    Listing::create(array_merge($dataListing, [
        'id_kategori_makanan' => $kategoriBuah->id_kategori_makanan,
        'nama_makanan' => 'Pisang',
    ]));

    Listing::create(array_merge($dataListing, [
        'id_kategori_makanan' => $kategoriRoti->id_kategori_makanan,
        'nama_makanan' => 'Roti Cokelat',
    ]));

    $response = $this->actingAs($penerima)
        ->get(route('cari.index', [
            'kategori' => $kategoriBuah->id_kategori_makanan,
        ]));

    $response->assertOk()
        ->assertViewHas('daftarListing', function ($daftarListing) {
            return $daftarListing->count() === 1
                && $daftarListing->first()->nama_makanan === 'Pisang';
        });
    }

public function test_katalog_menampilkan_empty_state_sesuai_filter(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranPenerima = Peran::where(
        'nama_peran',
        Peran::PENERIMA
    )->firstOrFail();

    $penerima = Pengguna::create([
        'id_peran' => $peranPenerima->id_peran,
        'nama' => 'Penerima Empty State',
        'email' => 'penerima-empty-state@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    // Katalog kosong tanpa filter.
    $this->actingAs($penerima)
        ->get(route('cari.index'))
        ->assertOk()
        ->assertSee('Belum ada makanan tersedia')
        ->assertDontSee('Makanan tidak ditemukan');

    // Katalog kosong dengan filter pencarian.
    $this->get(route('cari.index', ['cari' => 'MakananTidakAda']))
        ->assertOk()
        ->assertSee('Makanan tidak ditemukan');
    }

    public function test_form_listing_mengisi_jumlah_porsi_dari_jadwal_surplus(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Jadwal',
        'email' => 'donatur-jadwal@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitra = Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Jadwal',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    TitikPengambilan::create([
        'id_mitra' => $mitra->id_mitra,
        'nama_titik' => 'Titik Jadwal',
        'alamat' => 'Bandung',
        'latitude' => -6.914744,
        'longitude' => 107.609810,
    ]);

    $jadwal = JadwalSurplus::create([
        'id_mitra' => $mitra->id_mitra,
        'hari' => 'Senin',
        'jam' => '10:00',
        'estimasi_porsi' => 25,
    ]);

    $this->actingAs($donatur)
        ->get(route('listing.create', ['jadwal' => $jadwal->id_jadwal_surplus]))
        ->assertOk()
        ->assertViewHas('listing', function ($listing) {
            return $listing->jumlah_porsi === 25;
        });
    }

    public function test_form_listing_tidak_mengambil_porsi_dari_jadwal_mitra_lain(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $penggunaSendiri = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Mitra Sendiri',
        'email' => 'mitra-sendiri@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitraSendiri = Mitra::create([
        'id_pengguna' => $penggunaSendiri->id_pengguna,
        'nama_mitra' => 'Mitra Sendiri',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    TitikPengambilan::create([
        'id_mitra' => $mitraSendiri->id_mitra,
        'nama_titik' => 'Titik Sendiri',
        'alamat' => 'Bandung',
        'latitude' => -6.914744,
        'longitude' => 107.609810,
    ]);

    $penggunaLain = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Mitra Lain',
        'email' => 'mitra-lain@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitraLain = Mitra::create([
        'id_pengguna' => $penggunaLain->id_pengguna,
        'nama_mitra' => 'Mitra Lain',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $jadwalMitraLain = JadwalSurplus::create([
        'id_mitra' => $mitraLain->id_mitra,
        'hari' => 'Senin',
        'jam' => '10:00',
        'estimasi_porsi' => 50,
    ]);

    $this->actingAs($penggunaSendiri)
        ->get(route('listing.create', [
            'jadwal' => $jadwalMitraLain->id_jadwal_surplus,
        ]))
        ->assertOk()
        ->assertViewHas('listing', function ($listing) {
            return $listing->jumlah_porsi === null;
        });
    }
}