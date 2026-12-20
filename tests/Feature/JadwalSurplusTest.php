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

    public function test_mitra_hanya_melihat_jadwal_surplus_miliknya(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donaturA = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur A',
        'email' => 'donatur-a-jadwal@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $donaturB = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur B',
        'email' => 'donatur-b-jadwal@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitraA = Mitra::create([
        'id_pengguna' => $donaturA->id_pengguna,
        'nama_mitra' => 'Mitra A',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $mitraB = Mitra::create([
        'id_pengguna' => $donaturB->id_pengguna,
        'nama_mitra' => 'Mitra B',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $jadwalA = \App\Models\JadwalSurplus::create([
        'id_mitra' => $mitraA->id_mitra,
        'hari' => 'Senin',
        'jam' => '08:00',
        'estimasi_porsi' => 20,
    ]);

    \App\Models\JadwalSurplus::create([
        'id_mitra' => $mitraB->id_mitra,
        'hari' => 'Selasa',
        'jam' => '09:00',
        'estimasi_porsi' => 30,
    ]);

    $response = $this->actingAs($donaturA)
        ->get(route('listing.jadwal-surplus.index'));

    $response->assertOk()
        ->assertViewHas('daftarJadwal', function ($daftarJadwal) use ($jadwalA) {
            return $daftarJadwal->count() === 1
                && $daftarJadwal->first()->id_jadwal_surplus === $jadwalA->id_jadwal_surplus;
        });
    }
    public function test_mitra_bisa_memperbarui_jadwal_surplus_miliknya(): void

{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Update',
        'email' => 'donatur-update@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitra = Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Update',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $jadwal = \App\Models\JadwalSurplus::create([
        'id_mitra' => $mitra->id_mitra,
        'hari' => 'Senin',
        'jam' => '08:00',
        'estimasi_porsi' => 20,
    ]);

    $this->actingAs($donatur)
        ->put(route('listing.jadwal-surplus.update', $jadwal), [
            'hari' => 'Rabu',
            'jam' => '10:00',
            'estimasi_porsi' => 30,
        ])
        ->assertRedirect(route('listing.jadwal-surplus.index'))
        ->assertSessionHas('sukses', 'Jadwal surplus berhasil diperbarui.');

    $this->assertDatabaseHas('jadwal_surplus', [
        'id_jadwal_surplus' => $jadwal->id_jadwal_surplus,
        'id_mitra' => $mitra->id_mitra,
        'hari' => 'Rabu',
        'jam' => '10:00',
        'estimasi_porsi' => 30,
    ]);
    }
    public function test_mitra_bisa_menghapus_jadwal_surplus_miliknya(): void

{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donatur = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Donatur Hapus',
        'email' => 'donatur-hapus@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitra = Mitra::create([
        'id_pengguna' => $donatur->id_pengguna,
        'nama_mitra' => 'Mitra Hapus',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $jadwal = \App\Models\JadwalSurplus::create([
        'id_mitra' => $mitra->id_mitra,
        'hari' => 'Kamis',
        'jam' => '09:00',
        'estimasi_porsi' => 15,
    ]);

    $this->actingAs($donatur)
        ->delete(route('listing.jadwal-surplus.destroy', $jadwal))
        ->assertRedirect(route('listing.jadwal-surplus.index'))
        ->assertSessionHas('sukses', 'Jadwal surplus berhasil dihapus.');

    $this->assertDatabaseMissing('jadwal_surplus', [
        'id_jadwal_surplus' => $jadwal->id_jadwal_surplus,
    ]);
    }

    public function test_mitra_lain_tidak_bisa_mengedit_atau_menghapus_jadwal(): void
{
    $this->seed(\Database\Seeders\PeranSeeder::class);

    $peranMitra = Peran::where('nama_peran', Peran::MITRA)->firstOrFail();

    $donaturA = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Pemilik Jadwal',
        'email' => 'pemilik-jadwal@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $donaturB = Pengguna::create([
        'id_peran' => $peranMitra->id_peran,
        'nama' => 'Mitra Lain',
        'email' => 'mitra-lain-jadwal@test.com',
        'kata_sandi' => 'rahasia123',
        'status_akun' => 'Aktif',
    ]);

    $mitraA = Mitra::create([
        'id_pengguna' => $donaturA->id_pengguna,
        'nama_mitra' => 'Mitra Pemilik',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    Mitra::create([
        'id_pengguna' => $donaturB->id_pengguna,
        'nama_mitra' => 'Mitra Lain',
        'jenis_mitra' => 'Restoran',
        'alamat' => 'Bandung',
        'status_mitra' => Mitra::STATUS_TERVERIFIKASI,
    ]);

    $jadwal = \App\Models\JadwalSurplus::create([
        'id_mitra' => $mitraA->id_mitra,
        'hari' => 'Jumat',
        'jam' => '08:00',
        'estimasi_porsi' => 25,
    ]);

    $this->actingAs($donaturB)
        ->get(route('listing.jadwal-surplus.edit', $jadwal))
        ->assertNotFound();

    $this->put(route('listing.jadwal-surplus.update', $jadwal), [
        'hari' => 'Sabtu',
        'jam' => '09:00',
        'estimasi_porsi' => 30,
    ])->assertNotFound();

    $this->delete(route('listing.jadwal-surplus.destroy', $jadwal))
        ->assertNotFound();

    $this->assertDatabaseHas('jadwal_surplus', [
        'id_jadwal_surplus' => $jadwal->id_jadwal_surplus,
        'id_mitra' => $mitraA->id_mitra,
        'hari' => 'Jumat',
        'estimasi_porsi' => 25,
    ]);
    }
}