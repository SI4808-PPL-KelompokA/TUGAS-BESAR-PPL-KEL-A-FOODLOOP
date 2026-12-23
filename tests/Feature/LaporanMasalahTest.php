<?php

namespace Tests\Feature;

use App\Models\KategoriMakanan;
use App\Models\LaporanMasalah;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TitikPengambilan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanMasalahTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $penerima;
    private Pengguna $donatur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->admin = $this->buatPengguna(Peran::ADMIN);
        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->donatur = $this->buatPengguna(Peran::MITRA);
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

    private function buatLaporan(
        string $jenisObjek = LaporanMasalah::OBJEK_POSTINGAN_SHARING,
        int $idObjek = 1
    ): LaporanMasalah {
        return LaporanMasalah::create([
            'id_pelapor' => $this->penerima->id_pengguna,
            'jenis_objek' => $jenisObjek,
            'id_objek' => $idObjek,
            'kategori_masalah' => 'Spam',
            'deskripsi_masalah' => null,
            'bukti_foto' => null,
            'status_laporan' => 'Baru',
        ]);
    }

    private function buatListing(): Listing
    {
        $mitra = Mitra::create([
            'id_pengguna' => $this->donatur->id_pengguna,
            'nama_mitra' => 'Mitra Test',
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => 'Terverifikasi',
        ]);

        $titik = TitikPengambilan::create([
            'id_mitra' => $mitra->id_mitra,
            'nama_titik' => 'Titik Test',
            'alamat' => 'Bandung',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
        ]);

        $kategori = KategoriMakanan::create([
            'nama_kategori' => 'Makanan Test',
        ]);

        return Listing::create([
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
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_daftar_laporan(): void
    {
        $this->get(route('laporan-masalah.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_bukan_admin_ditolak_membuka_daftar_laporan(): void
    {
        $this->actingAs($this->penerima)
            ->get(route('laporan-masalah.index'))
            ->assertForbidden();
    }

    public function test_admin_dapat_membuka_daftar_laporan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('laporan-masalah.index'))
            ->assertOk();
    }

    public function test_admin_dapat_membuka_detail_laporan(): void
    {
        $laporan = $this->buatLaporan();

        $this->actingAs($this->admin)
            ->get(route('laporan-masalah.show', $laporan->id_laporan_masalah))
            ->assertOk();
    }

    public function test_admin_dapat_menyimpan_tindak_lanjut_laporan(): void
    {
        $laporan = $this->buatLaporan();

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Ditindaklanjuti',
                    'jenis_tindakan' => 'Peringatan kepada pemilik postingan.',
                    'balasan_pelapor' => 'Laporan sudah ditindaklanjuti.',
                ]
            )
            ->assertRedirect(
                route('laporan-masalah.show', $laporan->id_laporan_masalah)
            )
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('laporan_masalah', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'status_laporan' => 'Ditindaklanjuti',
        ]);

        $this->assertDatabaseHas('tindak_lanjut', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'id_admin' => $this->admin->id_pengguna,
            'jenis_tindakan' => 'Peringatan kepada pemilik postingan.',
            'balasan_pelapor' => 'Laporan sudah ditindaklanjuti.',
        ]);
    }

    public function test_status_tindak_lanjut_yang_tidak_valid_ditolak(): void
    {
        $laporan = $this->buatLaporan();

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Selesai',
                    'jenis_tindakan' => 'Pemeriksaan laporan.',
                ]
            )
            ->assertSessionHasErrors('status_laporan');

        $this->assertDatabaseHas('laporan_masalah', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'status_laporan' => 'Baru',
        ]);

        $this->assertDatabaseMissing('tindak_lanjut', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
        ]);
    }

    public function test_penerima_dapat_mengirim_laporan_dengan_bukti_foto(): void
    {
        Storage::fake('public');

        $foto = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');

        $this->actingAs($this->penerima)
            ->post(route('laporan-masalah.store'), [
                'jenis_objek' => LaporanMasalah::OBJEK_AKUN,
                'id_objek' => $this->admin->id_pengguna,
                'kategori_masalah' => 'Spam',
                'deskripsi_masalah' => 'Akun terindikasi melakukan spam.',
                'bukti_foto' => $foto,
            ])
            ->assertSessionHasNoErrors();

        $laporan = LaporanMasalah::where('id_pelapor', $this->penerima->id_pengguna)
            ->where('jenis_objek', LaporanMasalah::OBJEK_AKUN)
            ->firstOrFail();

        $this->assertNotNull($laporan->bukti_foto);

        Storage::disk('public')->assertExists($laporan->bukti_foto);
    }

    public function test_kategori_laporan_yang_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->penerima)
            ->post(route('laporan-masalah.store'), [
                'jenis_objek' => LaporanMasalah::OBJEK_AKUN,
                'id_objek' => $this->admin->id_pengguna,
                'kategori_masalah' => 'Kategori Tidak Valid',
                'deskripsi_masalah' => 'Laporan percobaan.',
            ])
            ->assertSessionHasErrors('kategori_masalah');

        $this->assertDatabaseMissing('laporan_masalah', [
            'id_pelapor' => $this->penerima->id_pengguna,
            'kategori_masalah' => 'Kategori Tidak Valid',
        ]);
    }

    public function test_admin_dapat_menangguhkan_listing(): void
    {
        $listing = $this->buatListing();

        $laporan = $this->buatLaporan(
            LaporanMasalah::OBJEK_LISTING,
            $listing->id_listing
        );

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Ditindaklanjuti',
                    'aksi_penangguhan' => 'tangguhkan',
                    'konfirmasi_penangguhan' => '1',
                    'jenis_tindakan' => 'Listing ditangguhkan karena melanggar ketentuan.',
                ]
            )
            ->assertRedirect(
                route('laporan-masalah.show', $laporan->id_laporan_masalah)
            )
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_DITANGGUHKAN,
        ]);

        $this->assertDatabaseHas('tindak_lanjut', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'id_admin' => $this->admin->id_pengguna,
        ]);
    }

    public function test_admin_dapat_menangguhkan_akun(): void
    {
        $laporan = $this->buatLaporan(
            LaporanMasalah::OBJEK_AKUN,
            $this->donatur->id_pengguna
        );

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Ditindaklanjuti',
                    'aksi_penangguhan' => 'tangguhkan',
                    'konfirmasi_penangguhan' => '1',
                    'jenis_tindakan' => 'Akun ditangguhkan karena melanggar ketentuan.',
                ]
            )
            ->assertRedirect(
                route('laporan-masalah.show', $laporan->id_laporan_masalah)
            )
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $this->donatur->id_pengguna,
            'status_akun' => Pengguna::STATUS_DITANGGUHKAN,
        ]);

        $this->assertDatabaseHas('tindak_lanjut', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'id_admin' => $this->admin->id_pengguna,
        ]);
    }

    public function test_menangguhkan_akun_mitra_menyembunyikan_listing(): void
    {
        $listing = $this->buatListing();
        $laporan = $this->buatLaporan(
            LaporanMasalah::OBJEK_AKUN,
            $this->donatur->id_pengguna
        );

        $this->actingAs($this->penerima)
            ->get(route('cari.index'))
            ->assertSee($listing->nama_makanan);

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Ditindaklanjuti',
                    'aksi_penangguhan' => 'tangguhkan',
                    'konfirmasi_penangguhan' => '1',
                    'jenis_tindakan' => 'Akun ditangguhkan karena melanggar ketentuan.',
                ]
            )
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('mitra', [
            'id_mitra' => $listing->id_mitra,
            'status_mitra' => Mitra::STATUS_DITANGGUHKAN,
        ]);

        $this->actingAs($this->penerima)
            ->get(route('cari.index'))
            ->assertOk()
            ->assertDontSee($listing->nama_makanan);

        $this->actingAs($this->penerima)
            ->post(route('permintaan.store'), [
                'id_listing' => $listing->id_listing,
                'jumlah_porsi' => 1,
            ])
            ->assertSessionHasErrors('id_listing');

        $this->assertDatabaseCount('permintaan', 0);
    }

    public function test_laporan_ditolak_tidak_dapat_disertai_penangguhan(): void
    {
        $listing = $this->buatListing();

        $laporan = $this->buatLaporan(
            LaporanMasalah::OBJEK_LISTING,
            $listing->id_listing
        );

        $this->actingAs($this->admin)
            ->post(
                route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah),
                [
                    'status_laporan' => 'Ditolak',
                    'aksi_penangguhan' => 'tangguhkan',
                    'konfirmasi_penangguhan' => '1',
                    'jenis_tindakan' => 'Laporan ditolak.',
                ]
            )
            ->assertSessionHasErrors('aksi_penangguhan');

        $this->assertDatabaseHas('listing', [
            'id_listing' => $listing->id_listing,
            'status_listing' => Listing::STATUS_AKTIF,
        ]);

        $this->assertDatabaseHas('laporan_masalah', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'status_laporan' => 'Baru',
        ]);

        $this->assertDatabaseMissing('tindak_lanjut', [
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
        ]);
    }

    public function test_donatur_tidak_dapat_melaporkan_listing_milik_sendiri(): void
    {
        $listing = $this->buatListing();

        $this->actingAs($this->donatur)
            ->post(route('laporan-masalah.store'), [
                'jenis_objek' => LaporanMasalah::OBJEK_LISTING,
                'id_objek' => $listing->id_listing,
                'kategori_masalah' => 'Tidak sesuai',
                'deskripsi_masalah' => 'Laporan listing sendiri.',
            ])
            ->assertSessionHasErrors([
                'id_objek' => 'Anda tidak dapat melaporkan listing milik sendiri.',
            ]);

        $this->assertDatabaseMissing('laporan_masalah', [
            'id_pelapor' => $this->donatur->id_pengguna,
            'jenis_objek' => LaporanMasalah::OBJEK_LISTING,
            'id_objek' => $listing->id_listing,
        ]);
    }

    public function test_penerima_dapat_melaporkan_listing_milik_pengguna_lain(): void
    {
        $listing = $this->buatListing();

        $this->actingAs($this->penerima)
            ->post(route('laporan-masalah.store'), [
                'jenis_objek' => LaporanMasalah::OBJEK_LISTING,
                'id_objek' => $listing->id_listing,
                'kategori_masalah' => 'Tidak sesuai',
                'deskripsi_masalah' => 'Laporan listing pengguna lain.',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('laporan_masalah', [
            'id_pelapor' => $this->penerima->id_pengguna,
            'jenis_objek' => LaporanMasalah::OBJEK_LISTING,
            'id_objek' => $listing->id_listing,
            'kategori_masalah' => 'Tidak sesuai',
            'status_laporan' => 'Baru',
        ]);
    }
}
