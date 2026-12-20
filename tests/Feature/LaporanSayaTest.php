<?php

namespace Tests\Feature;

use App\Models\LaporanMasalah;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TindakLanjut;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanSayaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $penerima;
    private Pengguna $penggunaLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->admin = $this->buatPengguna(Peran::ADMIN);
        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->penggunaLain = $this->buatPengguna(Peran::PENERIMA);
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
        Pengguna $pelapor,
        string $deskripsi,
        string $status = LaporanMasalah::STATUS_BARU
    ): LaporanMasalah {
        return LaporanMasalah::create([
            'id_pelapor' => $pelapor->id_pengguna,
            'jenis_objek' => LaporanMasalah::OBJEK_AKUN,
            'id_objek' => $this->admin->id_pengguna,
            'kategori_masalah' => 'Spam',
            'deskripsi_masalah' => $deskripsi,
            'bukti_foto' => null,
            'status_laporan' => $status,
            'waktu_laporan' => now(),
        ]);
    }

    private function buatBalasan(
        LaporanMasalah $laporan,
        ?string $balasan,
        int $menitLalu
    ): TindakLanjut {
        return TindakLanjut::create([
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'id_admin' => $this->admin->id_pengguna,
            'jenis_tindakan' => 'Pemeriksaan laporan.',
            'balasan_pelapor' => $balasan,
            'waktu_tindak_lanjut' => now()->subMinutes($menitLalu),
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('laporan-saya.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_dapat_membuka_laporan_saya(): void
    {
        $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertViewIs('moderasi_kualitas.laporan_saya.index')
            ->assertSee('Laporan Saya');
    }

    public function test_pengguna_hanya_melihat_laporan_milik_sendiri(): void
    {
        $this->buatLaporan(
            $this->penerima,
            'Deskripsi laporan milik sendiri.'
        );

        $laporanLain = $this->buatLaporan(
            $this->penggunaLain,
            'Deskripsi laporan rahasia pengguna lain.'
        );

        $this->buatBalasan(
            $laporanLain,
            'Balasan rahasia pengguna lain.',
            10
        );

        $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertSee('Deskripsi laporan milik sendiri.')
            ->assertDontSee('Deskripsi laporan rahasia pengguna lain.')
            ->assertDontSee('Balasan rahasia pengguna lain.');
    }

    public function test_status_laporan_ditampilkan_dengan_benar(): void
    {
        $statusLaporan = [
            LaporanMasalah::STATUS_BARU,
            LaporanMasalah::STATUS_DITINJAU,
            LaporanMasalah::STATUS_DITINDAKLANJUTI,
            LaporanMasalah::STATUS_DITOLAK,
        ];

        foreach ($statusLaporan as $status) {
            $this->buatLaporan(
                $this->penerima,
                'Pengujian status ' . $status,
                $status
            );
        }

        $response = $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk();

        $laporan = $response->viewData('laporan');

        $this->assertEqualsCanonicalizing(
            $statusLaporan,
            $laporan->pluck('status_laporan')->all()
        );
    }

    public function test_balasan_terbaru_ditampilkan_untuk_setiap_laporan(): void
    {
        $laporanPertama = $this->buatLaporan(
            $this->penerima,
            'Laporan pertama.'
        );

        $laporanKedua = $this->buatLaporan(
            $this->penerima,
            'Laporan kedua.'
        );

        $this->buatBalasan(
            $laporanPertama,
            'Balasan lama laporan pertama.',
            60
        );

        $this->buatBalasan(
            $laporanPertama,
            'Balasan terbaru laporan pertama.',
            30
        );

        $this->buatBalasan($laporanPertama, null, 10);
        $this->buatBalasan($laporanPertama, '', 5);

        $this->buatBalasan(
            $laporanKedua,
            'Balasan lama laporan kedua.',
            50
        );

        $this->buatBalasan(
            $laporanKedua,
            'Balasan terbaru laporan kedua.',
            20
        );

        $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertSee('Balasan terbaru laporan pertama.')
            ->assertSee('Balasan terbaru laporan kedua.')
            ->assertDontSee('Balasan lama laporan pertama.')
            ->assertDontSee('Balasan lama laporan kedua.');
    }

    public function test_laporan_tanpa_balasan_menampilkan_keterangan(): void
    {
        $this->buatLaporan(
            $this->penerima,
            'Laporan belum diperiksa.'
        );

        $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertSee('Laporan belum diperiksa.')
            ->assertSee('Belum ada balasan dari Admin.');
    }

    public function test_kondisi_kosong_ditampilkan_jika_belum_ada_laporan(): void
    {
        $this->buatLaporan(
            $this->penggunaLain,
            'Laporan milik pengguna lain.'
        );

        $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertSee('Belum ada laporan')
            ->assertDontSee('Laporan milik pengguna lain.');
    }

    public function test_laporan_saya_memiliki_pagination(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            $laporan = $this->buatLaporan(
                $this->penerima,
                sprintf('Laporan pagination %02d.', $i)
            );

            $laporan->update([
                'waktu_laporan' => now()->subMinutes(17 - $i),
            ]);
        }

        $this->buatLaporan(
            $this->penggunaLain,
            'Laporan pagination pengguna lain.'
        );

        $halamanPertama = $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index'))
            ->assertOk()
            ->assertSee('Laporan pagination 16.')
            ->assertDontSee('Laporan pagination 01.')
            ->assertDontSee('Laporan pagination pengguna lain.');

        $this->assertCount(
            15,
            $halamanPertama->viewData('laporan')->items()
        );

        $this->assertEquals(
            16,
            $halamanPertama->viewData('laporan')->total()
        );

        $halamanKedua = $this->actingAs($this->penerima)
            ->get(route('laporan-saya.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Laporan pagination 01.')
            ->assertDontSee('Laporan pagination 16.');

        $this->assertCount(
            1,
            $halamanKedua->viewData('laporan')->items()
        );
    }
}