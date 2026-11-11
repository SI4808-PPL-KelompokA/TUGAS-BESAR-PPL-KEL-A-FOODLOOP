<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tabel mitra (ERD 4.3.1). Satu akun pengguna berperan Mitra/Donatur punya satu data mitra.
 *
 * Kolom alamat menyimpan alamat lengkap beserta kota dan kode pos (sesuai ERD),
 * dengan format tetap "<alamat jalan>, <kota>, <kode pos>". Untuk membaca bagiannya:
 *   $mitra->alamat_jalan, $mitra->kota, $mitra->kode_pos
 * Untuk menyimpan: 'alamat' => Mitra::gabungAlamat($jalan, $kota, $kodePos)
 */
class Mitra extends Model
{
    public const STATUS_MENUNGGU = 'Menunggu verifikasi';
    public const STATUS_TERVERIFIKASI = 'Terverifikasi';
    public const STATUS_DITOLAK = 'Ditolak';
    public const STATUS_DITANGGUHKAN = 'Ditangguhkan';

    /** Jenis mitra sesuai ERD 4.3.1 (kolom jenis_mitra). */
    public const JENIS = ['Kantin', 'Restoran', 'Toko roti', 'Katering', 'Panitia acara'];

    protected $table = 'mitra';

    protected $primaryKey = 'id_mitra';

    protected $fillable = [
        'id_pengguna',
        'nama_mitra',
        'jenis_mitra',
        'alamat',
        'status_mitra',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiMitra::class, 'id_mitra', 'id_mitra');
    }

    /** Titik pengambilan milik mitra (PBI-03). */
    public function titikPengambilan(): HasMany
    {
        return $this->hasMany(TitikPengambilan::class, 'id_mitra', 'id_mitra');
    }

    /** Pengajuan verifikasi paling baru. */
    public function verifikasiTerakhir(): HasOne
    {
        return $this->hasOne(VerifikasiMitra::class, 'id_mitra', 'id_mitra')->latestOfMany('id_verifikasi');
    }

    /** Diagram kelas: cekTerverifikasi(). Hanya mitra Terverifikasi yang boleh membuat listing. */
    public function terverifikasi(): bool
    {
        return $this->status_mitra === self::STATUS_TERVERIFIKASI;
    }

    public static function gabungAlamat(string $jalan, string $kota, string $kodePos): string
    {
        return trim($jalan).', '.trim($kota).', '.trim($kodePos);
    }

    /**
     * Pecah kolom alamat menjadi [jalan, kota, kode pos], dibaca dari kanan
     * karena alamat jalan boleh berisi koma.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function pecahAlamat(): array
    {
        $bagian = explode(', ', (string) $this->alamat);

        if (count($bagian) < 3) {
            return [(string) $this->alamat, '', ''];
        }

        $kodePos = array_pop($bagian);
        $kota = array_pop($bagian);

        return [implode(', ', $bagian), $kota, $kodePos];
    }

    public function getAlamatJalanAttribute(): string
    {
        return $this->pecahAlamat()[0];
    }

    public function getKotaAttribute(): string
    {
        return $this->pecahAlamat()[1];
    }

    public function getKodePosAttribute(): string
    {
        return $this->pecahAlamat()[2];
    }
}
