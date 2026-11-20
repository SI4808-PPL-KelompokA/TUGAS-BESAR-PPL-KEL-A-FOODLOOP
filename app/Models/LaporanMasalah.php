<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanMasalah extends Model
{
    public const OBJEK_LISTING = 'Listing';
    public const OBJEK_AKUN = 'Akun';
    public const OBJEK_POSTINGAN_SHARING = 'Postingan sharing';

    protected $table = 'laporan_masalah';

    protected $primaryKey = 'id_laporan_masalah';

    public $timestamps = false;

    protected $fillable = [
        'id_pelapor',
        'jenis_objek',
        'id_objek',
        'kategori_masalah',
        'deskripsi_masalah',
        'bukti_foto',
        'status_laporan',
        'waktu_laporan',
    ];

    protected $casts = [
        'id_pelapor' => 'integer',
        'id_objek' => 'integer',
        'waktu_laporan' => 'datetime',
    ];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(
            Pengguna::class,
            'id_pelapor',
            'id_pengguna'
        );
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(
            TindakLanjut::class,
            'id_laporan_masalah',
            'id_laporan_masalah'
        );
    }
}
