<?php

namespace App\Http\Controllers\EdukasiDampak;

use App\Http\Controllers\Controller;
use App\Models\LaporanDampak;
use Illuminate\Support\Facades\Auth;

class LaporanDampakController extends Controller
{
    // R: lihat laporan dampak pribadi
    public function index()
    {
        $laporan = LaporanDampak::hitungDampak(Auth::user());

        return view('edukasi_dampak.laporan_dampak.index', compact('laporan'));
    }

    // R: unduh laporan dalam format PDF
    public function unduh()
    {
        $kelasPdf = \Barryvdh\DomPDF\Facade\Pdf::class;

        if (! class_exists($kelasPdf)) {
            return redirect()->route('laporan-dampak.index')
                ->with('galat', 'Unduh PDF belum tersedia karena paket PDF belum dipasang.');
        }

        try {
            $pengguna = Auth::user();
            $laporan = LaporanDampak::hitungDampak($pengguna);

            return $kelasPdf::loadView('edukasi_dampak.laporan_dampak.pdf', [
                'laporan' => $laporan,
                'pengguna' => $pengguna,
                'dibuat' => now(),
            ])->download('laporan-dampak-'.now()->format('Ymd').'.pdf');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('laporan-dampak.index')
                ->with('galat', 'Laporan gagal diunduh. Silakan coba lagi.');
        }
    }
}