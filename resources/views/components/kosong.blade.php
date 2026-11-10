{{--
    Tampilan saat daftar belum ada isinya. Beri tahu pengguna langkah berikutnya.
    Pakai: <x-kosong judul="Belum ada titik pengambilan">
               Tambahkan titik supaya bisa dipilih saat membuat listing.
               <x-slot:aksi><a href="..." class="btn btn-utama btn-sm">+ Tambah titik</a></x-slot:aksi>
           </x-kosong>
--}}
@props(['judul', 'aksi' => null])

<div {{ $attributes->class('fl-kosong') }}>
    <div class="fl-kosong-judul">{{ $judul }}</div>
    @if ($slot->isNotEmpty())
        <p>{{ $slot }}</p>
    @endif
    @if ($aksi)
        <div class="fl-kosong-aksi">{{ $aksi }}</div>
    @endif
</div>
