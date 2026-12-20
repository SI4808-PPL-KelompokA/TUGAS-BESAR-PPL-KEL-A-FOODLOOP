<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** PBI-01 (FOOD-9): Profil saya. */
class ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranSeeder::class);
    }

    private function buatPengguna(string $peran = Peran::PENERIMA): Pengguna
    {
        return Pengguna::create([
            'id_peran' => Peran::where('nama_peran', $peran)->value('id_peran'),
            'nama' => 'Uji '.$peran,
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => Pengguna::STATUS_AKTIF,
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('profil.edit'))->assertRedirect(route('login'));
        $this->put(route('profil.update'), ['nama' => 'Tamu'])->assertRedirect(route('login'));
    }

    public function test_semua_peran_bisa_melihat_profil(): void
    {
        foreach ([Peran::ADMIN, Peran::MITRA, Peran::PENERIMA, Peran::RELAWAN] as $peran) {
            $pengguna = $this->buatPengguna($peran);

            $this->actingAs($pengguna)->get(route('profil.edit'))
                ->assertOk()
                ->assertSee('Profil saya')
                ->assertSee($pengguna->email)
                ->assertSee($peran)
                ->assertSee('Aktif')
                ->assertSee('value="'.e($pengguna->nama).'"', false);
        }
    }

    public function test_link_profil_saya_di_topbar_aktif(): void
    {
        $this->actingAs($this->buatPengguna())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('profil.edit').'"', false);
    }

    public function test_ubah_nama_berhasil(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)
            ->put(route('profil.update'), ['nama' => '  Nugraha Ade Mulyana  '])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('sukses', 'Profil berhasil diperbarui.');

        $this->assertSame('Nugraha Ade Mulyana', $pengguna->fresh()->nama);

        $this->actingAs($pengguna->fresh())->get(route('profil.edit'))
            ->assertSee('Profil berhasil diperbarui.')
            ->assertSee('Nugraha Ade Mulyana');
    }

    public function test_nama_kosong_ditolak(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)
            ->from(route('profil.edit'))
            ->put(route('profil.update'), ['nama' => ''])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHasErrors(['nama' => 'Nama wajib diisi.']);

        $this->assertSame('Uji '.Peran::PENERIMA, $pengguna->fresh()->nama);
    }

    public function test_nama_terlalu_panjang_ditolak(): void
    {
        $pengguna = $this->buatPengguna();

        $this->actingAs($pengguna)
            ->put(route('profil.update'), ['nama' => str_repeat('a', Pengguna::MAKS_NAMA + 1)])
            ->assertSessionHasErrors(['nama' => 'Nama maksimal 255 karakter.']);

        $this->actingAs($pengguna)
            ->put(route('profil.update'), ['nama' => str_repeat('a', Pengguna::MAKS_NAMA)])
            ->assertSessionHasNoErrors();
    }

    public function test_peran_email_dan_kata_sandi_tidak_berubah_dari_form(): void
    {
        $pengguna = $this->buatPengguna(Peran::PENERIMA);
        $emailAwal = $pengguna->email;

        $this->actingAs($pengguna)->put(route('profil.update'), [
            'nama' => 'Nama Baru',
            'id_peran' => Peran::where('nama_peran', Peran::ADMIN)->value('id_peran'),
            'email' => 'baru@foodloop.test',
            'kata_sandi' => 'sandibaru123',
            'status_akun' => Pengguna::STATUS_DITANGGUHKAN,
        ])->assertSessionHasNoErrors();

        $pengguna = $pengguna->fresh();
        $this->assertSame('Nama Baru', $pengguna->nama);
        $this->assertTrue($pengguna->punyaPeran(Peran::PENERIMA));
        $this->assertSame($emailAwal, $pengguna->email);
        $this->assertTrue(Hash::check('rahasia123', $pengguna->kata_sandi));
        $this->assertSame(Pengguna::STATUS_AKTIF, $pengguna->status_akun);
    }
}
