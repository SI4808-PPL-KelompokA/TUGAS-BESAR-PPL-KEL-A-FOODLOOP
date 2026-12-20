<?php

namespace App\Http\Requests\AkunMitra;

use App\Models\Mitra;
use App\Models\Peran;
use App\Services\DokumenVerifikasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DaftarRequest extends FormRequest
{
    private const PILIHAN_PERAN = [
        'penerima' => Peran::PENERIMA,
        'relawan' => Peran::RELAWAN,
    ];

    private function untukMitra(): bool
    {
        return $this->routeIs('register.mitra.simpan');
    }

    public function rules(): array
    {
        $akun = [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('pengguna', 'email')],
            'kata_sandi' => ['required', 'string', 'min:8', 'max:72'],
            'setuju' => ['accepted'],
        ];

        if ($this->untukMitra()) {
            return [...Mitra::aturanDataUsaha(), ...$akun, ...DokumenVerifikasi::aturanDokumen()];
        }

        return [...$akun, 'peran' => ['required', Rule::in(array_keys(self::PILIHAN_PERAN))]];
    }

    public function messages(): array
    {
        $pesan = __('akun_mitra.akun', [], 'id');

        if ($this->untukMitra()) {
            $pesan['nama.required'] = 'Nama penanggung jawab wajib diisi.';

            return [...$pesan, ...Mitra::pesanDataUsaha(), ...DokumenVerifikasi::pesanDokumen()];
        }

        return $pesan;
    }

    /** Hanya route pendaftaran mitra boleh memberi peran Mitra/Donatur. */
    public function namaPeran(): string
    {
        return $this->untukMitra()
            ? Peran::MITRA
            : self::PILIHAN_PERAN[$this->validated('peran')];
    }
}
