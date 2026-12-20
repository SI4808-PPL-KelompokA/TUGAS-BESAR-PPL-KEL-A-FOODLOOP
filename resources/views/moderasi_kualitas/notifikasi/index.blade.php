@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <x-kepala-halaman
        judul="Notifikasi"
        keterangan="Informasi terbaru mengenai aktivitas FoodLoop kamu."
    />

    @include('moderasi_kualitas._popup_pesan')

    <x-panel judul="Daftar notifikasi">
        @forelse ($notifikasi as $item)
            <div class="fl-daftar">
                <div class="fl-daftar-isi">
                    <div class="fl-daftar-judul">
                        {{ $item->jenis_perubahan }}
                    </div>

                    <div class="fl-daftar-ket">
                        {{ $item->isi_notifikasi }}
                    </div>

                    <div class="fl-data">
                        {{ \App\Support\Waktu::relatif($item->waktu_notifikasi) }}
                    </div>
                </div>

                <div class="fl-daftar-aksi d-flex gap-2">
                    <a href="{{ route('notifikasi.show', $item->id_notifikasi) }}"
                       class="btn btn-sekunder btn-sm">
                        Detail
                    </a>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#modalHapusNotifikasi{{ $item->id_notifikasi }}">
                        Hapus
                    </button>
                </div>
            </div>
        @empty
            <x-kosong judul="Belum ada notifikasi" ikon="lonceng">
                Notifikasi aktivitas FoodLoop akan muncul di halaman ini.
            </x-kosong>
        @endforelse

        @if ($notifikasi->hasPages())
            <div class="mt-4">
                {{ $notifikasi->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </x-panel>

    @foreach ($notifikasi as $item)
        @include('moderasi_kualitas.notifikasi._modal-hapus', ['item' => $item])
    @endforeach
@endsection
