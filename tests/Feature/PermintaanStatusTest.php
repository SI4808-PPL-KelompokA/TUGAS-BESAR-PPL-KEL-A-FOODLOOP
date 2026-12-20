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

/**
 * PBI-07: setujui, tolak, dan batalkan permintaan (logika ada di model Permintaan).
 */
class PermintaanStatusTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $penerima;
    private Pengguna $donatur;
    private Mitra $mitra;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->donatur = $this->buatPengguna(Peran::MITRA);
        $this->mitra = $this->buatMitra($this->donatur);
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

    private function buatMitra(Pengguna $pemilik): Mitra
    {
        return Mitra::create([
            'id_pengguna' => $pemilik->id_pengguna,
            'nama_mitra' => 'Mitra Test',
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => 'Terverifikasi',
        ]);
    }

    private function buatListing(array $override = []): Listing
    {
        $titik = TitikPengambilan::create([
            'id_mitra' => $this->mitra->id_mitra,
            'nama_titik' => 'Titik Test',
            'alamat' => 'Bandung',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
        ]);

        $kategori = KategoriMakanan::firstOrCreate(['nama_kategori' => 'Makanan Test']);

        return Listing::create(array_merge([
            'id_mitra' => $this->mitra->id_mitra,
            'id_titik' => $titik->id_titik,
            'id_kategori_makanan' => $kategori->id_kategori_makanan,
            'nama_makanan' => 'Nasi Test',
            'foto' => 'test.jpg',
            'jumlah_porsi' => 5,
            'tipe_listing' => 'Gratis',
            'harga' => null,
            'batas_kedaluwarsa' => now()->addDay(),
            'status_listing' => 'Aktif',
        ], $override));
    }

    private function buatPermintaan(Listing $listing, int $porsi, string $status = Permintaan::MENUNGGU): Permintaan
    {
        return Permintaan::create([
            'id_listing' => $listing->id_listing,
            'id_penerima' => $this->penerima->id_pengguna,
            'jumlah_porsi' => $porsi,
            'catatan' => null,
            'status_permintaan' => $status,
        ]);
    }

    // ---------- Setujui ----------

    public function test_donatur_menyetujui_permintaan_dan_stok_berkurang(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 2);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertSessionHas('success');

        $this->assertSame(Permintaan::DISETUJUI, $permintaan->fresh()->status_permintaan);
        $this->assertSame(3, (int) $listing->fresh()->jumlah_porsi);
        $this->assertSame('Aktif', $listing->fresh()->status_listing);
    }

    public function test_listing_menjadi_habis_saat_stok_nol(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 5);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertSessionHas('success');

        $this->assertSame(0, (int) $listing->fresh()->jumlah_porsi);
        $this->assertSame('Habis', $listing->fresh()->status_listing);
    }

    public function test_persetujuan_ditolak_bila_stok_tidak_cukup(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 1]);
        $permintaan = $this->buatPermintaan($listing, 3);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertSessionHas('error');

        $this->assertSame(Permintaan::MENUNGGU, $permintaan->fresh()->status_permintaan);
        $this->assertSame(1, (int) $listing->fresh()->jumlah_porsi);
    }

    public function test_persetujuan_ditolak_bila_listing_kedaluwarsa(): void
    {
        $listing = $this->buatListing(['batas_kedaluwarsa' => now()->subHour()]);
        $permintaan = $this->buatPermintaan($listing, 1);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertSessionHas('error');

        $this->assertSame(Permintaan::MENUNGGU, $permintaan->fresh()->status_permintaan);
    }

    public function test_permintaan_yang_sudah_diproses_tidak_dapat_disetujui_lagi(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 2, Permintaan::DISETUJUI);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertSessionHas('error');

        $this->assertSame(5, (int) $listing->fresh()->jumlah_porsi);
    }

    public function test_donatur_lain_tidak_boleh_menyetujui(): void
    {
        $listing = $this->buatListing();
        $permintaan = $this->buatPermintaan($listing, 1);

        $donaturLain = $this->buatPengguna(Peran::MITRA);
        $this->buatMitra($donaturLain);

        $this->actingAs($donaturLain)
            ->patch(route('permintaan.masuk.setujui', $permintaan))
            ->assertForbidden();

        $this->assertSame(Permintaan::MENUNGGU, $permintaan->fresh()->status_permintaan);
    }

    // ---------- Tolak ----------

    public function test_donatur_menolak_permintaan_dan_stok_tetap(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 2);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.tolak', $permintaan))
            ->assertSessionHas('success');

        $this->assertSame(Permintaan::DITOLAK, $permintaan->fresh()->status_permintaan);
        $this->assertSame(5, (int) $listing->fresh()->jumlah_porsi);
    }

    public function test_permintaan_yang_sudah_diproses_tidak_dapat_ditolak(): void
    {
        $listing = $this->buatListing();
        $permintaan = $this->buatPermintaan($listing, 1, Permintaan::DISETUJUI);

        $this->actingAs($this->donatur)
            ->patch(route('permintaan.masuk.tolak', $permintaan))
            ->assertSessionHas('error');

        $this->assertSame(Permintaan::DISETUJUI, $permintaan->fresh()->status_permintaan);
    }

    // ---------- Batalkan ----------

    public function test_penerima_membatalkan_permintaan_yang_menunggu(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 2);

        $this->actingAs($this->penerima)
            ->patch(route('permintaan.batalkan', $permintaan))
            ->assertSessionHas('success');

        $this->assertSame(Permintaan::DIBATALKAN, $permintaan->fresh()->status_permintaan);
        $this->assertSame(5, (int) $listing->fresh()->jumlah_porsi);
    }

    public function test_permintaan_yang_sudah_diproses_tidak_dapat_dibatalkan(): void
    {
        $listing = $this->buatListing();
        $permintaan = $this->buatPermintaan($listing, 1, Permintaan::DISETUJUI);

        $this->actingAs($this->penerima)
            ->patch(route('permintaan.batalkan', $permintaan))
            ->assertSessionHas('error');

        $this->assertSame(Permintaan::DISETUJUI, $permintaan->fresh()->status_permintaan);
    }

    public function test_penerima_lain_tidak_boleh_membatalkan(): void
    {
        $listing = $this->buatListing();
        $permintaan = $this->buatPermintaan($listing, 1);
        $penerimaLain = $this->buatPengguna(Peran::PENERIMA);

        $this->actingAs($penerimaLain)
            ->patch(route('permintaan.batalkan', $permintaan))
            ->assertForbidden();

        $this->assertSame(Permintaan::MENUNGGU, $permintaan->fresh()->status_permintaan);
    }

    // ---------- Selesaikan (dipanggil PBI-12 saat serah terima) ----------

    public function test_permintaan_disetujui_dapat_diselesaikan(): void
    {
        $listing = $this->buatListing(['jumlah_porsi' => 5]);
        $permintaan = $this->buatPermintaan($listing, 2, Permintaan::DISETUJUI);

        $this->assertNull($permintaan->selesaikan());

        $this->assertSame(Permintaan::SELESAI, $permintaan->fresh()->status_permintaan);
        $this->assertSame(5, (int) $listing->fresh()->jumlah_porsi);
    }

    public function test_hanya_permintaan_disetujui_yang_dapat_diselesaikan(): void
    {
        $listing = $this->buatListing();

        foreach ([Permintaan::MENUNGGU, Permintaan::DITOLAK, Permintaan::DIBATALKAN, Permintaan::SELESAI] as $status) {
            $permintaan = $this->buatPermintaan($listing, 1, $status);

            $this->assertNotNull($permintaan->selesaikan(), "Status $status seharusnya ditolak.");
            $this->assertSame($status, $permintaan->fresh()->status_permintaan);
        }
    }

    public function test_selesaikan_dapat_dipanggil_di_dalam_transaksi_pemanggil(): void
    {
        $listing = $this->buatListing();
        $permintaan = $this->buatPermintaan($listing, 1, Permintaan::DISETUJUI);

        \Illuminate\Support\Facades\DB::transaction(function () use ($permintaan) {
            $this->assertNull($permintaan->selesaikan());
        });

        $this->assertSame(Permintaan::SELESAI, $permintaan->fresh()->status_permintaan);
    }
}