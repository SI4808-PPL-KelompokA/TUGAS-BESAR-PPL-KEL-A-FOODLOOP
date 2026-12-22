{{-- Isi panel dashboard berupa daftar: ikon, judul, keterangan, lalu status dan/atau tombol. --}}
<ul class="fl-daftar">
    @foreach ($baris as $item)
        <li>
            <span class="fl-daftar-gambar fl-daftar-ikon"><x-ikon :nama="$item['ikon']" /></span>
            <div class="fl-daftar-isi">
                @isset($item['tautan'])
                    <a href="{{ $item['tautan'] }}" class="fl-daftar-judul fl-tautan-judul">{{ $item['judul'] }}</a>
                @else
                    <div class="fl-daftar-judul">{{ $item['judul'] }}</div>
                @endisset
                <div class="fl-daftar-ket">{{ $item['ket'] }}</div>
            </div>
            <div class="fl-daftar-aksi">
                @isset($item['status'])
                    <x-status :nilai="$item['status']" />
                @endisset
                @isset($item['aksi'])
                    <a href="{{ $item['aksi'][1] }}" class="btn btn-sekunder btn-sm">{{ $item['aksi'][0] }}</a>
                @endisset
            </div>
        </li>
    @endforeach
</ul>
