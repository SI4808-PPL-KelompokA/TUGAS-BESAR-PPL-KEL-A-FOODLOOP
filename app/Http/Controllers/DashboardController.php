<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\PengikutMitra;
use App\Models\Peran;
use App\Models\VerifikasiMitra;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard per peran (FOOD-30). Angka null ditampilkan sebagai "Segera hadir". */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pengguna = $request->user();
        $peran = $pengguna->peran?->nama_peran;

        $isi = match ($peran) {
            Peran::ADMIN => $this->admin(),
            Peran::MITRA => $this->mitra($pengguna),
            Peran::RELAWAN => $this->relawan(),
            default => $this->penerima($pengguna->id_pengguna),
        };

        return view('dashboard.index', [...$isi, 'peran' => $peran]);
    }

    private function admin(): array
    {
        return [
            'judul' => 'Dashboard Admin',
            'statistik' => [
                ['Menunggu verifikasi', Mitra::where('status_mitra', Mitra::STATUS_MENUNGGU)->count(), 'perisai'],
                ['Mitra aktif', Mitra::where('status_mitra', Mitra::STATUS_TERVERIFIKASI)->count(), 'toko'],
                ['Laporan terbuka', null, 'bendera'],
                ['Listing aktif', null, 'kotak'],
            ],
            'panel' => [
                ['Antrean verifikasi mitra', 'perisai', [
                    'judul' => 'Tidak ada mitra yang menunggu verifikasi',
                    'teks' => 'Pengajuan mitra baru akan muncul di sini untuk ditinjau.',
                ], $this->panelAntreanVerifikasi()],
                $this->panelSegera('Aktivitas terbaru', 'lonceng', 'Moderasi & Kualitas'),
            ],
        ];
    }

    private function mitra(Pengguna $pengguna): array
    {
        $pengguna->load('mitra.verifikasiTerakhir');
        $mitra = $pengguna->mitra;
        $status = $mitra?->status_mitra;

        return [
            'judul' => 'Dashboard Mitra',
            'statusMitra' => $status,
            'alasanDitolak' => $status === Mitra::STATUS_DITOLAK ? $mitra->verifikasiTerakhir?->alasan : null,
            'statistik' => $this->statistikKosong([
                'Listing aktif' => 'kotak',
                'Permintaan baru' => 'masuk',
                'Pickup hari ini' => 'jam',
                'Porsi terselamatkan' => 'daun',
            ]),
            'panel' => [
                $this->panelSegera('Jadwal surplus rutin', 'kalender', 'Listing Donasi'),
                $this->panelSegera('Permintaan terbaru', 'masuk', 'Pencarian & Permintaan'),
            ],
        ];
    }

    private function relawan(): array
    {
        $panelTugas = fn (string $judul) => $this->panelSegera($judul, 'rute', 'Pickup & Logistik');

        return [
            'judul' => 'Dashboard Relawan',
            'statistik' => $this->statistikKosong([
                'Tugas tersedia' => 'rute',
                'Tugas berjalan' => 'rute',
                'Tugas selesai' => 'centang',
                'Porsi diantar' => 'daun',
            ]),
            'panel' => [$panelTugas('Tugas tersedia'), $panelTugas('Tugas saya')],
        ];
    }

    private function penerima(int $idPenerima): array
    {
        return [
            'judul' => 'Dashboard Penerima',
            'statistik' => [
                ['Permintaan menunggu', null, 'masuk'],
                ['Pickup terjadwal', null, 'kalender'],
                ['Mitra diikuti', PengikutMitra::where('id_penerima', $idPenerima)->count(), 'hati'],
                ['Porsi diterima', null, 'daun'],
            ],
            'panel' => [
                $this->panelSegera('Permintaan terbaru', 'masuk', 'Pencarian & Permintaan'),
                $this->panelSegera('Listing terbaru', 'kotak', 'Listing Donasi'),
                ['Mitra yang Anda ikuti', 'hati', [
                    'judul' => 'Belum mengikuti mitra',
                    'teks' => 'Ikuti mitra dari halaman profilnya untuk menerima notifikasi saat ada listing makanan baru.',
                ], $this->panelMitraDiikuti($idPenerima)],
            ],
        ];
    }

    private function statistikKosong(array $ikonPerLabel): array
    {
        $statistik = [];

        foreach ($ikonPerLabel as $label => $ikon) {
            $statistik[] = [$label, null, $ikon];
        }

        return $statistik;
    }

    private function panelSegera(string $judul, string $ikon, string $modul): array
    {
        return [$judul, $ikon, [
            'judul' => 'Segera hadir',
            'teks' => "Bagian ini muncul setelah modul {$modul} tersedia.",
        ]];
    }

    /** Tiga pengajuan mitra yang paling lama menunggu (mockup Dashboard Admin). */
    private function panelAntreanVerifikasi(): array
    {
        $antrean = VerifikasiMitra::menunggu()->oldest('tanggal_pengajuan');

        return [
            'view' => 'dashboard.panel-antrean-verifikasi',
            'data' => ['antrean' => $antrean->with('mitra')->limit(3)->get()],
            'aksi' => ['Lihat semua', route('verifikasi-mitra.index')],
        ];
    }

    /** Tiga mitra yang terakhir diikuti Penerima (PBI-08). */
    private function panelMitraDiikuti(int $idPenerima): array
    {
        return [
            'view' => 'dashboard.panel-mitra-diikuti',
            'data' => ['diikuti' => PengikutMitra::with('mitra')
                ->where('id_penerima', $idPenerima)
                ->latest('waktu_mengikuti')
                ->limit(3)
                ->get()],
            'aksi' => ['Cari makanan', route('cari.index')],
        ];
    }
}
