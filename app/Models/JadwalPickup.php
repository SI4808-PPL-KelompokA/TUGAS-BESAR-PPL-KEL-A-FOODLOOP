<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPickup extends Model
{
    // Beri tahu Laravel nama tabel yang benar
    protected $table = 'jadwal_pickup';

    // Beri tahu Laravel kolom apa saja yang boleh diisi dari form
    protected $fillable = [
        'waktu_pickup',  // Kita hanya izinkan ini
        'id_titik',
        'status_pickup'
    ];
}