<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel verifikasi_mitra (ERD 4.3.1): riwayat pengajuan verifikasi mitra.
 * keputusan, alasan, id_admin, dan tanggal_keputusan kosong selama Menunggu verifikasi.
 * bukti_pendukung = lokasi berkas di disk privat 'local' (storage/app/private),
 * hanya boleh dibuka Admin (NFR-03).
 */
class VerifikasiMitra extends Model
{
    protected $table = 'verifikasi_mitra';

    protected $primaryKey = 'id_verifikasi';

    protected $fillable = [
        'id_mitra',
        'bukti_pendukung',
        'tanggal_pengajuan',
        'keputusan',
        'alasan',
        'id_admin',
        'tanggal_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_keputusan' => 'datetime',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }
}
