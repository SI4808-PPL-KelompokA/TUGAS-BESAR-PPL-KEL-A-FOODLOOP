<?php

namespace Tests\Feature;

use App\Models\JadwalPickup;
use App\Models\JadwalSurplus;
use App\Models\KategoriMakanan;
use App\Models\LaporanMasalah;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\Permintaan;
use App\Models\TitikPengambilan;
use App\Models\TugasPengantaran;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard memakai data asli semua modul, dan menu sidebar tidak ada yang mati. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Mitra $mitra;

    private TitikPengambilan $titik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranSeeder::class);

        $this->mitra = Mitra::create([
            'id_pengguna' => $this->buatPengguna(Peran::MITRA)->id_pengguna,
            'nama_mitra' => 'Warung Uji',
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
        ]);
        $this->titik = TitikPengambilan::create([
            'id_mitra' => $this->mitra->id_mitra,
            'nama_titik' => 'Gerbang Uji',
            'alamat' => 'Bandung',
            'latitude' => -6.9147,
            'longitude' => 107.6098,
        ]);
    }

    private function buatPengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'id_peran' => Peran::where('nama_peran', $peran)->value('id_peran'),
            'nama' => 'Uji '.$peran,
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => Pengguna::STATUS_AKTIF,
        ]);
    }

    private function buatListing(array $data = []): Listing
    {
        return Listing::create([
            'id_mitra' => $this->mitra->id_mitra,
            'id_titik' => $this->titik->id_titik,
            'id_kategori_makanan' => KategoriMakanan::firstOrCreate(['nama_kategori' => 'Makanan berat'])->getKey(),
            'nama_makanan' => 'Nasi Uji',
            'tipe_listing' => Listing::TIPE_GRATIS,
            'jumlah_porsi' => 20,
            'batas_kedaluwarsa' => now()->addDay(),
            'foto' => 'listing/uji.jpg',
            'status_listing' => Listing::STATUS_AKTIF,
            ...$data,
        ]);
    }

    private function buatPermintaan(Pengguna $penerima, string $status, int $porsi, ?Listing $listing = null): Permintaan
    {
        return Permintaan::create([
            'id_listing' => ($listing ?? $this->buatListing())->id_listing,
            'id_penerima' => $penerima->id_pengguna,
            'jumlah_porsi' => $porsi,
            'status_permintaan' => $status,
        ]);
    }

    private function buatJadwal(Permintaan $permintaan, string $status): JadwalPickup
    {
        return JadwalPickup::create([
            'id_donatur' => $this->mitra->id_pengguna,
            'id_penerima' => $permintaan->id_penerima,
            'id_permintaan' => $permintaan->id_permintaan,
            'id_titik' => $this->titik->id_titik,
            'slot_waktu' => now()->setTime(17, 0),
            'status_jadwal' => $status,
        ]);
    }

    /** Angka statistik dashboard, berurutan sesuai label. */
    private function statistik(Pengguna $pengguna): array
    {
        $statistik = $this->actingAs($pengguna)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Segera hadir')
            ->viewData('statistik');

        return array_column($statistik, 1, 0);
    }

    public function test_dashboard_semua_peran_tidak_lagi_menulis_segera_hadir(): void
    {
        foreach ([Peran::ADMIN, Peran::MITRA, Peran::PENERIMA, Peran::RELAWAN] as $peran) {
            foreach ($this->statistik($this->buatPengguna($peran)) as $label => $angka) {
                $this->assertIsInt($angka, "{$peran}: {$label}");
            }
        }
    }

    public function test_dashboard_admin_menghitung_laporan_terbuka_dan_listing_aktif(): void
    {
        $listing = $this->buatListing();
        $this->buatListing(['batas_kedaluwarsa' => now()->subHour()]);
        $this->buatListing(['jumlah_porsi' => 0]);

        foreach (['Baru', 'Ditinjau', 'Ditindaklanjuti'] as $status) {
            LaporanMasalah::create([
                'id_pelapor' => $this->mitra->id_pengguna,
                'jenis_objek' => LaporanMasalah::OBJEK_LISTING,
                'id_objek' => $listing->id_listing,
                'kategori_masalah' => 'Kedaluwarsa',
                'status_laporan' => $status,
            ]);
        }

        $admin = $this->buatPengguna(Peran::ADMIN);
        $statistik = $this->statistik($admin);

        $this->assertSame(2, $statistik['Laporan terbuka']);
        $this->assertSame(1, $statistik['Listing aktif']);
        $this->get(route('dashboard'))->assertSee('Laporan Listing: Kedaluwarsa');
    }

    public function test_dashboard_mitra_hanya_menghitung_data_miliknya(): void
    {
        $penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->buatPermintaan($penerima, Permintaan::MENUNGGU, 3);
        $this->buatPermintaan($penerima, Permintaan::SELESAI, 4);
        $this->buatJadwal($this->buatPermintaan($penerima, Permintaan::DISETUJUI, 2), 'Disetujui');
        JadwalSurplus::create(['id_mitra' => $this->mitra->id_mitra, 'hari' => 'Jumat', 'jam' => '16:00', 'estimasi_porsi' => 10]);
        JadwalSurplus::create(['id_mitra' => $this->mitra->id_mitra, 'hari' => 'Senin', 'jam' => '16:00', 'estimasi_porsi' => 10]);

        $this->assertSame([
            'Listing aktif' => 3,
            'Permintaan baru' => 1,
            'Pickup hari ini' => 1,
            'Porsi terselamatkan' => 4,
        ], $this->statistik($this->mitra->pengguna));
        $this->get(route('dashboard'))
            ->assertSeeInOrder(['Senin, 16.00', 'Jumat, 16.00'])
            ->assertSee('3 porsi Nasi Uji');

        $this->assertSame([0, 0, 0, 0], array_values($this->statistik($this->buatPengguna(Peran::MITRA))));
    }

    public function test_dashboard_penerima_menampilkan_permintaan_dan_listing(): void
    {
        $penerima = $this->buatPengguna(Peran::PENERIMA);
        $listing = $this->buatListing(['nama_makanan' => 'Roti Uji']);
        $this->buatPermintaan($penerima, Permintaan::SELESAI, 5, $listing);
        $this->buatJadwal($this->buatPermintaan($penerima, Permintaan::DISETUJUI, 2, $listing), 'Disetujui');

        $this->assertSame([
            'Permintaan menunggu' => 0,
            'Pickup terjadwal' => 1,
            'Mitra diikuti' => 0,
            'Porsi diterima' => 5,
        ], $this->statistik($penerima));
        $this->get(route('dashboard'))
            ->assertSee('2 porsi dari Warung Uji')
            ->assertSee(route('permintaan.create', $listing), false);
    }

    public function test_dashboard_relawan_menampilkan_tugas(): void
    {
        $relawan = $this->buatPengguna(Peran::RELAWAN);
        $penerima = $this->buatPengguna(Peran::PENERIMA);

        foreach ([['Disetujui', null, 'Tersedia'], ['Selesai', $relawan->id_pengguna, 'Selesai'], ['Selesai', null, 'Tersedia']] as [$jadwal, $idRelawan, $tugas]) {
            TugasPengantaran::create([
                'id_jadwal_pickup' => $this->buatJadwal($this->buatPermintaan($penerima, Permintaan::SELESAI, 6), $jadwal)->id_jadwal_pickup,
                'id_relawan' => $idRelawan,
                'status_pengantaran' => $tugas,
            ]);
        }

        // Tugas yang jadwalnya sudah selesai tanpa relawan tidak dihitung tersedia.
        $this->assertSame([
            'Tugas tersedia' => 1,
            'Tugas berjalan' => 0,
            'Tugas selesai' => 1,
            'Porsi diantar' => 6,
        ], $this->statistik($relawan));
        $this->get(route('dashboard'))->assertSee('Gerbang Uji');
    }

    public function test_menu_ulasan_dan_laporan_saya_bisa_dibuka_dari_sidebar(): void
    {
        $tautan = fn (string $route) => 'href="'.route($route).'"';

        $this->actingAs($this->buatPengguna(Peran::PENERIMA))->get(route('dashboard'))
            ->assertSee($tautan('ulasan.index'), false)
            ->assertSee($tautan('laporan-saya.index'), false);
        $this->get(route('ulasan.index'))->assertOk();

        foreach ([Peran::MITRA, Peran::RELAWAN] as $peran) {
            $this->actingAs($this->buatPengguna($peran))->get(route('dashboard'))
                ->assertSee($tautan('laporan-saya.index'), false)
                ->assertDontSee($tautan('ulasan.index'), false);
        }
    }
}
