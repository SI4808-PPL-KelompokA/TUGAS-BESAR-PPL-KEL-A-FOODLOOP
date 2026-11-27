{{-- Isi panel "Mitra yang Anda ikuti" di Dashboard Penerima (PBI-08). --}}
<ul class="fl-daftar">
    @foreach ($diikuti as $item)
        <li>
            <span class="fl-daftar-gambar fl-daftar-ikon"><x-ikon nama="toko" /></span>
            <div class="fl-daftar-isi">
                <div class="fl-daftar-judul">{{ $item->mitra?->nama_mitra ?? 'Mitra' }}</div>
                <div class="fl-daftar-ket">
                    {{ $item->mitra?->jenis_mitra }}@if ($item->waktu_mengikuti) &middot; diikuti {{ \App\Support\Waktu::relatif($item->waktu_mengikuti) }}@endif
                </div>
            </div>
            <div class="fl-daftar-aksi">
                <a href="{{ route('mitra.profil', $item->id_mitra) }}" class="btn btn-sekunder btn-sm">Lihat profil</a>
            </div>
        </li>
    @endforeach
</ul>
