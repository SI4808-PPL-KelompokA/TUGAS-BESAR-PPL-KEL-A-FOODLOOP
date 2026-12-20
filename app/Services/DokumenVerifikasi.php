<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Berkas privat untuk pendaftaran dan pengajuan ulang mitra. */
class DokumenVerifikasi
{
    public const DISK = 'local';

    /** Aturan dokumen bukti verifikasi (PDF/JPG/PNG, maks. 5 MB). */
    public static function aturanDokumen(bool $wajib = true): array
    {
        return ['bukti_pendukung' => [$wajib ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']];
    }

    public static function pesanDokumen(): array
    {
        return [
            'bukti_pendukung.required' => 'Unggah dokumen verifikasi (NIB atau KTP penanggung jawab).',
            'bukti_pendukung.file' => 'Dokumen gagal diunggah. Coba pilih ulang berkasnya.',
            'bukti_pendukung.uploaded' => 'Dokumen gagal diunggah. Pastikan ukurannya maksimal 5 MB.',
            'bukti_pendukung.mimes' => 'Dokumen harus berformat PDF, JPG, atau PNG.',
            'bukti_pendukung.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }

    /** Hapus hanya unggahan baru jika penyimpanan pengajuan gagal. */
    public static function denganBerkas(?UploadedFile $unggahan, ?string $sebelumnya, callable $simpan): mixed
    {
        if (! $unggahan) {
            if (! $sebelumnya) {
                throw ValidationException::withMessages([
                    'bukti_pendukung' => self::pesanDokumen()['bukti_pendukung.required'],
                ]);
            }

            return $simpan($sebelumnya);
        }

        $lokasi = $unggahan->store('verifikasi_mitra', self::DISK);

        if (! $lokasi) {
            throw ValidationException::withMessages(['bukti_pendukung' => 'Dokumen gagal disimpan. Coba unggah ulang.']);
        }

        try {
            return $simpan($lokasi);
        } catch (Throwable $galat) {
            Storage::disk(self::DISK)->delete($lokasi);

            throw $galat;
        }
    }
}
