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
            'nama_kampanye.required' => ':attribute wajib diisi.',
            'nama_kampanye.max' => ':attribute maksimal :max karakter.',
            'deskripsi.required' => ':attribute wajib diisi.',
            'lokasi.required' => ':attribute wajib diisi.',
            'lokasi.max' => ':attribute maksimal :max karakter.',
            'tanggal_mulai.required' => ':attribute wajib diisi.',
            'tanggal_mulai.date' => ':attribute tidak valid.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.required' => ':attribute wajib diisi.',
            'tanggal_selesai.date' => ':attribute tidak valid.',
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
            'judul.required' => ':attribute wajib diisi.',
            'judul.max' => ':attribute maksimal :max karakter.',
            'isi.required' => 'Isi artikel wajib diisi sebelum diterbitkan.',
            'gambar.image' => 'Berkas harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG atau PNG.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
        ],
    ],
];