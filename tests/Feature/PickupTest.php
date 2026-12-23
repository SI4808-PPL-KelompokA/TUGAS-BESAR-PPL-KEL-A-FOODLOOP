<?php

namespace Tests\Feature;

use App\Models\JadwalPickup;
use App\Models\KategoriMakanan;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\Permintaan;
use App\Models\TitikPengambilan;
use App\Models\TugasPengantaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PBI-10, PBI-11, PBI-12: jadwal pickup, tugas relawan, dan konfirmasi kode. */
class PickupTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $donatur;
    private Pengguna $penerima;
    private Pengguna $relawan;
    private Permintaan $permintaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(14, 0));
        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->admin = $this->buatPengguna(Peran::ADMIN);
        $this->donatur = $this->buatPengguna(Peran::MITRA);
        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->relawan = $this->buatPengguna(Peran::RELAWAN);
        $this->permintaan = $this->buatPermintaanDisetujui();
    }

    private function buatPengguna(string $namaPeran): Pengguna
    {
        return Pengguna::create([
            'id_peran' => Peran::where('nama_peran', $namaPeran)->firstOrFail()->id_peran,
            'nama' => 'Pengguna Test',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => 'Aktif',
        ]);
    }

    /** Makanan kedaluwarsa besok pukul 14.00. */
    private function buatPermintaanDisetujui(): Permintaan
    {
        $mitra = Mitra::create([
            'id_pengguna' => $this->donatur->id_pengguna,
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

        $listing = Listing::create([
            'id_mitra' => $mitra->id_mitra,
            'id_titik' => $titik->id_titik,
            'id_kategori_makanan' => KategoriMakanan::create(['nama_kategori' => 'Makanan Test'])->id_kategori_makanan,
            'nama_makanan' => 'Nasi Kotak Test',
            'foto' => 'test.jpg',
            'jumlah_porsi' => 5,
            'tipe_listing' => 'Gratis',
            'harga' => null,
            'batas_kedaluwarsa' => now()->addDay(),
            'status_listing' => Listing::STATUS_AKTIF,
        ]);

        return Permintaan::create([
            'id_listing' => $listing->id_listing,
            'id_penerima' => $this->penerima->id_pengguna,
            'jumlah_porsi' => 3,
            'catatan' => null,
            'status_permintaan' => Permintaan::DISETUJUI,
        ]);
    }

    private function ajukan(string $tanggal, string $jam)
    {
        return $this->actingAs($this->penerima)->post(route('pickup.store'), [
            'tanggal' => $tanggal,
            'jam' => $jam,
            'id_permintaan' => $this->permintaan->id_permintaan,
        ]);
    }

    private function jadwalDiajukan(): JadwalPickup
    {
        $this->ajukan(now()->addDay()->toDateString(), '09:00')->assertSessionHas('sukses');

        return JadwalPickup::sole();
    }

    private function jadwalDisetujui(): JadwalPickup
    {
        $jadwal = $this->jadwalDiajukan();

        $this->actingAs($this->donatur)
            ->patch(route('pickup.setujui', $jadwal))
            ->assertSessionHas('sukses');

        return $jadwal->refresh();
    }

    private function assertNotifikasiPickup(Pengguna $pengguna, string $status): void
    {
        $this->assertTrue(
            Notifikasi::where('id_pengguna', $pengguna->id_pengguna)
                ->where('jenis_perubahan', 'Status Pickup')
                ->where('isi_notifikasi', 'like', "%menjadi {$status}.")
                ->exists(),
            "Notifikasi pickup {$status} tidak ditemukan."
        );
    }

    public function test_halaman_jadwal_hanya_untuk_penerima_dan_donatur(): void
    {
        $this->actingAs($this->penerima)->get(route('pickup.index'))->assertOk();
        $this->actingAs($this->donatur)->get(route('pickup.index'))->assertOk();
        $this->actingAs($this->relawan)->get(route('pickup.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pickup.index'))->assertForbidden();
    }

    public function test_slot_yang_sudah_lewat_ditolak(): void
    {
        $this->ajukan(now()->toDateString(), '13:00')->assertSessionHasErrors('jam');

        $this->assertDatabaseCount('jadwal_pickup', 0);
    }

    public function test_jam_di_luar_pilihan_ditolak(): void
    {
        $this->ajukan(now()->addDay()->toDateString(), '03:17')->assertSessionHasErrors('jam');

        $this->assertDatabaseCount('jadwal_pickup', 0);
    }

    public function test_slot_setelah_makanan_kedaluwarsa_ditolak(): void
    {
        $this->ajukan(now()->addDay()->toDateString(), '15:00')->assertSessionHas('galat');

        $this->assertDatabaseCount('jadwal_pickup', 0);
    }

    public function test_slot_hari_ini_yang_belum_lewat_diterima_dan_donatur_diberi_tahu(): void
    {
        $this->ajukan(now()->toDateString(), '15:00')->assertSessionHas('sukses');

        $this->assertDatabaseHas('jadwal_pickup', [
            'id_permintaan' => $this->permintaan->id_permintaan,
            'id_donatur' => $this->donatur->id_pengguna,
            'status_jadwal' => 'Menunggu',
        ]);
        $this->assertNotifikasiPickup($this->donatur, 'Menunggu');
    }

    public function test_donatur_dapat_membatalkan_jadwal_yang_sudah_disetujui(): void
    {
        $jadwal = $this->jadwalDisetujui();
        $tautan = route('pickup.batalkan', $jadwal);

        $this->actingAs($this->penerima)->get(route('pickup.index'))->assertDontSee($tautan);
        $this->actingAs($this->donatur)->get(route('pickup.index'))->assertSee($tautan);

        $this->actingAs($this->donatur)->patch($tautan)->assertSessionHas('sukses');

        $this->assertSame('Dibatalkan', $jadwal->refresh()->status_jadwal);
        $this->assertNotifikasiPickup($this->penerima, 'Dibatalkan');
    }

    public function test_kode_pickup_baru_tampil_setelah_relawan_mengambil_tugas(): void
    {
        $jadwal = $this->jadwalDisetujui();
        $tugas = TugasPengantaran::sole();
        $kode = $jadwal->konfirmasiSerahTerima->kode_pickup;

        $this->actingAs($this->relawan)
            ->get(route('pickup.pengantaran.index'))
            ->assertSee('Nasi Kotak Test')
            ->assertSee('3 porsi')
            ->assertDontSee($kode);

        $this->actingAs($this->relawan)
            ->patch(route('pickup.pengantaran.ambil', $tugas))
            ->assertSessionHas('sukses');

        $this->actingAs($this->relawan)
            ->get(route('pickup.pengantaran.index'))
            ->assertSee('Nasi Kotak Test')
            ->assertSee($kode);

        $relawanLain = $this->buatPengguna(Peran::RELAWAN);
        $this->actingAs($relawanLain)
            ->get(route('pickup.pengantaran.index'))
            ->assertDontSee($kode);
    }

    public function test_alur_dari_pengantaran_sampai_kode_dikonfirmasi(): void
    {
        $jadwal = $this->jadwalDisetujui();
        $tugas = TugasPengantaran::sole();

        $this->actingAs($this->relawan)->patch(route('pickup.pengantaran.ambil', $tugas));
        $this->assertSame('Dalam pengantaran', $jadwal->refresh()->status_jadwal);
        $this->assertNotifikasiPickup($this->penerima, 'Dalam pengantaran');

        $this->actingAs($this->relawan)->patch(route('pickup.pengantaran.selesai', $tugas));
        $this->assertSame('Diserahkan', $jadwal->refresh()->status_jadwal);
        $this->assertNotifikasiPickup($this->penerima, 'Diserahkan');

        $this->actingAs($this->donatur)
            ->post(route('pickup.konfirmasi.store'), ['kode_pickup' => 'SALAH'])
            ->assertSessionHas('galat');
        $this->assertSame('Diserahkan', $jadwal->refresh()->status_jadwal);

        $this->actingAs($this->donatur)
            ->post(route('pickup.konfirmasi.store'), ['kode_pickup' => $jadwal->konfirmasiSerahTerima->kode_pickup])
            ->assertSessionHas('sukses');
        $this->assertSame('Selesai', $jadwal->refresh()->status_jadwal);
        $this->assertSame(Permintaan::SELESAI, $this->permintaan->refresh()->status_permintaan);
    }
}
