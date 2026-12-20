<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PostinganSharing extends Model
{
    public const STATUS_AKTIF = 'Aktif';
    public const STATUS_HABIS = 'Habis';
    public const STATUS_DITUTUP = 'Ditutup';
    public const STATUS_KEDALUWARSA = 'Kedaluwarsa';
    public const STATUS_DITANGGUHKAN = 'Ditangguhkan';

    // ERD hanya punya waktu_dibuat, tidak ada updated_at.
    public const CREATED_AT = 'waktu_dibuat';
    public const UPDATED_AT = null;

    protected $table = 'postingan_sharing';
    protected $primaryKey = 'id_postingan_sharing';

    protected $fillable = [
        'id_pengunggah',
        'nama_makanan',
        'foto_makanan',
        'sisa_porsi',
        'lokasi_pengambilan',
        'batas_waktu',
        'status_postingan',
    ];

    protected $casts = [
        'batas_waktu' => 'datetime',
        'waktu_dibuat' => 'datetime',
    ];

    public function pengunggah()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengunggah', 'id_pengguna');
    }

    public function dimilikiOleh($idPengguna): bool
    {
        return (int) $this->id_pengunggah === (int) $idPengguna;
    }

    public function berstatusAktif(): bool
    {
        return $this->status_postingan === self::STATUS_AKTIF;
    }

    /** URL foto, atau null kalau berkas belum ada (mis. data seeder). */
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->foto_makanan && Storage::disk('public')->exists($this->foto_makanan)) {
            return asset('storage/' . $this->foto_makanan);
        }

        return null;
    }

        public function klaimPorsi(): HasMany
    {
        return $this->hasMany(
            KlaimPorsi::class,
            'id_postingan_sharing',
            'id_postingan_sharing'
        );
    }

    public function komentar(): HasMany
    {
        return $this->hasMany(
            Komentar::class,
            'id_postingan_sharing',
            'id_postingan_sharing'
        );
    }

    /** Alasan penolakan jika pengguna belum dapat mengklaim porsi pada postingan ini. */
    public function alasanTidakBisaDiklaim(?int $idPengguna, int $jumlahPorsi): ?string
    {
        if ($this->dimilikiOleh($idPengguna)) {
            return 'Anda tidak dapat mengklaim postingan sendiri.';
        }
        if (! $this->berstatusAktif()) {
            return 'Postingan ini sudah tidak aktif.';
        }
        if ($this->batas_waktu->lessThanOrEqualTo(now())) {
            return 'Batas waktu pengambilan makanan sudah berakhir.';
        }
        if ($this->sisa_porsi < 1) {
            return 'Porsi makanan sudah habis.';
        }
        if ($jumlahPorsi > $this->sisa_porsi) {
            return 'Jumlah klaim melebihi sisa porsi yang tersedia.';
        }

        return null;
    }

    /** Alasan penolakan saat pemilik mencoba menyetujui klaim. */
    public function alasanTidakBisaSetujuiKlaim(int $jumlahPorsi): ?string
    {
        if ($this->batas_waktu->lessThanOrEqualTo(now())) {
            return 'Batas waktu pengambilan makanan sudah berakhir.';
        }
        if (! $this->berstatusAktif()) {
            return 'Postingan sudah tidak aktif.';
        }
        if ($jumlahPorsi > $this->sisa_porsi) {
            return 'Sisa porsi tidak mencukupi untuk menyetujui klaim ini.';
        }

        return null;
    }

    /** Kurangi sisa porsi setelah klaim disetujui; tandai Habis jika mencapai nol. */
    public function kurangiSisaPorsi(int $jumlah): void
    {
        $sisaPorsi = $this->sisa_porsi - $jumlah;

        $this->update([
            'sisa_porsi' => $sisaPorsi,
            'status_postingan' => (int) $sisaPorsi === 0
                ? self::STATUS_HABIS
                : $this->status_postingan,
        ]);
    }

    /** Pemilik atau pengklaim yang masih menunggu pada postingan aktif atau sudah disetujui dapat berkoordinasi lewat komentar. */
    public function bolehDikomentariOleh(?int $idPengguna): bool
    {
        if ($this->dimilikiOleh($idPengguna)) {
            return true;
        }

        return $this->klaimPorsi()
            ->where('id_pengklaim', $idPengguna)
            ->whereIn('status_klaim', $this->berstatusAktif() && $this->batas_waktu->isFuture()
                ? [KlaimPorsi::STATUS_MENUNGGU, KlaimPorsi::STATUS_DISETUJUI]
                : [KlaimPorsi::STATUS_DISETUJUI])
            ->exists();
    }

    public function perbaruiData(array $data, ?UploadedFile $fotoBaru = null): void
    {
        $this->fill([
            'nama_makanan' => $data['nama_makanan'],
            'sisa_porsi' => $data['jumlah_porsi'],
            'lokasi_pengambilan' => $data['lokasi_pengambilan'],
            'batas_waktu' => $data['batas_waktu'],
        ]);

        if ($fotoBaru) {
            Storage::disk('public')->delete($this->foto_makanan);
            $this->foto_makanan = $fotoBaru->store('postingan_sharing', 'public');
        }

        $this->save();
    }

    public function punyaKlaimDisetujui(): bool
    {
        return Schema::hasTable('klaim_porsi')
            && $this->klaimPorsi()
                ->where('status_klaim', KlaimPorsi::STATUS_DISETUJUI)
                ->exists();
    }

    public function hapusBesertaRelasi(): void
    {
        DB::transaction(function () {
            if (Schema::hasTable('komentar')) {
                $this->komentar()->delete();
            }
            if (Schema::hasTable('klaim_porsi')) {
                $this->klaimPorsi()->delete();
            }
            $this->delete();
        });

        Storage::disk('public')->delete($this->foto_makanan);
    }
}
