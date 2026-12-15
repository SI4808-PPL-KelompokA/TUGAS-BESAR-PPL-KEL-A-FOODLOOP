<?php

namespace App\Http\Requests\AkunMitra;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah dan ubah titik pengambilan (use case 4.1.3, FR-03).
 * Wajib: nama titik, alamat, latitude, longitude. Patokan opsional.
 */
class SimpanTitikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga route (auth + peran:Mitra/Donatur) dan controller (kepemilikan)
    }

    /** Terima koma desimal ("-6,8915") dan rapikan spasi sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $rapikan = fn ($nilai) => is_string($nilai) ? str_replace(',', '.', trim($nilai)) : $nilai;

        $this->merge([
            'nama_titik' => is_string($this->nama_titik) ? trim($this->nama_titik) : $this->nama_titik,
            'latitude' => $rapikan($this->latitude),
            'longitude' => $rapikan($this->longitude),
        ]);
    }

    public function rules(): array
    {
        $idMitra = $this->user()->mitra?->id_mitra;
        $titik = $this->route('titik');

        return [
            'nama_titik' => [
                'required', 'string', 'max:100',
                Rule::unique('titik_pengambilan', 'nama_titik')
                    ->where('id_mitra', $idMitra)
                    ->ignore($titik?->id_titik, 'id_titik'),
            ],
            'alamat' => ['required', 'string', 'max:255'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'latitude' => $this->aturanKoordinat(90),
            'longitude' => $this->aturanKoordinat(180),
        ];
    }

    private function aturanKoordinat(int $batas): array
    {
        return ['required', 'numeric', "between:-{$batas},{$batas}"];
    }

    public function messages(): array
    {
        return __('akun_mitra.titik', [], 'id');
    }
}
