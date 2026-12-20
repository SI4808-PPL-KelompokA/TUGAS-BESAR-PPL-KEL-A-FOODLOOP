<?php

namespace App\Http\Requests\EdukasiDampak;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKampanyeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware auth + peran:Admin di route
    }

    public function rules(): array
    {
        // Tanggal mulai tidak boleh lampau hanya saat membuat (POST), bukan saat mengubah (PUT)
        $baru = $this->isMethod('post');

        return [
            'nama_kampanye' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'lokasi' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => array_filter(['required', 'date', $baru ? 'after_or_equal:today' : null]),
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function messages(): array
    {
        // Locale 'id' ditulis eksplisit, sama seperti modul 1 (APP_LOCALE bawaan 'en')
        return __('edukasi_dampak.kampanye.pesan', [], 'id');
    }

    public function attributes(): array
    {
        return __('edukasi_dampak.kampanye.atribut', [], 'id');
    }
}
