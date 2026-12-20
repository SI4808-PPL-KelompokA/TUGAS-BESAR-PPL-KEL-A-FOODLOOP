<?php

return [
    'akun' => [
        'nama.required' => 'Nama wajib diisi.',
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
        'kata_sandi.required' => 'Kata sandi wajib diisi.',
        'kata_sandi.min' => 'Kata sandi minimal :min karakter.',
        'peran.required' => 'Pilih daftar sebagai Penerima atau Relawan.',
        'peran.in' => 'Pilih daftar sebagai Penerima atau Relawan.',
        'setuju.accepted' => 'Kamu perlu menyetujui syarat dan ketentuan.',
    ],
    'usaha' => [
        'nama_mitra.required' => 'Nama usaha wajib diisi.',
        'nama_mitra.max' => 'Nama usaha maksimal :max karakter.',
        'jenis_mitra.required' => 'Pilih jenis mitra.',
        'jenis_mitra.in' => 'Pilih jenis mitra dari daftar.',
        'alamat_jalan.required' => 'Alamat lengkap wajib diisi.',
        'alamat_jalan.max' => 'Alamat lengkap maksimal :max karakter.',
        'kota.required' => 'Kota wajib diisi.',
        'kota.not_regex' => 'Tulis nama kota saja, tanpa koma.',
        'kode_pos.required' => 'Kode pos wajib diisi.',
        'kode_pos.digits' => 'Kode pos harus :digits angka.',
    ],
    'titik' => [
        'required' => ':Attribute wajib diisi.',
        'max' => ':Attribute maksimal :max karakter.',
        'nama_titik.unique' => 'Kamu sudah punya titik dengan nama ini.',
        'latitude.numeric' => 'Latitude harus berupa angka, mis. -6.8915.',
        'longitude.numeric' => 'Longitude harus berupa angka, mis. 107.6107.',
        'between' => ':Attribute harus di antara :min dan :max.',
    ],
];
