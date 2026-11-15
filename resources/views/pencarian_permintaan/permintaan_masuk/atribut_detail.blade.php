@php
    $l = $p->listing;
    $tipe = $l?->tipe_listing ?? '-';
    if ($tipe === 'Diskon' && $l?->harga) {
        $tipe .= ' (Rp ' . number_format($l->harga, 0, ',', '.') . ')';
    }
    $atribut = [
        'data-penerima' => $p->penerima?->nama ?? 'Penerima',
        'data-kategori' => $l?->kategori?->nama_kategori ?? '-',
        'data-tipe'     => $tipe,
        'data-porsi'    => $p->jumlah_porsi,
        'data-stok'     => $l?->jumlah_porsi ?? 0,
        'data-catatan'  => $p->catatan ?? '',
        'data-status'   => $p->status_permintaan,
        'data-setujui'  => route('permintaan-masuk.setujui', $p),
        'data-tolak'    => route('permintaan-masuk.tolak', $p),
    ];
@endphp
{!! collect($atribut)->map(fn ($nilai, $nama) => $nama . '="' . e($nilai) . '"')->implode(' ') !!}