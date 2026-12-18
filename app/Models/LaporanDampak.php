<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/**
 * Laporan dampak pribadi (PBI-18). Kelas kontrol tanpa tabel: nilainya dihitung
 * setiap kali dibuka dari permintaan berstatus Selesai (sesuai ERD 4.3.6).
 */
class LaporanDampak
{
    // Estimasi berat rata-rata per porsi, dalam kg (ASUMSI, sampai kelompok sepakat)
    public const BERAT_PER_PORSI_KG = 0.3;

    public function __construct(
        public int $idPengguna,
        public int $totalPorsi,
        public float $estimasiBerat,
        public string $sumber,
    ) {
    }

    public static function hitungDampak(Pengguna $pengguna): self
    {
        $porsi = 0;

        if ($pengguna->punyaPeran(Peran::PENERIMA)) {
            $sumber = 'permintaan Anda yang berstatus Selesai';
            $porsi = (int) DB::table('permintaan')
                ->where('id_penerima', $pengguna->id_pengguna)
                ->where('status_permintaan', 'Selesai')
                ->sum('jumlah_porsi');
        } elseif ($pengguna->punyaPeran(Peran::MITRA)) {
            $sumber = 'permintaan atas listing Anda yang berstatus Sudah Done';
            $idMitra = $pengguna->mitra?->id_mitra;

            if ($idMitra) {
                $porsi = (int) DB::table('permintaan')
                    ->join('listing', 'listing.id_listing', '=', 'permintaan.id_listing')
                    ->where('listing.id_mitra', $idMitra)
                    ->where('permintaan.status_permintaan', 'Selesai')
                    ->sum('permintaan.jumlah_porsi');
            }
        } elseif ($pengguna->punyaPeran(Peran::RELAWAN)) {
    $sumber = 'pengantaran Anda yang berstatus Selesai';
    $porsi = (int) DB::table('tugas_pengantaran')
        ->join('jadwal_pickup', 'jadwal_pickup.id_jadwal_pickup', '=', 'tugas_pengantaran.id_jadwal_pickup')
        ->join('permintaan', 'permintaan.id_permintaan', '=', 'jadwal_pickup.id_permintaan')
        ->where('tugas_pengantaran.id_relawan', $pengguna->id_pengguna)
        ->where('tugas_pengantaran.status_pengantaran', 'Selesai')
        ->sum('permintaan.jumlah_porsi');
        } else {
            $sumber = 'transaksi akun ini (akun Admin tidak memiliki transaksi)';
        }

        return new self(
            $pengguna->id_pengguna,
            $porsi,
            round($porsi * self::BERAT_PER_PORSI_KG, 1),
            $sumber,
        );
    }

    public function kosong(): bool
    {
        return $this->totalPorsi === 0;
    }

    public function beratTampil(): string
    {
        return number_format($this->estimasiBerat, 1, ',', '.');
    }
}