<?php

namespace App\Http\Requests\ModerasiKualitas;

use App\Models\LaporanMasalah;
use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanLaporanMasalahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $jenisObjek = $this->input('jenis_objek');

        return [
            'jenis_objek' => [
                'required',
                'string',
                Rule::in([
                    LaporanMasalah::OBJEK_LISTING,
                    LaporanMasalah::OBJEK_AKUN,
                    LaporanMasalah::OBJEK_POSTINGAN_SHARING,
                ]),
            ],

            'id_objek' => $this->aturanIdObjek($jenisObjek),

            'kategori_masalah' => [
                'required',
                Rule::in([
                    'Kedaluwarsa',
                    'Tidak sesuai',
                    'Spam',
                ]),
            ],

            'deskripsi_masalah' => [
                Rule::prohibitedIf(
                    fn () => $jenisObjek === LaporanMasalah::OBJEK_POSTINGAN_SHARING
                ),
                'nullable',
                'string',
            ],

            'bukti_foto' => [
                Rule::requiredIf(
                    fn () => $jenisObjek === LaporanMasalah::OBJEK_POSTINGAN_SHARING
                ),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    private function aturanIdObjek($jenisObjek): array
    {
        $aturanIdObjek = [
            'bail',
            'required',
            'integer',
            'min:1',
        ];

        // Pastikan objek yang dilaporkan benar-benar ada.
        $tabelObjek = [
            LaporanMasalah::OBJEK_LISTING => ['listing', 'id_listing'],
            LaporanMasalah::OBJEK_AKUN => ['pengguna', 'id_pengguna'],
            LaporanMasalah::OBJEK_POSTINGAN_SHARING => [
                'postingan_sharing',
                'id_postingan_sharing',
            ],
        ][$jenisObjek] ?? null;

        if ($tabelObjek !== null) {
            $aturanIdObjek[] = Rule::exists(...$tabelObjek);
        }

        if ($jenisObjek === LaporanMasalah::OBJEK_LISTING) {
            $aturanIdObjek[] = $this->validasiKepemilikanListing();
        }

        return $aturanIdObjek;
    }

    private function validasiKepemilikanListing(): \Closure
    {
        // Pengguna tidak dapat melaporkan listing miliknya sendiri.
        return function ($attribute, $value, $fail) {
            $milikSendiri = Listing::query()
                ->whereKey($value)
                ->whereHas('mitra', function ($query) {
                    $query->where(
                        'id_pengguna',
                        $this->user()->id_pengguna
                    );
                })
                ->exists();

            if ($milikSendiri) {
                $fail('Anda tidak dapat melaporkan listing milik sendiri.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'jenis_objek.required' => 'Jenis objek wajib dipilih.',
            'jenis_objek.in' => 'Jenis objek tidak valid.',
            'id_objek.required' => 'ID objek wajib diisi.',
            'id_objek.integer' => 'ID objek harus berupa angka.',
            'id_objek.exists' => ($this->input('jenis_objek') ?: 'Objek').' yang dilaporkan tidak ditemukan.',
            'kategori_masalah.required' => 'Kategori masalah wajib dipilih.',
            'kategori_masalah.in' => 'Kategori masalah tidak valid.',
            'deskripsi_masalah.prohibited' => 'Deskripsi tidak perlu diisi untuk laporan postingan sharing.',
            'bukti_foto.required' => 'Bukti foto wajib diunggah untuk laporan postingan sharing.',
            'bukti_foto.file' => 'Bukti foto harus berupa file.',
            'bukti_foto.mimes' => 'Bukti foto harus berformat JPG, JPEG, atau PNG.',
            'bukti_foto.max' => 'Ukuran bukti foto maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_objek' => 'jenis objek',
            'id_objek' => 'ID objek',
            'kategori_masalah' => 'kategori masalah',
            'deskripsi_masalah' => 'deskripsi masalah',
            'bukti_foto' => 'bukti foto',
        ];
    }
}
