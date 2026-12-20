<?php

namespace App\Http\Requests\EdukasiDampak;

use App\Models\Artikel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanArtikelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware auth + peran:Admin di route
    }

    public function rules(): array
    {
        // Isi wajib saat diterbitkan, atau saat mengubah artikel yang sudah Terbit (ASUMSI)
        $artikel = $this->route('artikel');
        $perluIsi = $this->input('aksi') === 'terbit'
            || ($artikel && $artikel->status_artikel === Artikel::TERBIT);

        return [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => [Rule::requiredIf($perluIsi), 'nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return trans('edukasi_dampak.artikel.pesan');
    }

    public function attributes(): array
    {
        return trans('edukasi_dampak.artikel.atribut');
    }
}