<?php

return [
    'kampanye' => [
        'atribut' => [
            'nama_kampanye' => 'Nama kampanye',
            'deskripsi' => 'Deskripsi',
            'lokasi' => 'Lokasi',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
        ],
        'pesan' => [
            'nama_kampanye.required' => ':Attribute wajib diisi.',
            'nama_kampanye.max' => ':Attribute maksimal :max karakter.',
            'deskripsi.required' => ':Attribute wajib diisi.',
            'lokasi.required' => ':Attribute wajib diisi.',
            'lokasi.max' => ':Attribute maksimal :max karakter.',
            'tanggal_mulai.required' => ':Attribute wajib diisi.',
            'tanggal_mulai.date' => ':Attribute tidak valid.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.required' => ':Attribute wajib diisi.',
            'tanggal_selesai.date' => ':Attribute tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ],
    ],

    'artikel' => [
        'atribut' => [
            'judul' => 'Judul',
            'isi' => 'Isi artikel',
            'gambar' => 'Gambar',
        ],
        'pesan' => [
            'judul.required' => ':Attribute wajib diisi.',
            'judul.max' => ':Attribute maksimal :max karakter.',
            'isi.required' => 'Isi artikel wajib diisi sebelum diterbitkan.',
            'gambar.image' => 'Berkas harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG atau PNG.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
        ],
    ],
];
