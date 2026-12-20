<?php

return [
    'jadwal_surplus' => [
        'messages' => [
            'required' => ':Attribute wajib diisi.',
            'hari.in' => 'Pilih hari yang valid.',
            'jam.date_format' => 'Format jam tidak valid.',
            'estimasi_porsi.integer' => 'Estimasi porsi harus berupa bilangan bulat.',
            'estimasi_porsi.min' => 'Estimasi porsi minimal 1.',
        ],
        'attributes' => [
            'hari' => 'hari surplus',
            'jam' => 'jam surplus',
            'estimasi_porsi' => 'estimasi porsi',
        ],
    ],

    'listing' => [
        'messages' => [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'numeric' => ':Attribute harus berupa angka.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'nama_makanan.required' => 'Nama makanan wajib diisi.',
            'foto.required' => 'Foto makanan wajib diunggah.',
            'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'jumlah_porsi.min' => 'Jumlah porsi minimal :min.',
            'jumlah_porsi.max' => 'Jumlah porsi maksimal :max.',
            'tipe_listing.in' => 'Pilih tipe listing: Gratis atau Diskon.',
            'harga.required' => 'Harga wajib diisi untuk tipe Diskon.',
            'harga.min' => 'Harga minimal Rp 1.',
            'batas_kedaluwarsa.date' => 'Format batas kedaluwarsa tidak valid.',
            'batas_kedaluwarsa.after' => 'Batas kedaluwarsa harus setelah waktu sekarang.',
            'id_kategori_makanan.required' => 'Pilih kategori makanan.',
            'id_kategori_makanan.exists' => 'Kategori makanan tidak valid.',
            'id_titik.required' => 'Pilih titik pengambilan.',
            'id_titik.exists' => 'Titik pengambilan tidak valid.',
        ],
        'attributes' => [
            'nama_makanan' => 'nama makanan',
            'foto' => 'foto makanan',
            'jumlah_porsi' => 'jumlah porsi',
            'tipe_listing' => 'tipe listing',
            'harga' => 'harga',
            'batas_kedaluwarsa' => 'batas kedaluwarsa',
            'id_kategori_makanan' => 'kategori makanan',
            'id_titik' => 'titik pengambilan',
        ],
    ],
];
