<?php

namespace App\Support;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Route yang belum terdaftar tetap tampil sebagai menu nonaktif. */
class MenuSidebar
{
    private const PER_PERAN = [
        Peran::ADMIN => [
            'verifikasi-mitra.index' => 'Verifikasi Mitra',
            'laporan-masalah.index' => 'Laporan Masuk',
            'artikel.kelola' => 'Artikel Edukasi',
            'kampanye.kelola' => 'Kampanye & Event',
        ],
        Peran::MITRA => [
            'listing.jadwal-surplus.index' => 'Jadwal Surplus',
            'listing.index' => 'Listing Makanan',
            'permintaan.masuk' => 'Permintaan Masuk',
            'pickup.index' => 'Pickup',
            'titik-pengambilan.index' => 'Titik Pengambilan',
            'laporan-dampak.index' => 'Laporan Dampak',
            'ulasan.riwayat' => 'Ulasan Diterima',
            'laporan-saya.index' => 'Laporan Saya',
            'profil-mitra.edit' => 'Profil Mitra',
        ],
        Peran::PENERIMA => [
            'cari.index' => 'Cari Makanan',
            'peta.index' => 'Peta Sebaran',
            'permintaan.index' => 'Permintaan Saya',
            'pickup.index' => 'Pickup Saya',
            'ulasan.index' => 'Ulasan Donatur',
            'laporan-dampak.index' => 'Laporan Dampak',
            'laporan-saya.index' => 'Laporan Saya',
        ],
        Peran::RELAWAN => [
            'pickup.pengantaran.index' => 'Tugas Pengantaran',
            'laporan-dampak.index' => 'Laporan Dampak',
            'laporan-saya.index' => 'Laporan Saya',
        ],
    ];

    private const UMUM = [
        'forum.index' => 'Forum Sharing',
        'edukasi.index' => 'Edukasi',
        'kampanye-pengguna.index' => 'Kampanye',
    ];

    /** @return list<array{label: string, url: ?string, aktif: bool}> */
    public static function untuk(Pengguna $pengguna): array
    {
        $khusus = self::PER_PERAN[$pengguna->peran?->nama_peran] ?? [];
        $menu = $khusus ? ['dashboard' => 'Dashboard'] + $khusus : [];
        $hasil = [];

        foreach ($menu + self::UMUM as $route => $label) {
            $tersedia = Route::has($route);
            $hasil[] = [
                'label' => $label,
                'url' => $tersedia ? route($route) : null,
                'aktif' => $tersedia && self::aktif($route),
            ];
        }

        return $hasil;
    }

    private static function aktif(string $route): bool
    {
        return match ($route) {
            'dashboard' => request()->routeIs('dashboard'),
            // Jadwal surplus memiliki menu sendiri di bawah prefix listing.
            'listing.index' => request()->routeIs(
                'listing.index', 'listing.create', 'listing.store', 'listing.show',
                'listing.edit', 'listing.update', 'listing.close', 'listing.destroy',
            ),
            default => request()->routeIs(Str::beforeLast($route, '.').'.*'),
        };
    }
}
