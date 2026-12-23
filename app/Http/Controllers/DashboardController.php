<?php

namespace App\Http\Controllers;

use App\Models\JadwalPickup;
use App\Models\JadwalSurplus;
use App\Models\LaporanDampak;
use App\Models\LaporanMasalah;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\PengikutMitra;
use App\Models\Peran;
use App\Models\Permintaan;
use App\Models\TugasPengantaran;
use App\Models\VerifikasiMitra;
use App\Support\Waktu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Dashboard per peran (FOOD-30). Setiap panel berisi paling banyak tiga baris. */
class DashboardController extends Controller
{
    private const BATAS_PANEL = 3;

    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function __invoke(Request $request): View
    {
        $pengguna = $request->user();
        $peran = $pengguna->peran?->nama_peran;

        $isi = match ($peran) {
            Peran::ADMIN => $this->admin(),
            Peran::MITRA => $this->mitra($pengguna),
            Peran::RELAWAN => $this->relawan($pengguna),
            default => $this->penerima($pengguna),
        };

        return view('dashboard.index', [...$isi, 'peran' => $peran]);
    }

    private function admin(): array
    {
        $laporanTerbuka = LaporanMasalah::whereIn('status_laporan', [
            LaporanMasalah::STATUS_BARU,
            LaporanMasalah::STATUS_DITINJAU,
        ]);

        return [
            'judul' => 'Dashboard Admin',
            'statistik' => [
                ['Menunggu verifikasi', Mitra::where('status_mitra', Mitra::STATUS_MENUNGGU)->count(), 'perisai'],
                ['Mitra aktif', Mitra::where('status_mitra', Mitra::STATUS_TERVERIFIKASI)->count(), 'toko'],
                ['Laporan terbuka', $laporanTerbuka->count(), 'bendera'],
                ['Listing aktif', $this->listingTersedia()->count(), 'kotak'],
            ],
            'panel' => [
                ['Antrean verifikasi mitra', 'perisai', [
                    'judul' => 'Tidak ada mitra yang menunggu verifikasi',
                    'teks' => 'Pengajuan mitra baru akan muncul di sini untuk ditinjau.',
                ], $this->panelAntreanVerifikasi()],
                ['Aktivitas terbaru', 'lonceng', [
                    'judul' => 'Belum ada aktivitas',
                    'teks' => 'Pengajuan mitra dan laporan masalah terbaru akan muncul di sini.',
                ], $this->panelDaftar($this->aktivitasTerbaru(), 'Laporan masuk', route('laporan-masalah.index'))],
            ],
        ];
    }

    private function mitra(Pengguna $pengguna): array
    {
        $pengguna->load('mitra.verifikasiTerakhir');
        $mitra = $pengguna->mitra;
        $status = $mitra?->status_mitra;
        $idMitra = $mitra?->id_mitra;

        $permintaan = Permintaan::whereHas('listing', fn ($listing) => $listing->where('id_mitra', $idMitra));

        return [
            'judul' => 'Dashboard Mitra',
            'statusMitra' => $status,
            'alasanDitolak' => $status === Mitra::STATUS_DITOLAK ? $mitra->verifikasiTerakhir?->alasan : null,
            'statistik' => [
                ['Listing aktif', $this->listingTersedia()->where('id_mitra', $idMitra)->count(), 'kotak'],
                ['Permintaan baru', (clone $permintaan)->where('status_permintaan', Permintaan::MENUNGGU)->count(), 'masuk'],
                ['Pickup hari ini', $this->pickupHariIni($pengguna), 'jam'],
                ['Porsi terselamatkan', LaporanDampak::hitungDampak($pengguna)->totalPorsi, 'daun'],
            ],
            'panel' => [
                ['Jadwal surplus rutin', 'kalender', [
                    'judul' => 'Belum ada jadwal surplus',
                    'teks' => 'Tambahkan hari dan jam surplus rutinmu dari menu Jadwal Surplus.',
                ], $this->panelDaftar($this->jadwalSurplus($idMitra), 'Lihat semua', route('listing.jadwal-surplus.index'))],
                ['Permintaan terbaru', 'masuk', [
                    'judul' => 'Belum ada permintaan masuk',
                    'teks' => 'Permintaan dari penerima untuk listing-mu akan muncul di sini.',
                ], $this->panelDaftar(
                    $this->permintaanTerbaru($permintaan, fn (Permintaan $p) => [
                        $p->penerima?->nama ?? 'Penerima',
                        "{$p->jumlah_porsi} porsi ".($p->listing?->nama_makanan ?? 'makanan'),
                    ]),
                    'Lihat semua',
                    route('permintaan.masuk'),
                )],
            ],
        ];
    }

