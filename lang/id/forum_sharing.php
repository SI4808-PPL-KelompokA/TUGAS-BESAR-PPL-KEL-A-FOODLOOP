<?php

return [
    'postingan' => [
        'required' => 'Kolom ini wajib diisi.',
        'foto_makanan.mimes' => 'Format foto harus JPG atau PNG.',
        'foto_makanan.max' => 'Ukuran foto maksimal 5 MB.',
        'foto_makanan.uploaded' => 'Foto gagal diunggah. Pastikan ukuran maksimal 5 MB.',
        'foto_makanan.file' => 'Berkas foto tidak valid.',
        'jumlah_porsi.integer' => 'Jumlah porsi harus bilangan bulat lebih dari 0.',
        'jumlah_porsi.min' => 'Jumlah porsi harus bilangan bulat lebih dari 0.',
        'batas_waktu.date' => 'Format batas waktu tidak valid.',
        'batas_waktu.after' => 'Batas waktu harus setelah waktu sekarang.',
        'nama_makanan.max' => 'Nama makanan maksimal 150 karakter.',
        'lokasi_pengambilan.max' => 'Lokasi pengambilan maksimal 255 karakter.',
    ],
    'klaim' => [
        'jumlah_porsi.required' => 'Jumlah porsi wajib diisi.',
        'jumlah_porsi.integer' => 'Jumlah porsi harus berupa angka.',
        'jumlah_porsi.min' => 'Jumlah porsi minimal 1.',
    ],
    'komentar' => [
        'isi_komentar.required' => 'Komentar tidak boleh kosong.',
        'isi_komentar.max' => 'Komentar maksimal 1000 karakter.',
    ],
];
