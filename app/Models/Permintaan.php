<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Permintaan extends Model
{
    public const MENUNGGU   = 'Menunggu';
    public const DISETUJUI  = 'Disetujui';
    public const DITOLAK    = 'Ditolak';
    public const SELESAI    = 'Selesai';
    public const DIBATALKAN = 'Dibatalkan';

    protected $table = 'permintaan';
    protected $primaryKey = 'id_permintaan';
    public $timestamps = false;

    protected $fillable = [
        'id_listing',
        'id_penerima',
        'jumlah_porsi',
        'catatan',
        'status_permintaan',
    ];

    protected $casts = [
        'jumlah_porsi'    => 'integer',
        'waktu_pengajuan' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'id_listing', 'id_listing');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima', 'id_pengguna');
    }

    /**
     * Setujui: status -> Disetujui dan stok listing berkurang (atomik).
     * Mengembalikan teks galat, atau null jika berhasil.
     */
    public function setujui(): ?string
    {
        return DB::transaction(function () {
            $listing = Listing::whereKey($this->id_listing)->lockForUpdate()->firstOrFail();

            if ($galat = $this->kunciDanPastikanMenunggu()) {
                return $galat;
            }
            if ($galat = $this->alasanListingTidakBisaDisetujui($listing)) {
                return $galat;
            }

            $this->kurangiStok($listing);
            $this->update(['status_permintaan' => self::DISETUJUI]);

            return null;
        });
    }

    /** Tolak: status -> Ditolak, stok tidak berubah. Mengembalikan teks galat, atau null jika berhasil. */
    public function tolak(): ?string
    {
        return DB::transaction(function () {
            if ($galat = $this->kunciDanPastikanMenunggu()) {
                return $galat;
            }

            $this->update(['status_permintaan' => self::DITOLAK]);

            return null;
        });
    }

    /**
     * Batalkan oleh Penerima (hanya saat masih Menunggu, jadi stok tidak perlu dikembalikan).
     * Mengembalikan teks galat, atau null jika berhasil.
     */
    public function batalkan(): ?string
    {
        return DB::transaction(function () {
            if ($galat = $this->kunciDanPastikanMenunggu('Permintaan ini sudah diproses dan tidak dapat dibatalkan.')) {
                return $galat;
            }

            $this->update(['status_permintaan' => self::DIBATALKAN]);

            return null;
        });
    }

    /**
     * Selesaikan: status Disetujui -> Selesai (dipanggil saat serah terima Berhasil, PBI-12).
     * Selain Disetujui ditolak. Mengembalikan teks galat, atau null jika berhasil.
     * Aman dipanggil di dalam transaksi pemanggil (transaksi bersarang).
     */
    public function selesaikan(): ?string
    {
        return DB::transaction(function () {
            if ($galat = $this->kunciDanPastikanStatus(
                self::DISETUJUI,
                'Hanya permintaan berstatus Disetujui yang dapat diselesaikan.'
            )) {
                return $galat;
            }

            $this->update(['status_permintaan' => self::SELESAI]);

            return null;
        });
    }

    /**
     * Kunci baris permintaan ini, muat data terkini, lalu pastikan statusnya sesuai harapan.
     * Harus dipanggil di dalam transaksi.
     */
    private function kunciDanPastikanStatus(string $diharapkan, string $galat): ?string
    {
        $terkini = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
        $this->setRawAttributes($terkini->getAttributes(), true);

        return $this->status_permintaan === $diharapkan ? null : $galat;
    }

    private function kunciDanPastikanMenunggu(string $galat = 'Permintaan ini sudah diproses.'): ?string
    {
        return $this->kunciDanPastikanStatus(self::MENUNGGU, $galat);
    }

    private function alasanListingTidakBisaDisetujui(Listing $listing): ?string
    {
        if ($listing->status_listing !== 'Aktif') {
            return 'Listing sudah tidak aktif, permintaan tidak dapat disetujui.';
        }
        if ($listing->batas_kedaluwarsa && Carbon::parse($listing->batas_kedaluwarsa)->isPast()) {
            return 'Listing sudah melewati batas kedaluwarsa.';
        }
        if ((int) $listing->jumlah_porsi < $this->jumlah_porsi) {
            return 'Stok tidak cukup untuk menyetujui permintaan ini.';
        }

        return null;
    }

    private function kurangiStok(Listing $listing): void
    {
        $sisa = (int) $listing->jumlah_porsi - $this->jumlah_porsi;

        // Stok habis -> listing ditandai Habis (satu query, dalam transaksi yang sama).
        $listing->decrement(
            'jumlah_porsi',
            $this->jumlah_porsi,
            $sisa <= 0 ? ['status_listing' => 'Habis'] : []
        );
    }
}