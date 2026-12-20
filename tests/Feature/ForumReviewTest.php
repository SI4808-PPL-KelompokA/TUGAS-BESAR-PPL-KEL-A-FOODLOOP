<?php

namespace Tests\Feature;

use App\Models\KlaimPorsi;
use App\Models\LaporanMasalah;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\PostinganSharing;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ForumReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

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

    public function test_buat_ubah_hapus(): void
    {
        $disk = Storage::disk('public');
        $u = $this->buatPengguna();
        $data = [
            'nama_makanan' => 'Roti Uji',
            'lokasi_pengambilan' => 'Gedung A',
            'jumlah_porsi' => 5,
            'batas_waktu' => now()->addDay()->format('Y-m-d\TH:i'),
        ];
        $this->actingAs($u)->get(route('forum.create'))->assertOk();
        $this->post(route('forum.store'), $data)->assertSessionHasErrors('foto_makanan');
        $this->post(route('forum.store'), $data + ['foto_makanan' => UploadedFile::fake()->create('roti.jpg', 90, 'image/jpeg')])->assertSessionHasNoErrors()
            ->assertRedirect(route('forum.index'));
        $p = PostinganSharing::sole();
        $disk->assertExists($p->foto_makanan);
        $this->assertEquals(5, $p->sisa_porsi);
        $this->get(route('forum.index'))->assertSee('Roti Uji');
        $this->get(route('forum.edit', $p))->assertSee('name="stok_awal" value="5"', false);
        $data['stok_awal'] = 5;
        $data['nama_makanan'] = 'Roti Baru';
        $this->put(route('forum.update', $p), $data)->assertSessionHasNoErrors();
        $this->get(route('forum.show', $p))->assertSee('Roti Baru');
        $this->delete(route('forum.destroy', $p))->assertRedirect(route('forum.index'));
        $this->assertModelMissing($p);
        $disk->assertMissing($p->foto_makanan);
    }

    public function test_ajukan_komentar_batalkan(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $this->actingAs($this->buatPengguna())->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 2])->assertSessionHas('sukses');
        $k = KlaimPorsi::sole();
        $this->assertSame(KlaimPorsi::STATUS_MENUNGGU, $k->status_klaim);
        $this->post(route('forum.komentar.store', $p), ['isi_komentar' => 'Jam berapa?'])->assertSessionHas('sukses');
        $this->assertDatabaseHas('komentar', ['isi_komentar' => 'Jam berapa?']);
        $this->delete(route('forum.klaim.destroy', [$p, $k]));
        $this->assertSame(KlaimPorsi::STATUS_DIBATALKAN, $k->fresh()->status_klaim);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }

    public function test_tolak_persetujuan_lewat_waktu_sebelum_scheduler(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $k = $this->buatKlaim($p, $this->buatPengguna());
        $this->travel(2)->days();
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $k]));
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
        $this->assertNotSame(KlaimPorsi::STATUS_DISETUJUI, $k->fresh()->status_klaim);
    }

    public function test_edit_lama_tidak_mengembalikan_stok(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $data = [
            'stok_awal' => 10,
            'nama_makanan' => 'Nama baru',
            'lokasi_pengambilan' => 'Gedung A',
            'jumlah_porsi' => $p->sisa_porsi,
            'batas_waktu' => $p->batas_waktu->format('Y-m-d\TH:i'),
        ];
        $k = $this->buatKlaim($p, $this->buatPengguna());
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $k]))->assertSessionHas('sukses');
        $this->assertEquals(8, $p->fresh()->sisa_porsi);
        $this->put(route('forum.update', $p), $data)->assertSessionHasErrors('jumlah_porsi');
        $this->assertEquals(8, $p->fresh()->sisa_porsi);
    }

    public function test_laporan_memerlukan_bukti(): void
    {
        $disk = Storage::disk('public');
        $p = $this->buatPostingan($this->buatPengguna());
        $data = [
            'jenis_objek' => LaporanMasalah::OBJEK_POSTINGAN_SHARING,
            'id_objek' => $p->getKey(),
            'kategori_masalah' => 'Spam',
        ];
        $this->actingAs($this->buatPengguna())->post(route('laporan-masalah.store'), $data)->assertSessionHasErrors('bukti_foto');
        $data['bukti_foto'] = UploadedFile::fake()->create('foto.png', 60, 'image/png');
        $this->post(route('laporan-masalah.store'), $data)->assertSessionHasNoErrors();
        $disk->assertExists(LaporanMasalah::sole()->bukti_foto);
        $this->get(route('forum.show', $p))->assertOk()->assertSee('Status Laporan Saya')->assertSee('Baru');
        $this->actingAs($this->buatPengguna())->get(route('forum.show', $p))->assertDontSee('Status Laporan Saya');
    }

    public function test_tutup_dengan_klaim_disetujui(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $k = $this->buatKlaim($p, $this->buatPengguna());
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $k]));
        $this->delete(route('forum.destroy', $p))->assertSessionHas('galat');
        $this->patch(route('forum.tutup', $p))->assertSessionHas('sukses');
        $this->assertSame(PostinganSharing::STATUS_DITUTUP, $p->fresh()->status_postingan);
        $this->get(route('forum.index'))->assertDontSee($p->nama_makanan);
    }

    public function test_klaim_ditolak_tidak_bisa_komentar(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $u = $this->buatPengguna();
        $this->buatKlaim($p, $u, ['status_klaim' => KlaimPorsi::STATUS_DITOLAK]);
        $this->actingAs($u)->get(route('forum.show', $p))->assertOk()
            ->assertDontSee('name="isi_komentar"', false);
        $this->post(route('forum.komentar.store', $p), ['isi_komentar' => 'Tes'])->assertForbidden();
    }

    private function dataForm(array $ubah = []): array
    {
        return $ubah + [
            'nama_makanan' => 'Roti Gandum',
            'jumlah_porsi' => 10,
            'lokasi_pengambilan' => 'Lobi Gedung A',
            'batas_waktu' => now()->addDay()->format('Y-m-d\TH:i'),
        ];
    }

    private function foto(int $ukuran = 100): UploadedFile
    {
        return UploadedFile::fake()->create('roti.png', $ukuran, 'image/png');
    }

    public function test_pbi13_tamu_diarahkan_ke_login_tanpa_menyimpan_postingan(): void
    {
        $this->get(route('forum.index'))->assertRedirect(route('login'));
        $this->get(route('forum.create'))->assertRedirect(route('login'));
        $this->post(route('forum.store'), $this->dataForm(['foto_makanan' => $this->foto()]))
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('postingan_sharing', 0);
    }

    public function test_pbi13_form_kosong_menjelaskan_semua_kolom_wajib(): void
    {
        $this->actingAs($this->buatPengguna())->from(route('forum.create'))
            ->post(route('forum.store'), [])
            ->assertRedirect(route('forum.create'))
            ->assertSessionHasErrors(['nama_makanan', 'lokasi_pengambilan', 'jumlah_porsi', 'batas_waktu', 'foto_makanan']);
        $this->get(route('forum.create'))->assertOk()->assertSee('Kolom ini wajib diisi.');
        $this->assertDatabaseCount('postingan_sharing', 0);
    }

    public static function formTidakValid(): array
    {
        return [
            'nama hanya spasi' => ['nama_makanan', '   '],
            'nama 151 karakter' => ['nama_makanan', str_repeat('a', 151)],
            'lokasi 256 karakter' => ['lokasi_pengambilan', str_repeat('b', 256)],
            'nol porsi' => ['jumlah_porsi', 0],
            'porsi pecahan' => ['jumlah_porsi', '1.5'],
            'format tanggal salah' => ['batas_waktu', 'bukan-tanggal'],
            'waktu sudah lewat' => ['batas_waktu', '2000-01-01T00:00'],
        ];
    }

    #[DataProvider('formTidakValid')]
    public function test_pbi13_form_gagal_mempertahankan_input_lain(string $kolom, mixed $nilai): void
    {
        $data = $this->dataForm([$kolom => $nilai, 'foto_makanan' => $this->foto()]);
        $tetap = $kolom === 'nama_makanan' ? 'lokasi_pengambilan' : 'nama_makanan';
        $this->actingAs($this->buatPengguna())->from(route('forum.create'))
            ->post(route('forum.store'), $data)->assertRedirect(route('forum.create'))
            ->assertSessionHasErrors($kolom)->assertSessionHasInput($tetap, $data[$tetap]);
        $this->get(route('forum.create'))->assertSee($data[$tetap])->assertSee('is-invalid');
        $this->assertDatabaseCount('postingan_sharing', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pbi13_batas_valid_diterima_dan_identitas_dari_sesi(): void
    {
        $pemilik = $this->buatPengguna();
        $lain = $this->buatPengguna();
        $this->actingAs($pemilik)->post(route('forum.store'), $this->dataForm([
            'nama_makanan' => str_repeat('R', 150),
            'lokasi_pengambilan' => str_repeat('A', 255),
            'foto_makanan' => $this->foto(5120),
            'jumlah_porsi' => 1,
            'id_pengunggah' => $lain->getKey(),
            'status_postingan' => 'Ditutup',
        ]))->assertSessionHasNoErrors()
            ->assertRedirect(route('forum.index'))->assertSessionHas('sukses');
        $p = PostinganSharing::sole();
        $this->assertEquals($pemilik->getKey(), $p->id_pengunggah);
        $this->assertSame('Aktif', $p->status_postingan);
        $this->assertEquals(1, $p->sisa_porsi);
        Storage::disk('public')->assertExists($p->foto_makanan);
        $this->get(route('forum.index'))->assertSee('Postingan berhasil diterbitkan.');
        $this->get(route('forum.index'))->assertDontSee('Postingan berhasil diterbitkan.');
    }

    public function test_pbi13_urut_terbaru_dan_terlama_saat_waktu_sama(): void
    {
        $this->freezeTime();
        $u = $this->buatPengguna();
        $this->buatPostingan($u, ['nama_makanan' => 'Roti Pertama']);
        $this->buatPostingan($u, ['nama_makanan' => 'Sup Kedua']);
        $this->actingAs($u)->get(route('forum.index'))->assertSeeInOrder(['Sup Kedua', 'Roti Pertama']);
        $this->get(route('forum.index', ['urut' => 'terlama']))->assertSeeInOrder(['Roti Pertama', 'Sup Kedua']);
    }

    public function test_pbi13_hanya_pemilik_boleh_mengelola_postingan(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $this->actingAs($this->buatPengguna())->get(route('forum.show', $p))
            ->assertOk()
            ->assertDontSee('Ubah Postingan')->assertDontSee('Hapus Postingan');
        $this->get(route('forum.edit', $p))->assertForbidden();
        $this->put(route('forum.update', $p), $this->dataForm(['stok_awal' => 10]))->assertForbidden();
        $this->patch(route('forum.tutup', $p))->assertForbidden();
        $this->delete(route('forum.destroy', $p))->assertForbidden();
        $this->assertSame('Nasi Kotak', $p->fresh()->nama_makanan);
        $this->assertSame('Aktif', $p->fresh()->status_postingan);
    }

    public function test_pbi13_penggantian_foto_hanya_menghapus_foto_lama_jika_input_valid(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $disk = Storage::disk('public');
        $disk->put($p->foto_makanan, 'lama');
        $this->actingAs($u)->put(route('forum.update', $p), $this->dataForm([
            'stok_awal' => 10, 'foto_makanan' => $this->foto(5121),
        ]))->assertSessionHasErrors('foto_makanan');
        $disk->assertExists($p->foto_makanan);
        $this->assertSame('Nasi Kotak', $p->fresh()->nama_makanan);
        $this->put(route('forum.update', $p), $this->dataForm([
            'stok_awal' => 10, 'foto_makanan' => $this->foto(),
        ]))->assertRedirect(route('forum.show', $p))->assertSessionHas('sukses');
        $disk->assertMissing($p->foto_makanan);
        $disk->assertExists($p->fresh()->foto_makanan);
    }

    public function test_pbi13_hapus_membersihkan_relasi_tanpa_mengganggu_postingan_lain(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $lain = $this->buatPostingan($u, ['foto_makanan' => 'postingan_sharing/lain.png']);
        $k = $this->buatKlaim($p, $this->buatPengguna());
        $kLain = $this->buatKlaim($lain, $this->buatPengguna());
        $this->actingAs($u)->post(route('forum.komentar.store', $p), ['isi_komentar' => 'Ambil di lobi']);
        $komentar = $p->komentar()->sole();
        $this->delete(route('forum.destroy', $p))->assertRedirect(route('forum.index'));
        $this->assertModelMissing($komentar);
        $this->assertModelMissing($k);
        $this->assertModelExists($lain);
        $this->assertModelExists($kLain);
        $this->get(route('forum.show', $p))->assertNotFound();
    }

    public static function jumlahKlaimTidakValid(): array
    {
        return [[''], [0], [-1], ['1.5'], ['dua']];
    }

    #[DataProvider('jumlahKlaimTidakValid')]
    public function test_pbi14_jumlah_klaim_tidak_valid_ditolak(mixed $jumlah): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $this->actingAs($this->buatPengguna())->from(route('forum.show', $p))
            ->post(route('forum.klaim.store', $p), ['jumlah_porsi' => $jumlah])
            ->assertRedirect(route('forum.show', $p))->assertSessionHasErrors('jumlah_porsi');
        $this->assertDatabaseCount('klaim_porsi', 0);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }

    public function test_pbi14_pemilik_tidak_bisa_klaim_sendiri(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $this->actingAs($u)->get(route('forum.show', $p))->assertDontSee('Ajukan Klaim');
        $this->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 1])
            ->assertSessionHas('galat', 'Anda tidak dapat mengklaim postingan sendiri.');
        $this->assertDatabaseCount('klaim_porsi', 0);
    }

    public function test_pbi14_stok_kurang_menampilkan_alasan_dan_bisa_dicoba_lagi(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $url = route('forum.show', $p);
        $this->actingAs($this->buatPengguna())->from($url)
            ->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 11])
            ->assertRedirect($url)->assertSessionHas('galat');
        $this->get($url)->assertSee('Jumlah klaim melebihi sisa porsi yang tersedia.')->assertSee('Ajukan Klaim');
        $this->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 10])->assertSessionHas('sukses');
        $this->assertSame(10, KlaimPorsi::sole()->jumlah_porsi);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }

    public static function statusNonaktif(): array
    {
        return [['Habis'], ['Ditutup'], ['Kedaluwarsa'], ['Ditangguhkan']];
    }

    #[DataProvider('statusNonaktif')]
    public function test_pbi14_postingan_nonaktif_tidak_bisa_diklaim(string $status): void
    {
        $p = $this->buatPostingan($this->buatPengguna(), ['status_postingan' => $status]);
        $this->actingAs($this->buatPengguna())->get(route('forum.show', $p))->assertForbidden();
        $this->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 1])->assertSessionHas('galat');
        $this->assertDatabaseCount('klaim_porsi', 0);
    }

    public function test_pbi14_tepat_batas_waktu_form_hilang_dan_server_menolak_klaim(): void
    {
        $this->freezeSecond();
        $p = $this->buatPostingan($this->buatPengguna(), ['batas_waktu' => now()]);
        $this->actingAs($this->buatPengguna())->get(route('forum.show', $p))
            ->assertOk()
            ->assertDontSee('Ajukan Klaim')->assertSee('Postingan ini tidak dapat diklaim');
        $this->post(route('forum.klaim.store', $p), ['jumlah_porsi' => 1])
            ->assertSessionHas('galat', 'Batas waktu pengambilan makanan sudah berakhir.');
        $this->assertDatabaseCount('klaim_porsi', 0);
    }

    public function test_pbi14_pembatalan_harus_sesuai_akun_dan_postingan(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $lain = $this->buatPostingan($u);
        $pengklaim = $this->buatPengguna();
        $k = $this->buatKlaim($p, $pengklaim);
        $this->actingAs($u)->delete(route('forum.klaim.destroy', [$p, $k]))->assertForbidden();
        $this->actingAs($pengklaim)->delete(route('forum.klaim.destroy', [$lain, $k]))->assertNotFound();
        $this->assertSame(KlaimPorsi::STATUS_MENUNGGU, $k->fresh()->status_klaim);
    }

    public function test_pbi14_pengguna_tanpa_klaim_dan_setelah_batal_tidak_bisa_komentar(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $u = $this->buatPengguna();
        $url = route('forum.komentar.store', $p);
        $this->actingAs($u)->post($url, ['isi_komentar' => 'Tes'])->assertForbidden();
        $k = $this->buatKlaim($p, $u);
        $this->delete(route('forum.klaim.destroy', [$p, $k]))->assertSessionHas('sukses');
        $this->get(route('forum.show', $p))->assertSee('Dibatalkan')->assertDontSee('name="isi_komentar"', false);
        $this->post($url, ['isi_komentar' => 'Tes'])->assertForbidden();
        $this->assertDatabaseCount('komentar', 0);
    }

    public function test_pbi14_validasi_dan_batas_komentar(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $url = route('forum.komentar.store', $p);
        $this->actingAs($u)->post($url, ['isi_komentar' => '   '])->assertSessionHasErrors('isi_komentar');
        $this->post($url, ['isi_komentar' => str_repeat('a', 1001)])->assertSessionHasErrors('isi_komentar');
        $this->post($url, ['isi_komentar' => str_repeat('b', 1000)])->assertSessionHas('sukses');
        $this->assertSame(str_repeat('b', 1000), $p->komentar()->sole()->isi_komentar);
    }

    public function test_pbi14_komentar_berupa_teks_dan_hanya_penulis_dapat_menghapus(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $lain = $this->buatPostingan($u);
        $penulis = $this->buatPengguna();
        $this->buatKlaim($p, $penulis);
        $isi = '<b>Ambil di lobi</b>';
        $this->actingAs($penulis)->post(route('forum.komentar.store', $p), ['isi_komentar' => $isi]);
        $komentar = $p->komentar()->sole();
        $this->get(route('forum.show', $p))->assertSee($isi)->assertDontSee($isi, false);
        $this->delete(route('forum.komentar.destroy', [$lain, $komentar]))->assertNotFound();
        $url = route('forum.komentar.destroy', [$p, $komentar]);
        $this->actingAs($u)->delete($url)->assertForbidden();
        $this->assertModelExists($komentar);
        $this->actingAs($penulis)->delete($url)->assertRedirect(route('forum.show', $p));
        $this->assertModelMissing($komentar);
    }

    public function test_pbi14_laporan_tidak_valid_tidak_meninggalkan_berkas(): void
    {
        $p = $this->buatPostingan($this->buatPengguna());
        $this->actingAs($this->buatPengguna());
        $data = [
            'jenis_objek' => LaporanMasalah::OBJEK_POSTINGAN_SHARING,
            'id_objek' => $p->getKey(),
            'kategori_masalah' => 'Spam',
        ];
        foreach ([
            ['kategori_masalah', 'Lainnya'],
            ['id_objek', $p->getKey() + 100],
            ['bukti_foto', $this->foto(5121)],
            ['bukti_foto', UploadedFile::fake()->create('teks.txt', 10, 'text/plain')],
        ] as [$kolom, $nilai]) {
            $this->post(route('laporan-masalah.store'), [$kolom => $nilai] + $data + ['bukti_foto' => $this->foto()])
                ->assertSessionHasErrors($kolom);
        }
        $this->assertDatabaseCount('laporan_masalah', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pbi15_dua_klaim_berurutan_tidak_membuat_stok_negatif(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u, ['sisa_porsi' => 3]);
        $pertama = $this->buatKlaim($p, $this->buatPengguna());
        $kedua = $this->buatKlaim($p, $this->buatPengguna());
        $url = route('forum.klaim.masuk', $p);
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $pertama]))->assertSessionHas('sukses');
        $this->from($url)->patch(route('forum.klaim.setujui', [$p, $kedua]))
            ->assertRedirect($url)->assertSessionHas('galat');
        $this->get($url)->assertSee('Sisa porsi tidak mencukupi');
        $this->assertEquals(1, $p->fresh()->sisa_porsi);
        $this->assertSame(KlaimPorsi::STATUS_DISETUJUI, $pertama->fresh()->status_klaim);
        $this->assertSame(KlaimPorsi::STATUS_MENUNGGU, $kedua->fresh()->status_klaim);
    }

    public function test_pbi15_pembatalan_sebelum_keputusan_tidak_mengurangi_stok(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $pengklaim = $this->buatPengguna();
        $k = $this->buatKlaim($p, $pengklaim);
        $this->actingAs($pengklaim)->delete(route('forum.klaim.destroy', [$p, $k]))->assertSessionHas('sukses');
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $k]))->assertSessionHas('galat');
        $this->get(route('forum.klaim.masuk', $p))->assertSee('Dibatalkan')
            ->assertDontSee(route('forum.klaim.setujui', [$p, $k]))->assertDontSee(route('forum.klaim.tolak', [$p, $k]));
        $this->assertSame(KlaimPorsi::STATUS_DIBATALKAN, $k->fresh()->status_klaim);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }

    public function test_pbi15_stok_habis_hanya_pengklaim_disetujui_bisa_lanjut_koordinasi(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u, ['sisa_porsi' => 2]);
        $diterima = $this->buatPengguna();
        $menunggu = $this->buatPengguna();
        $k = $this->buatKlaim($p, $diterima);
        $this->buatKlaim($p, $menunggu);
        $this->actingAs($u)->patch(route('forum.klaim.setujui', [$p, $k]))->assertSessionHas('sukses');
        $detail = route('forum.show', $p);
        $this->actingAs($diterima)->get(route('forum.klaim.riwayat'))
            ->assertSee('Disetujui')->assertSee('Habis')->assertSee($detail);
        $this->get($detail)->assertOk()
            ->assertDontSee('Ajukan Klaim')->assertSee('name="isi_komentar"', false);
        $this->post(route('forum.komentar.store', $p), ['isi_komentar' => 'Sudah sampai'])->assertSessionHas('sukses');
        $this->delete(route('forum.klaim.destroy', [$p, $k]))->assertSessionHas('galat');
        $this->assertSame(KlaimPorsi::STATUS_DISETUJUI, $k->fresh()->status_klaim);
        $this->assertEquals(0, $p->fresh()->sisa_porsi);
        $this->actingAs($menunggu)->get(route('forum.klaim.riwayat'))->assertSee('Menunggu Persetujuan')->assertDontSee($detail);
        $this->get($detail)->assertForbidden();
        $this->post(route('forum.komentar.store', $p), ['isi_komentar' => 'Tes'])->assertForbidden();
        $this->assertDatabaseCount('komentar', 1);
    }

    public function test_pbi15_postingan_ditutup_saat_klaim_menunggu(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $k = $this->buatKlaim($p, $this->buatPengguna());
        $this->actingAs($u)->patch(route('forum.tutup', $p))->assertSessionHas('sukses');
        $this->patch(route('forum.klaim.setujui', [$p, $k]))->assertSessionHas('galat');
        $this->get(route('forum.aktivitas'))->assertSee('Ditutup')->assertSee('Nasi Kotak');
        $this->get(route('forum.edit', $p))->assertForbidden();
        $this->assertSame(KlaimPorsi::STATUS_MENUNGGU, $k->fresh()->status_klaim);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }

    public function test_pbi15_scheduler_tepat_batas_waktu_tidak_menimpa_status_lain(): void
    {
        $this->freezeSecond();
        $u = $this->buatPengguna();
        $tepat = $this->buatPostingan($u, ['batas_waktu' => now()]);
        $aktif = $this->buatPostingan($u, ['batas_waktu' => now()->addSecond()]);
        $ditutup = $this->buatPostingan($u, ['batas_waktu' => now()->subHour(), 'status_postingan' => 'Ditutup']);
        $this->artisan('forum:periksa-status')->assertSuccessful();
        $this->artisan('forum:periksa-status')->assertSuccessful();
        $this->assertSame('Kedaluwarsa', $tepat->fresh()->status_postingan);
        $this->assertSame('Aktif', $aktif->fresh()->status_postingan);
        $this->assertSame('Ditutup', $ditutup->fresh()->status_postingan);
    }

    public function test_pbi13_format_foto_salah_tidak_membuat_postingan(): void
    {
        $data = $this->dataForm(['foto_makanan' => UploadedFile::fake()->create('foto.txt', 10, 'text/plain')]);
        $this->actingAs($this->buatPengguna())->from(route('forum.create'))->post(route('forum.store'), $data)
            ->assertSessionHasErrors(['foto_makanan' => 'Format foto harus JPG atau PNG.']);
        $this->assertDatabaseCount('postingan_sharing', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pbi14_status_laporan_diperbarui_hanya_di_postingan_yang_dilaporkan(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $lain = $this->buatPostingan($u);
        $pelapor = $this->buatPengguna();
        $this->actingAs($pelapor)->post(route('laporan-masalah.store'), [
            'jenis_objek' => LaporanMasalah::OBJEK_POSTINGAN_SHARING,
            'id_objek' => $p->getKey(),
            'kategori_masalah' => 'Tidak sesuai',
            'bukti_foto' => $this->foto(),
        ])->assertSessionHasNoErrors();
        $laporan = LaporanMasalah::sole();
        $this->assertEquals($pelapor->getKey(), $laporan->id_pelapor);
        $laporan->update(['status_laporan' => LaporanMasalah::STATUS_DITINJAU]);
        $this->get(route('forum.show', $p))->assertSee('Status Laporan Saya')->assertSee('Ditinjau');
        $this->get(route('forum.show', $lain))->assertDontSee('Status Laporan Saya')->assertDontSee('Ditinjau');
        $this->actingAs($u)->get(route('forum.show', $p))->assertDontSee('Ditinjau');
    }

    public function test_pbi15_penolakan_muncul_di_riwayat_tanpa_tombol_pembatalan(): void
    {
        $u = $this->buatPengguna();
        $p = $this->buatPostingan($u);
        $pengklaim = $this->buatPengguna();
        $k = $this->buatKlaim($p, $pengklaim);
        $this->actingAs($u)->patch(route('forum.klaim.tolak', [$p, $k]))->assertSessionHas('sukses');
        $this->actingAs($pengklaim)->get(route('forum.klaim.riwayat'))->assertSee('Ditolak');
        $this->get(route('forum.show', $p))->assertSee('Ditolak')->assertDontSee(route('forum.klaim.destroy', [$p, $k]));
        $this->delete(route('forum.klaim.destroy', [$p, $k]))->assertSessionHas('galat');
        $this->assertSame(KlaimPorsi::STATUS_DITOLAK, $k->fresh()->status_klaim);
        $this->assertEquals(10, $p->fresh()->sisa_porsi);
    }
}
