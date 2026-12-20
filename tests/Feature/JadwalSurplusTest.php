<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalSurplusTest extends TestCase
{
    use RefreshDatabase;

    public function test_mitra_bisa_membuat_jadwal_surplus_miliknya(): void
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

        $response = $this->actingAs($donatur)
            ->post(route('listing.jadwal-surplus.store'), [
                'hari' => 'Senin',
                'jam' => '08:00',
                'estimasi_porsi' => 20,
            ]);

        $response->assertRedirect(route('listing.jadwal-surplus.index'))
            ->assertSessionHas('sukses', 'Jadwal surplus berhasil ditambahkan.');

        $this->assertDatabaseHas('jadwal_surplus', [
            'id_mitra' => $mitra->id_mitra,
            'hari' => 'Senin',
            'jam' => '08:00',
            'estimasi_porsi' => 20,
        ]);
    }
}