    private function relawan(Pengguna $pengguna): array
    {
        $tersedia = TugasPengantaran::where('status_pengantaran', 'Tersedia')
            ->whereNull('id_relawan')
            ->whereHas('jadwalPickup', fn ($jadwal) => $jadwal->whereIn('status_jadwal', ['Disetujui', 'Dijadwalkan']));
        $tugasSaya = TugasPengantaran::where('id_relawan', $pengguna->id_pengguna);
        $halamanTugas = route('pickup.pengantaran.index');

        return [
            'judul' => 'Dashboard Relawan',
            'statistik' => [
                ['Tugas tersedia', (clone $tersedia)->count(), 'rute'],
                ['Tugas berjalan', (clone $tugasSaya)->where('status_pengantaran', 'Diambil')->count(), 'sepeda'],
                ['Tugas selesai', (clone $tugasSaya)->where('status_pengantaran', 'Selesai')->count(), 'centang'],
                ['Porsi diantar', LaporanDampak::hitungDampak($pengguna)->totalPorsi, 'daun'],
            ],
            'panel' => [
                ['Tugas tersedia', 'rute', [
                    'judul' => 'Belum ada tugas tersedia',
                    'teks' => 'Tugas baru muncul setelah donatur menyetujui jadwal pickup.',
                ], $this->panelDaftar($this->tugasTerbaru($tersedia), 'Lihat semua', $halamanTugas)],
                ['Tugas saya', 'sepeda', [
                    'judul' => 'Belum ada tugas yang kamu ambil',
                    'teks' => 'Ambil tugas dari menu Tugas Pengantaran untuk mulai membantu.',
                ], $this->panelDaftar($this->tugasTerbaru($tugasSaya), 'Lihat semua', $halamanTugas)],
            ],
        ];
    }

    private function penerima(Pengguna $pengguna): array
    {
        $idPenerima = $pengguna->id_pengguna;
        $permintaan = Permintaan::where('id_penerima', $idPenerima);
        $pickupTerjadwal = JadwalPickup::where('id_penerima', $idPenerima)
            ->whereIn('status_jadwal', ['Disetujui', 'Dijadwalkan', 'Dalam pengantaran']);

        return [
            'judul' => 'Dashboard Penerima',
            'statistik' => [
                ['Permintaan menunggu', (clone $permintaan)->where('status_permintaan', Permintaan::MENUNGGU)->count(), 'masuk'],
                ['Pickup terjadwal', $pickupTerjadwal->count(), 'kalender'],
                ['Mitra diikuti', PengikutMitra::where('id_penerima', $idPenerima)->count(), 'hati'],
                ['Porsi diterima', LaporanDampak::hitungDampak($pengguna)->totalPorsi, 'daun'],
            ],
            'panel' => [
                ['Permintaan terbaru', 'masuk', [
                    'judul' => 'Belum ada permintaan',
                    'teks' => 'Permintaan yang kamu ajukan akan muncul di sini beserta statusnya.',
                ], $this->panelDaftar(
                    $this->permintaanTerbaru($permintaan, fn (Permintaan $p) => [
                        $p->listing?->nama_makanan ?? 'Makanan',
                        "{$p->jumlah_porsi} porsi dari ".($p->listing?->mitra?->nama_mitra ?? 'mitra'),
                    ]),
                    'Lihat semua',
                    route('permintaan.index'),
                )],
                ['Listing terbaru', 'kotak', [
                    'judul' => 'Belum ada listing',
                    'teks' => 'Makanan yang baru dibagikan mitra akan muncul di sini.',
                ], $this->panelDaftar($this->listingTerbaru(), 'Cari makanan', route('cari.index'))],
                ['Mitra yang Anda ikuti', 'hati', [
                    'judul' => 'Belum mengikuti mitra',
                    'teks' => 'Ikuti mitra dari halaman profilnya untuk menerima notifikasi saat ada listing makanan baru.',
                ], $this->panelMitraDiikuti($idPenerima)],
            ],
        ];
    }

    /** Listing yang masih bisa diminta, syaratnya sama dengan Peta Sebaran. */
    private function listingTersedia(): Builder
    {
        return Listing::where('status_listing', Listing::STATUS_AKTIF)
            ->where('jumlah_porsi', '>', 0)
            ->where('batas_kedaluwarsa', '>', now())
            ->whereHas('mitra', fn ($mitra) => $mitra->where('status_mitra', Mitra::STATUS_TERVERIFIKASI));
    }

    private function pickupHariIni(Pengguna $donatur): int
    {
        return JadwalPickup::where('id_donatur', $donatur->id_pengguna)
            ->whereDate('slot_waktu', today())
            ->whereNotIn('status_jadwal', ['Menunggu', 'Dibatalkan'])
            ->count();
    }

