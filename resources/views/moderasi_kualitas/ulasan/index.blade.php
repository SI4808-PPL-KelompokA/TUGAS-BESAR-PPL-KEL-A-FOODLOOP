@extends('layouts.app')

@section('title', 'Ulasan Donatur')

@section('content')
    <x-kepala-halaman
        judul="Ulasan Donatur"
        keterangan="Berikan ulasan kepada donatur setelah proses pickup selesai."
    />

    @include('moderasi_kualitas._popup_pesan')

    <x-panel judul="Pickup yang belum diulas">
        @if ($pickup->isEmpty())
            <x-kosong
                judul="Belum ada pickup untuk diulas"
                ikon="kotak"
            >
                Belum ada pickup selesai yang perlu diberi ulasan.
            </x-kosong>
        @else
            <ul class="fl-daftar">
                @foreach ($pickup as $item)
                    <li>
                        <span class="fl-daftar-gambar fl-daftar-ikon">
                            <x-ikon nama="kotak" />
                        </span>

                        <div class="fl-daftar-isi">
                            <div class="fl-daftar-judul">
                                {{ $item->permintaan?->listing?->nama_makanan ?? 'Makanan' }}
                            </div>

                            <div class="fl-daftar-ket">
                                Donatur:
                                {{ $item->permintaan?->listing?->mitra?->nama_mitra ?? '-' }}
                            </div>

                            <div class="fl-daftar-ket">
                                Waktu pickup:
                                <span class="fl-data">
                                    {{ $item->slot_waktu ? \App\Support\Waktu::lengkap($item->slot_waktu) : '-' }}
                                </span>
                            </div>
                        </div>

                        <div class="fl-daftar-aksi">
                            <x-status :nilai="$item->status_jadwal" />

                            <a
                                href="{{ route('ulasan.create', $item->id_jadwal_pickup) }}"
                                class="btn btn-utama btn-sm"
                            >
                                Beri Ulasan
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>
@endsection