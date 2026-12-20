<?php

namespace Tests\Feature;

use App\Models\JadwalPickup;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TitikPengambilan;
use App\Models\Ulasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RingkasanDonaturTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $penerima;
    private Pengguna $donatur;
    private Pengguna $donaturLain;
    private TitikPengambilan $titik;
    private TitikPengambilan $titikLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PeranSeeder::class);

        $this->penerima = $this->buatPengguna(Peran::PENERIMA);
        $this->donatur = $this->buatPengguna(Peran::MITRA);
        $this->donaturLain = $this->buatPengguna(Peran::MITRA);

        $this->titik = $this->buatTitik($this->donatur);
        $this->titikLain = $this->buatTitik($this->donaturLain);
    }

    private function buatPengguna(string $namaPeran): Pengguna
    {
        $peran = Peran::where('nama_peran', $namaPeran)
            ->firstOrFail();

        return Pengguna::create([
            'id_peran' => $peran->id_peran,
            'nama' => 'Pengguna Test',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => 'Aktif',
        ]);
    }

    private function buatTitik(Pengguna $donatur): TitikPengambilan
    {
        $mitra = Mitra::create([
            'id_pengguna' => $donatur->id_pengguna,
            'nama_mitra' => 'Mitra Test '.$donatur->id_pengguna,
            'jenis_mitra' => 'Restoran',
            'alamat' => 'Bandung',
            'status_mitra' => 'Terverifikasi',
        ]);

        return TitikPengambilan::create([
            'id_mitra' => $mitra->id_mitra,
            'nama_titik' => 'Titik Test',
            'alamat' => 'Bandung',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
        ]);
    }

    private function buatUlasan(
        Pengguna $donatur,
        TitikPengambilan $titik,
        int $rating,
        int $hariLalu
    ): Ulasan {
        $waktu = now()->subDays($hariLalu);

        $pickup = JadwalPickup::create([
            'id_donatur' => $donatur->id_pengguna,
            'id_penerima' => $this->penerima->id_pengguna,
            'id_permintaan' => null,
            'id_titik' => $titik->id_titik,
            'slot_waktu' => $waktu->copy()->subHour(),
            'status_jadwal' => 'Selesai',
        ]);

        return Ulasan::create([
            'id_penerima' => $this->penerima->id_pengguna,
            'id_donatur' => $donatur->id_pengguna,
            'id_jadwal_pickup' => $pickup->id_jadwal_pickup,
            'rating' => $rating,
            'teks_ulasan' => 'Ulasan percobaan.',
            'waktu_ulasan' => $waktu,
        ]);
    }

    public function test_ringkasan_menghitung_rata_rata_dan_jumlah_ulasan(): void
    {
        $this->buatUlasan($this->donatur, $this->titik, 5, 3);
        $this->buatUlasan($this->donatur, $this->titik, 4, 2);
        $this->buatUlasan($this->donatur, $this->titik, 4, 1);

        $ringkasan = Ulasan::ringkasanDonatur(
            $this->donatur->id_pengguna
        );

        $this->assertSame(4.3, $ringkasan['rata_rata']);
        $this->assertSame(3, $ringkasan['jumlah_ulasan']);
    }

    public function test_ringkasan_hanya_menampilkan_tiga_ulasan_terbaru(): void
    {
        $pertama = $this->buatUlasan(
            $this->donatur, $this->titik, 5, 4
        );

        $kedua = $this->buatUlasan(
            $this->donatur, $this->titik, 4, 3
        );

        $ketiga = $this->buatUlasan(
            $this->donatur, $this->titik, 3, 2
        );

        $keempat = $this->buatUlasan(
            $this->donatur, $this->titik, 5, 1
        );

        $ringkasan = Ulasan::ringkasanDonatur(
            $this->donatur->id_pengguna
        );

        $this->assertSame(4, $ringkasan['jumlah_ulasan']);
        $this->assertSame(4.3, $ringkasan['rata_rata']);
        $this->assertCount(3, $ringkasan['ulasan_terbaru']);

        $this->assertSame([
            $keempat->id_ulasan,
            $ketiga->id_ulasan,
            $kedua->id_ulasan,
        ], $ringkasan['ulasan_terbaru']->pluck('id_ulasan')->all());

        $this->assertFalse(
            $ringkasan['ulasan_terbaru']->contains(
                'id_ulasan', $pertama->id_ulasan
            )
        );

        $ulasanTerbaru = $ringkasan['ulasan_terbaru']->first();

        $this->assertTrue(
            $ulasanTerbaru->relationLoaded('penerima')
        );

        $this->assertSame(
            $this->penerima->id_pengguna,
            $ulasanTerbaru->penerima->id_pengguna
        );
    }

    public function test_ringkasan_tidak_mencampur_ulasan_donatur_lain(): void
    {
        $ulasan = $this->buatUlasan(
            $this->donatur, $this->titik, 5, 2
        );

        $this->buatUlasan(
            $this->donaturLain, $this->titikLain, 1, 1
        );

        $ringkasan = Ulasan::ringkasanDonatur(
            $this->donatur->id_pengguna
        );

        $this->assertSame(5.0, $ringkasan['rata_rata']);
        $this->assertSame(1, $ringkasan['jumlah_ulasan']);
        $this->assertCount(1, $ringkasan['ulasan_terbaru']);

        $this->assertSame(
            $ulasan->id_ulasan,
            $ringkasan['ulasan_terbaru']->first()->id_ulasan
        );
    }

    public function test_ringkasan_donatur_tanpa_ulasan(): void
    {
        $this->buatUlasan(
            $this->donaturLain, $this->titikLain, 5, 1
        );

        $ringkasan = Ulasan::ringkasanDonatur(
            $this->donatur->id_pengguna
        );

        $this->assertNull($ringkasan['rata_rata']);
        $this->assertSame(0, $ringkasan['jumlah_ulasan']);
        $this->assertTrue(
            $ringkasan['ulasan_terbaru']->isEmpty()
        );
    }
}