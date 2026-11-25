<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}