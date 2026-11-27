<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengikutMitra extends Model
{
    protected $table = 'pengikut_mitra';
    protected $primaryKey = 'id_pengikut';
    public $timestamps = false;

    protected $fillable = [
        'id_penerima',
        'id_mitra',
    ];

    protected $casts = [
        'waktu_mengikuti' => 'datetime',
    ];

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima', 'id_pengguna');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    /**
     * ID pengguna (Penerima) yang mengikuti sebuah Mitra.
     * Dipakai modul Listing saat Donatur membuat listing baru, untuk mengirim notifikasi.
     *
     * @return int[]
     */
    public static function idPenerimaPengikut(int $idMitra): array
    {
        return static::where('id_mitra', $idMitra)
            ->pluck('id_penerima')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
