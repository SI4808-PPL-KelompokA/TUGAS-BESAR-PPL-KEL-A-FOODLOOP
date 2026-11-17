<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KonfirmasiSerahTerima extends Model
{
    use HasFactory;

    // Menyesuaikan nama tabel di database
    protected $table = 'konfirmasi_serah_terima';

    // Menyesuaikan Primary Key
    protected $primaryKey = 'id_konfirmasi';

    // Kolom yang diizinkan untuk diisi
    protected $fillable = [
        'id_jadwal_pickup',
        'kode_pickup',
        'status_serah_terima',
    ];

    // Relasi balik ke JadwalPickup (Opsional tapi bagus untuk relasi Eloquent)
    public function jadwalPickup()
    {
        return $this->belongsTo(JadwalPickup::class, 'id_jadwal_pickup', 'id_jadwal_pickup');
    }
}