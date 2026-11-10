<?php

namespace App\Http\Controllers;

use App\Models\Peran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Fondasi (FOOD-30): dashboard sesuai peran akun.
 *
 * Angka yang datanya milik modul lain masih null (tampil "-") sampai modulnya tersedia.
 * Jangan diisi angka contoh.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $peran = $request->user()->peran?->nama_peran;

        $isi = match ($peran) {
            Peran::ADMIN => [
                'judul' => 'Dashboard Admin',
                'statistik' => [
                    'Menunggu verifikasi' => DB::table('mitra')->where('status_mitra', 'Menunggu verifikasi')->count(),
                    'Mitra aktif' => DB::table('mitra')->where('status_mitra', 'Terverifikasi')->count(),
                    'Laporan terbuka' => null,
                    'Listing aktif' => null,
                ],
                'panel' => ['Antrean verifikasi mitra', 'Aktivitas terbaru'],
            ],
            Peran::MITRA => [
                'judul' => 'Dashboard Mitra',
                'statistik' => [
                    'Listing aktif' => null,
                    'Permintaan baru' => null,
                    'Pickup hari ini' => null,
                    'Porsi terselamatkan' => null,
                ],
                'panel' => ['Jadwal surplus rutin', 'Permintaan terbaru'],
            ],
            Peran::RELAWAN => [
                'judul' => 'Dashboard Relawan',
                'statistik' => [
                    'Tugas tersedia' => null,
                    'Tugas berjalan' => null,
                    'Tugas selesai' => null,
                    'Porsi diantar' => null,
                ],
                'panel' => ['Tugas tersedia', 'Tugas saya'],
            ],
            default => [
                'judul' => 'Dashboard Penerima',
                'statistik' => [
                    'Permintaan menunggu' => null,
                    'Pickup terjadwal' => null,
                    'Mitra diikuti' => null,
                    'Porsi diterima' => null,
                ],
                'panel' => ['Permintaan terbaru', 'Listing terbaru'],
            ],
        };

        $statusMitra = $peran === Peran::MITRA
            ? DB::table('mitra')->where('id_pengguna', $request->user()->id_pengguna)->value('status_mitra')
            : null;

        return view('dashboard.index', [...$isi, 'peran' => $peran, 'statusMitra' => $statusMitra]);
    }
}