    /** Pengajuan mitra dan laporan masalah, digabung lalu diurutkan dari yang terbaru. */
    private function aktivitasTerbaru(): Collection
    {
        $pengajuan = VerifikasiMitra::with('mitra')->latest('tanggal_pengajuan')->limit(self::BATAS_PANEL)->get()
            ->map(fn (VerifikasiMitra $v) => [
                'waktu' => $v->tanggal_pengajuan,
                'ikon' => 'toko',
                'judul' => ($v->mitra?->nama_mitra ?? 'Mitra').' mengajukan verifikasi',
                'status' => $v->keputusan ?? Mitra::STATUS_MENUNGGU,
                'tautan' => route('verifikasi-mitra.show', $v),
            ]);
        $laporan = LaporanMasalah::latest('waktu_laporan')->limit(self::BATAS_PANEL)->get()
            ->map(fn (LaporanMasalah $l) => [
                'waktu' => $l->waktu_laporan,
                'ikon' => 'bendera',
                'judul' => "Laporan {$l->jenis_objek}: {$l->kategori_masalah}",
                'status' => $l->status_laporan,
                'tautan' => route('laporan-masalah.show', $l->id_laporan_masalah),
            ]);

        return $pengajuan->concat($laporan)
            ->sortByDesc('waktu')
            ->take(self::BATAS_PANEL)
            ->map(fn (array $baris) => $baris + ['ket' => Waktu::relatif($baris['waktu'])])
            ->values();
    }

    private function jadwalSurplus(?int $idMitra): Collection
    {
        return JadwalSurplus::where('id_mitra', $idMitra)->get()
            ->sortBy(fn (JadwalSurplus $j) => [array_search($j->hari, self::HARI, true), $j->jam])
            ->take(self::BATAS_PANEL)
            ->map(fn (JadwalSurplus $j) => [
                'ikon' => 'kalender',
                'judul' => $j->hari.', '.Carbon::parse($j->jam)->format('H.i'),
                'ket' => "Perkiraan {$j->estimasi_porsi} porsi",
                'aksi' => ['Ubah', route('listing.jadwal-surplus.edit', $j)],
            ])
            ->values();
    }

    /** @param callable(Permintaan): array{string, string} $teks judul dan keterangan tiap baris */
    private function permintaanTerbaru(Builder $permintaan, callable $teks): Collection
    {
        return (clone $permintaan)->with(['listing.mitra', 'penerima'])
            ->latest('waktu_pengajuan')
            ->limit(self::BATAS_PANEL)
            ->get()
            ->map(function (Permintaan $p) use ($teks) {
                [$judul, $ket] = $teks($p);

                return ['ikon' => 'masuk', 'judul' => $judul, 'ket' => $ket, 'status' => $p->status_permintaan];
            });
    }

    private function listingTerbaru(): Collection
    {
        return $this->listingTersedia()->with('mitra')
            ->latest('id_listing')
            ->limit(self::BATAS_PANEL)
            ->get()
            ->map(fn (Listing $l) => [
                'ikon' => 'kotak',
                'judul' => $l->nama_makanan,
                'ket' => "{$l->mitra->nama_mitra}, sisa {$l->jumlah_porsi} porsi",
                'aksi' => ['Ajukan', route('permintaan.create', $l)],
            ]);
    }

    private function tugasTerbaru(Builder $tugas): Collection
    {
        return (clone $tugas)->with(['jadwalPickup.titikPengambilan', 'jadwalPickup.penerima'])
            ->latest('id_tugas')
            ->limit(self::BATAS_PANEL)
            ->get()
            ->map(fn (TugasPengantaran $t) => [
                'ikon' => 'lokasi',
                'judul' => $t->jadwalPickup?->titikPengambilan?->nama_titik ?? 'Titik pengambilan',
                'ket' => 'Untuk '.($t->jadwalPickup?->penerima?->nama ?? 'penerima').', '.Waktu::lengkap($t->jadwalPickup?->slot_waktu),
                'status' => $t->status_pengantaran,
            ]);
    }

    private function panelDaftar(Collection $baris, string $teksAksi, string $urlAksi): array
    {
        return [
            'view' => 'dashboard.panel-daftar',
            'data' => ['baris' => $baris],
            'aksi' => [$teksAksi, $urlAksi],
        ];
    }

    /** Tiga pengajuan mitra yang paling lama menunggu (mockup Dashboard Admin). */
    private function panelAntreanVerifikasi(): array
    {
        $antrean = VerifikasiMitra::menunggu()->oldest('tanggal_pengajuan');

        return [
            'view' => 'dashboard.panel-antrean-verifikasi',
            'data' => ['antrean' => $antrean->with('mitra')->limit(self::BATAS_PANEL)->get()],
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
                ->limit(self::BATAS_PANEL)
                ->get()],
            'aksi' => ['Cari makanan', route('cari.index')],
        ];
    }
}
