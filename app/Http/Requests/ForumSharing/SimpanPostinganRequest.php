<?php

namespace App\Http\Requests\ForumSharing;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPostinganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan dicek di controller
    }

    public function rules(): array
    {
        return [
            // Wajib saat buat (POST); opsional saat ubah (PUT), foto lama dipertahankan.
            'foto_makanan' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'file', 'mimes:jpg,jpeg,png', 'max:5120',
            ],
            'nama_makanan' => ['required', 'string', 'max:150'],
            'jumlah_porsi' => ['required', 'integer', 'min:1'],
            'lokasi_pengambilan' => ['required', 'string', 'max:255'],
            'batas_waktu' => ['required', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return __('forum_sharing.postingan', [], 'id');
    }
}
