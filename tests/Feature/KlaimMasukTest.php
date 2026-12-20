<?php

namespace Tests\Feature;

use App\Models\KlaimPorsi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\PostinganSharing;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlaimMasukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function buatPengguna(string $nama = 'Pengguna Uji'): Pengguna
    {
        return Pengguna::create([
            'id_peran' => Peran::where('nama_peran', Peran::PENERIMA)->value('id_peran'),
            'nama' => $nama,
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => Pengguna::STATUS_AKTIF,
        ]);
    }

    private function buatPostingan(Pengguna $pemilik, array $ubah = []): PostinganSharing
    {
        return PostinganSharing::create(array_merge([
            'id_pengunggah' => $pemilik->id_pengguna,
            'nama_makanan' => 'Nasi Kotak',
            'foto_makanan' => 'postingan_sharing/nasi-kotak.jpg',
            'sisa_porsi' => 10,
            'lokasi_pengambilan' => 'Telkom University',
            'batas_waktu' => now()->addDay(),
            'status_postingan' => PostinganSharing::STATUS_AKTIF,
        ], $ubah));
    }

    private function buatKlaim(
        PostinganSharing $postingan,
        Pengguna $pengklaim,
        array $ubah = []
    ): KlaimPorsi {
        return KlaimPorsi::create(array_merge([
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'id_pengklaim' => $pengklaim->id_pengguna,
            'jumlah_porsi' => 2,
            'status_klaim' => KlaimPorsi::STATUS_MENUNGGU,
        ], $ubah));
    }

    public function test_tamu_diarahkan_ke_halaman_masuk_saat_membuka_aktivitas_forum(): void
    {
        $this->get(route('forum.aktivitas'))
            ->assertRedirect(route('login'));

        $this->get(route('forum.klaim.riwayat'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_hanya_melihat_postingan_miliknya_di_aktivitas_forum(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $penggunaLain = $this->buatPengguna('Pengguna Lain');

        $postinganMilikSaya = $this->buatPostingan($pemilik, [
            'nama_makanan' => 'Nasi Kuning Milik Saya',
        ]);
        $postinganOrangLain = $this->buatPostingan($penggunaLain, [
            'nama_makanan' => 'Roti Milik Orang Lain',
        ]);

        $this->actingAs($pemilik)
            ->get(route('forum.aktivitas'))
            ->assertOk()
            ->assertSee('Nasi Kuning Milik Saya')
            ->assertDontSee('Roti Milik Orang Lain');

        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postinganMilikSaya->id_postingan_sharing,
        ]);
        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postinganOrangLain->id_postingan_sharing,
        ]);
    }

    public function test_pemilik_dapat_melihat_klaim_yang_masuk(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik);
        $klaim = $this->buatKlaim($postingan, $pengklaim);

        $this->actingAs($pemilik)
            ->get(route('forum.klaim.masuk', $postingan))
            ->assertOk()
            ->assertSee('Pengklaim')
            ->assertSee((string) $klaim->jumlah_porsi);
    }

    public function test_pengguna_lain_tidak_dapat_melihat_klaim_masuk(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $penggunaLain = $this->buatPengguna('Pengguna Lain');
        $postingan = $this->buatPostingan($pemilik);

        $this->actingAs($penggunaLain)
            ->get(route('forum.klaim.masuk', $postingan))
            ->assertForbidden();
    }

    public function test_pengguna_lain_tidak_dapat_menyetujui_atau_menolak_klaim(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $penggunaLain = $this->buatPengguna('Pengguna Lain');
        $postingan = $this->buatPostingan($pemilik);
        $klaim = $this->buatKlaim($postingan, $pengklaim);

        $this->actingAs($penggunaLain)
            ->patch(route('forum.klaim.setujui', [$postingan, $klaim]))
            ->assertForbidden();

        $this->patch(route('forum.klaim.tolak', [$postingan, $klaim]))
            ->assertForbidden();

        $this->assertDatabaseHas('klaim_porsi', [
            'id_klaim_porsi' => $klaim->id_klaim_porsi,
            'status_klaim' => KlaimPorsi::STATUS_MENUNGGU,
        ]);
    }

    public function test_pemilik_dapat_menyetujui_klaim_dan_sisa_porsi_berkurang(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik, ['sisa_porsi' => 10]);
        $klaim = $this->buatKlaim($postingan, $pengklaim, ['jumlah_porsi' => 3]);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.setujui', [$postingan, $klaim]))
            ->assertRedirect(route('forum.klaim.masuk', $postingan))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('klaim_porsi', [
            'id_klaim_porsi' => $klaim->id_klaim_porsi,
            'status_klaim' => KlaimPorsi::STATUS_DISETUJUI,
        ]);
        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'sisa_porsi' => 7,
            'status_postingan' => PostinganSharing::STATUS_AKTIF,
        ]);
    }

    public function test_postingan_berubah_menjadi_habis_jika_sisa_porsi_nol(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik, ['sisa_porsi' => 2]);
        $klaim = $this->buatKlaim($postingan, $pengklaim, ['jumlah_porsi' => 2]);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.setujui', [$postingan, $klaim]))
            ->assertRedirect(route('forum.klaim.masuk', $postingan));

        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'sisa_porsi' => 0,
            'status_postingan' => PostinganSharing::STATUS_HABIS,
        ]);
    }

    public function test_pemilik_dapat_menolak_klaim(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik);
        $klaim = $this->buatKlaim($postingan, $pengklaim);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.tolak', [$postingan, $klaim]))
            ->assertRedirect(route('forum.klaim.masuk', $postingan))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('klaim_porsi', [
            'id_klaim_porsi' => $klaim->id_klaim_porsi,
            'status_klaim' => KlaimPorsi::STATUS_DITOLAK,
        ]);
        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'sisa_porsi' => 10,
        ]);
    }

    public function test_klaim_yang_sudah_diproses_tidak_dapat_disetujui_atau_ditolak_lagi(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik);
        $klaim = $this->buatKlaim($postingan, $pengklaim, [
            'status_klaim' => KlaimPorsi::STATUS_DISETUJUI,
        ]);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.setujui', [$postingan, $klaim]))
            ->assertSessionHas('galat', 'Klaim ini sudah tidak menunggu persetujuan.');

        $this->patch(route('forum.klaim.tolak', [$postingan, $klaim]))
            ->assertSessionHas('galat', 'Klaim ini sudah tidak menunggu persetujuan.');

        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'sisa_porsi' => 10,
        ]);
    }

    public function test_klaim_tidak_dapat_disetujui_jika_jumlahnya_melebihi_sisa_porsi(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postingan = $this->buatPostingan($pemilik, ['sisa_porsi' => 1]);
        $klaim = $this->buatKlaim($postingan, $pengklaim, ['jumlah_porsi' => 2]);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.setujui', [$postingan, $klaim]))
            ->assertSessionHas('galat', 'Sisa porsi tidak mencukupi untuk menyetujui klaim ini.');

        $this->assertDatabaseHas('klaim_porsi', [
            'id_klaim_porsi' => $klaim->id_klaim_porsi,
            'status_klaim' => KlaimPorsi::STATUS_MENUNGGU,
        ]);
        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postingan->id_postingan_sharing,
            'sisa_porsi' => 1,
        ]);
    }

    public function test_klaim_dari_postingan_lain_tidak_dapat_diproses(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaim = $this->buatPengguna('Pengklaim');
        $postinganPertama = $this->buatPostingan($pemilik);
        $postinganKedua = $this->buatPostingan($pemilik);
        $klaim = $this->buatKlaim($postinganPertama, $pengklaim);

        $this->actingAs($pemilik)
            ->patch(route('forum.klaim.setujui', [$postinganKedua, $klaim]))
            ->assertNotFound();
    }

    public function test_pengguna_hanya_melihat_riwayat_klaim_miliknya(): void
    {
        $pemilik = $this->buatPengguna('Pemilik Postingan');
        $penggunaSaya = $this->buatPengguna('Pengklaim Saya');
        $penggunaLain = $this->buatPengguna('Pengklaim Lain');
        $postinganSaya = $this->buatPostingan($pemilik, ['nama_makanan' => 'Makanan Klaim Saya']);
        $postinganLain = $this->buatPostingan($pemilik, ['nama_makanan' => 'Makanan Klaim Orang Lain']);
        $this->buatKlaim($postinganSaya, $penggunaSaya);
        $this->buatKlaim($postinganLain, $penggunaLain);

        $this->actingAs($penggunaSaya)
            ->get(route('forum.klaim.riwayat'))
            ->assertOk()
            ->assertSee('Makanan Klaim Saya')
            ->assertDontSee('Makanan Klaim Orang Lain');
    }

    public function test_forum_hanya_menampilkan_postingan_aktif_yang_belum_melewati_batas_waktu(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $this->buatPostingan($pemilik, ['nama_makanan' => 'Postingan Aktif']);
        $this->buatPostingan($pemilik, [
            'nama_makanan' => 'Postingan Ditutup',
            'status_postingan' => PostinganSharing::STATUS_DITUTUP,
        ]);
        $this->buatPostingan($pemilik, [
            'nama_makanan' => 'Postingan Kedaluwarsa',
            'batas_waktu' => now()->subMinute(),
        ]);

        $this->actingAs($pemilik)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Postingan Aktif')
            ->assertDontSee('Postingan Ditutup')
            ->assertDontSee('Postingan Kedaluwarsa');
    }

    public function test_postingan_nonaktif_hanya_dapat_diakses_pemilik_atau_pengklaim_yang_disetujui(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $pengklaimDisetujui = $this->buatPengguna('Pengklaim Disetujui');
        $penggunaLain = $this->buatPengguna('Pengguna Lain');
        $postingan = $this->buatPostingan($pemilik, [
            'status_postingan' => PostinganSharing::STATUS_HABIS,
        ]);
        $this->buatKlaim($postingan, $pengklaimDisetujui, [
            'status_klaim' => KlaimPorsi::STATUS_DISETUJUI,
        ]);

        $this->actingAs($pemilik)
            ->get(route('forum.show', $postingan))
            ->assertOk();

        $this->actingAs($pengklaimDisetujui)
            ->get(route('forum.show', $postingan))
            ->assertOk();

        $this->actingAs($penggunaLain)
            ->get(route('forum.show', $postingan))
            ->assertForbidden();
    }

    public function test_command_mengubah_postingan_yang_melewati_batas_waktu_menjadi_kedaluwarsa(): void
    {
        $pemilik = $this->buatPengguna('Pemilik');
        $postinganLewatWaktu = $this->buatPostingan($pemilik, [
            'batas_waktu' => now()->subMinute(),
        ]);
        $postinganBelumLewatWaktu = $this->buatPostingan($pemilik, [
            'batas_waktu' => now()->addDay(),
        ]);

        $this->artisan('forum:periksa-status')
            ->expectsOutput('Berhasil memperbarui 1 postingan menjadi Kedaluwarsa.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postinganLewatWaktu->id_postingan_sharing,
            'status_postingan' => PostinganSharing::STATUS_KEDALUWARSA,
        ]);
        $this->assertDatabaseHas('postingan_sharing', [
            'id_postingan_sharing' => $postinganBelumLewatWaktu->id_postingan_sharing,
            'status_postingan' => PostinganSharing::STATUS_AKTIF,
        ]);
    }
}
