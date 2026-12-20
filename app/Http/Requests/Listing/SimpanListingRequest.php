<?php

namespace App\Http\Requests\Listing;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;

class SimpanListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mitra = $this->user()->mitra()->first();

        $ubah = $this->route('listing') !== null;

        return [
            'nama_makanan' => [
                'required',
                'string',
                'max:100',
            ],
            'foto' => [
                $ubah ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
            'jumlah_porsi' => [
                'required',
                'integer',
                $ubah ? 'min:0' : 'min:1',
                'max:100000',
            ],
            'tipe_listing' => [
                'required',
                Rule::in(Listing::TIPE),
            ],
            'harga' => [
                Rule::requiredIf(
                    fn () => $this->input('tipe_listing') === Listing::TIPE_DISKON
                ),
                'nullable',
                'numeric',
                'min:1',
                'max:100000000',
            ],
            'batas_kedaluwarsa' => [
                'required',
                'date',
                'after:now',
            ],
            'id_kategori_makanan' => [
                'required',
                Rule::exists('kategori_makanan', 'id_kategori_makanan'),
            ],
            'id_titik' => [
                'required',
                Rule::exists('titik_pengambilan', 'id_titik')
                    ->where('id_mitra', $mitra?->id_mitra),
            ],
        ];
    }

    public function messages(): array
    {
        return Lang::get(
            'listing.listing.messages',
            [],
            'id'
        );
    }

    public function attributes(): array
    {
        return Lang::get(
            'listing.listing.attributes',
            [],
            'id'
        );
    }
}
