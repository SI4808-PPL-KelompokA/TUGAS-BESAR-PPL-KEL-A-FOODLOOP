<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasPengantaran extends Model
{
    protected $table = 'tugas_pengantaran';

    protected $primaryKey = 'id_tugas';

    protected $fillable = [
        'id_jadwal_pickup',
        'id_relawan',
        'status_pengantaran',
    ];

    public function jadwalPickup(): BelongsTo
    {
        return $this->belongsTo(JadwalPickup::class, 'id_jadwal_pickup', 'id_jadwal_pickup');
    }

    public function relawan(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_relawan', 'id_pengguna');
    }
}