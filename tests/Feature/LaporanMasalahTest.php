<?php

namespace Tests\Feature;

use App\Models\LaporanMasalah;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanMasalahTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $penerima;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->admin = $this->buatPengguna(Peran::ADMIN);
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

    private function buatLaporan(): LaporanMasalah
    {
        return LaporanMasalah::create([
            'id_pelapor' => $this->penerima->id_pengguna,
            'jenis_objek' => LaporanMasalah::OBJEK_POSTINGAN_SHARING,
            'id_objek' => 1,
            'kategori_masalah' => 'Spam',
            'deskripsi_masalah' => null,
            'bukti_foto' => null,
            'status_laporan' => 'Baru',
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
}
