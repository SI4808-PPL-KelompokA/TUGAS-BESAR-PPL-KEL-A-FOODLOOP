<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;

class SimpanJadwalSurplusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hari' => [
                'required',
                'string',
                Rule::in([
                    'Senin',
                    'Selasa',
                    'Rabu',
                    'Kamis',
                    'Jumat',
                    'Sabtu',
                    'Minggu',
                ]),
            ],
            'jam' => [
                'required',
                'date_format:H:i',
            ],
            'estimasi_porsi' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    public function messages(): array
    {
        return Lang::get(
            'listing.jadwal_surplus.messages',
            [],
            'id'
        );
    }

    public function attributes(): array
    {
        return Lang::get(
            'listing.jadwal_surplus.attributes',
            [],
            'id'
        );
    }
}
