<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Tabel pengguna (ERD 4.3.1). Dipakai sebagai model login (config/auth.php).
 *
 * Catatan untuk login: Auth::attempt() tetap memakai kunci 'password',
 * contoh: Auth::attempt(['email' => $email, 'password' => $kataSandi]).
 * Laravel mencocokkannya dengan kolom kata_sandi lewat getAuthPassword().
 */
class Pengguna extends Authenticatable
{
    public const STATUS_AKTIF = 'Aktif';
    public const STATUS_DITANGGUHKAN = 'Ditangguhkan';

    /** Panjang maksimal kolom nama (string di migration = 255). */
    public const MAKS_NAMA = 255;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'id_peran',
        'nama',
        'email',
        'kata_sandi',
        'status_akun',
    ];

    protected $hidden = [
        'kata_sandi',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            // Otomatis di-hash (bcrypt) saat diisi, sesuai NFR-02.
            'kata_sandi' => 'hashed',
        ];
    }

    /**
     * Nama kolom kata sandi untuk autentikasi.
     */
    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    /**
     * Kata sandi (hash) untuk autentikasi.
     */
    public function getAuthPassword(): string
    {
        return $this->kata_sandi;
    }

    public static function daftar(array $data, string $namaPeran): self
    {
        return self::create([
            'id_peran' => Peran::where('nama_peran', $namaPeran)->value('id_peran'),
            'nama' => $data['nama'],
            'email' => $data['email'],
            'kata_sandi' => $data['kata_sandi'],
            'status_akun' => self::STATUS_AKTIF,
        ]);
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'id_peran', 'id_peran');
    }

    /** Data usaha, hanya untuk akun berperan Mitra/Donatur. */
    public function mitra(): HasOne
    {
        return $this->hasOne(Mitra::class, 'id_pengguna', 'id_pengguna');
    }

    /** Baca ulang agar profil dan titik pengambilan memakai data usaha terbaru. */
    public function wajibMitra(): Mitra
    {
        $mitra = $this->mitra()->first();
        abort_unless($mitra, 403, 'Akun ini belum punya data usaha mitra.');

        return $mitra;
    }

    /**
     * Akun boleh dipakai login hanya jika berstatus Aktif.
     */
    public function aktif(): bool
    {
        return $this->status_akun === self::STATUS_AKTIF;
    }

    /**
     * Cek peran akun, contoh: $pengguna->punyaPeran(Peran::ADMIN).
     */
    public function punyaPeran(string ...$namaPeran): bool
    {
        return in_array($this->peran?->nama_peran, $namaPeran, true);
    }

    /**
     * PBI-01 (FOOD-9): ubah nama di Profil saya. Hanya kolom nama yang berubah;
     * email, kata sandi, peran, dan status akun tidak pernah diubah dari sini.
     */
    public function ubahNama(string $nama): void
    {
        $this->forceFill(['nama' => trim($nama)])->save();
    }
}
