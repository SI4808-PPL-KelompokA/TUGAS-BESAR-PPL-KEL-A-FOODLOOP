@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <x-kepala-halaman
        judul="Notifikasi"
        keterangan="Informasi terbaru mengenai aktivitas FoodLoop kamu."
    />

    @include('partials.pesan')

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

                    <form action="{{ route('notifikasi.destroy', $item->id_notifikasi) }}"
                          method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus notifikasi ini?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            Hapus
                        </button>
                    </form>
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
@endsection
