<?php

namespace App\Http\Resources\PencarianPermintaan;

use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Bentuk data satu listing untuk popup dan panel samping peta sebaran (PBI-09).
 * Membutuhkan relasi kategori dan mitra sudah dimuat (eager load).
 */
class ListingPetaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_listing'   => $this->resource->getKey(),
            'nama_makanan' => $this->nama_makanan ?? ($this->kategori?->nama_kategori ?? 'Makanan'),
            'kategori'     => $this->kategori?->nama_kategori,
            'tipe'         => $this->tipe_listing,
            'harga'        => $this->harga ? (int) $this->harga : null,
            'sisa_porsi'   => (int) $this->jumlah_porsi,
            'batas_ambil'  => $this->batas_kedaluwarsa
                ? Waktu::lengkap(Carbon::parse($this->batas_kedaluwarsa))
                : null,
            'mitra'        => $this->mitra?->nama_mitra,
            'url_ajukan'   => route('permintaan.create', $this->resource),
            'url_profil'   => $this->id_mitra ? route('mitra.profil', $this->id_mitra) : null,
        ];
    }
}