<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Services\NotifikasiService;
use Database\Seeders\PeranSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    private function buatPengguna(): Pengguna
    {
        return Pengguna::create([
            'id_peran' => Peran::where('nama_peran', Peran::PENERIMA)->value('id_peran'),
            'nama' => 'Pengguna Uji',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'rahasia123',
            'status_akun' => Pengguna::STATUS_AKTIF,
        ]);
    }

    private function buatNotifikasi(Pengguna $pengguna): Notifikasi
    {
        return Notifikasi::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis_perubahan' => 'Status Permintaan',
            'id_objek' => 1,
            'isi_notifikasi' => 'Status permintaan makanan kamu telah diperbarui.',
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('notifikasi.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_hanya_melihat_notifikasi_miliknya(): void
    {
        $pemilik = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna();

        $notifikasiPemilik = $this->buatNotifikasi($pemilik);
        $notifikasiLain = $this->buatNotifikasi($penggunaLain);

        $notifikasiLain->update([
            'isi_notifikasi' => 'Ini notifikasi milik pengguna lain.',
        ]);

        $this->actingAs($pemilik)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee($notifikasiPemilik->isi_notifikasi)
            ->assertDontSee('Ini notifikasi milik pengguna lain.');
    }

    public function test_notifikasi_ditampilkan_maksimal_15_per_halaman(): void
    {
        $pengguna = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna();

        for ($i = 1; $i <= 16; $i++) {
            $notifikasi = $this->buatNotifikasi($pengguna);

            $notifikasi->isi_notifikasi = "Pesan pagination nomor {$i}.";
            $notifikasi->waktu_notifikasi = now()->subMinutes(16 - $i);
            $notifikasi->save();
        }

        $notifikasiLain = $this->buatNotifikasi($penggunaLain);

        $notifikasiLain->update([
            'isi_notifikasi' => 'Pesan pagination pengguna lain.',
        ]);

        $this->actingAs($pengguna)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertViewHas('notifikasi', function ($notifikasi) {
                return $notifikasi->count() === 15
                    && $notifikasi->total() === 16
                    && $notifikasi->perPage() === 15
                    && $notifikasi->currentPage() === 1;
            })
            ->assertSee('Pesan pagination nomor 16.')
            ->assertDontSee('Pesan pagination nomor 1.')
            ->assertDontSee('Pesan pagination pengguna lain.');

        $this->actingAs($pengguna)
            ->get(route('notifikasi.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('notifikasi', function ($notifikasi) {
                return $notifikasi->count() === 1
                    && $notifikasi->total() === 16
                    && $notifikasi->currentPage() === 2;
            })
            ->assertSee('Pesan pagination nomor 1.')
            ->assertDontSee('Pesan pagination nomor 16.')
            ->assertDontSee('Pesan pagination pengguna lain.');
    }

    public function test_pengguna_bisa_melihat_detail_notifikasinya(): void
    {
        $pengguna = $this->buatPengguna();
        $notifikasi = $this->buatNotifikasi($pengguna);

        $this->actingAs($pengguna)
            ->get(route('notifikasi.show', $notifikasi->id_notifikasi))
            ->assertOk()
            ->assertSee($notifikasi->isi_notifikasi);
    }

    public function test_pengguna_tidak_bisa_melihat_detail_notifikasi_pengguna_lain(): void
    {
        $pemilik = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna();

        $notifikasi = $this->buatNotifikasi($penggunaLain);

        $this->actingAs($pemilik)
            ->get(route('notifikasi.show', $notifikasi->id_notifikasi))
            ->assertNotFound();
    }

    public function test_pengguna_bisa_menghapus_notifikasinya(): void
    {
        $pengguna = $this->buatPengguna();
        $notifikasi = $this->buatNotifikasi($pengguna);

        $this->actingAs($pengguna)
            ->delete(route('notifikasi.destroy', $notifikasi->id_notifikasi))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('sukses', 'Notifikasi berhasil dihapus.');

        $this->assertDatabaseMissing('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
        ]);
    }

    public function test_pengguna_tidak_bisa_menghapus_notifikasi_pengguna_lain(): void
    {
        $pemilik = $this->buatPengguna();
        $penggunaLain = $this->buatPengguna();

        $notifikasi = $this->buatNotifikasi($penggunaLain);

        $this->actingAs($pemilik)
            ->delete(route('notifikasi.destroy', $notifikasi->id_notifikasi))
            ->assertNotFound();

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
        ]);
    }

    public function test_pesan_galat_muncul_jika_penghapusan_notifikasi_dibatalkan(): void
    {
        $pengguna = $this->buatPengguna();
        $notifikasi = $this->buatNotifikasi($pengguna);

        Notifikasi::deleting(function (Notifikasi $model) use ($notifikasi) {
            if ($model->id_notifikasi === $notifikasi->id_notifikasi) {
                return false;
            }
        });

        $this->actingAs($pengguna)
            ->delete(route('notifikasi.destroy', $notifikasi->id_notifikasi))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('galat', 'Notifikasi gagal dihapus. Silakan coba lagi.')
            ->assertSessionMissing('sukses');

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
        ]);
    }

    public function test_pesan_galat_muncul_jika_penghapusan_notifikasi_mengalami_query_exception(): void
    {
        $pengguna = $this->buatPengguna();
        $notifikasi = $this->buatNotifikasi($pengguna);

        Notifikasi::deleting(function (Notifikasi $model) use ($notifikasi) {
            if ($model->id_notifikasi === $notifikasi->id_notifikasi) {
                throw new QueryException(
                    $model->getConnection()->getName(),
                    'delete from notifikasi where id_notifikasi = ?',
                    [$model->id_notifikasi],
                    new \PDOException('Simulasi kegagalan penghapusan notifikasi.')
                );
            }
        });

        $this->actingAs($pengguna)
            ->delete(route('notifikasi.destroy', $notifikasi->id_notifikasi))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('galat', 'Notifikasi gagal dihapus. Silakan coba lagi.')
            ->assertSessionMissing('sukses');

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
        ]);
    }

    public function test_service_membuat_notifikasi_permintaan_baru(): void
    {
        $donatur = $this->buatPengguna();

        $notifikasi = app(NotifikasiService::class)->permintaanBaru(
            $donatur->id_pengguna,
            10
        );

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
            'id_pengguna' => $donatur->id_pengguna,
            'jenis_perubahan' => 'Permintaan Baru',
            'id_objek' => 10,
        ]);
    }

    public function test_service_membuat_notifikasi_perubahan_status_permintaan(): void
    {
        $pengguna = $this->buatPengguna();

        $notifikasi = app(NotifikasiService::class)->statusPermintaanBerubah(
            $pengguna->id_pengguna,
            15,
            'Disetujui'
        );

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis_perubahan' => 'Status Permintaan',
            'id_objek' => 15,
            'isi_notifikasi' => 'Status permintaan makanan kamu telah berubah menjadi Disetujui.',
        ]);
    }

    public function test_service_membuat_notifikasi_perubahan_status_pickup(): void
    {
        $pengguna = $this->buatPengguna();

        $notifikasi = app(NotifikasiService::class)->statusPickupBerubah(
            $pengguna->id_pengguna,
            20,
            'Selesai'
        );

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis_perubahan' => 'Status Pickup',
            'id_objek' => 20,
            'isi_notifikasi' => 'Status pickup makanan kamu telah berubah menjadi Selesai.',
        ]);
    }

    public function test_service_membuat_notifikasi_listing_baru(): void
    {
        $penerima = $this->buatPengguna();

        $notifikasi = app(NotifikasiService::class)->listingBaru(
            $penerima->id_pengguna,
            25
        );

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
            'id_pengguna' => $penerima->id_pengguna,
            'jenis_perubahan' => 'Listing Baru',
            'id_objek' => 25,
            'isi_notifikasi' => 'Mitra yang kamu ikuti baru saja membuat listing makanan.',
        ]);
    }
}
