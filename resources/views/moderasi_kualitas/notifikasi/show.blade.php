@extends('layouts.app')

@section('title', 'Detail Notifikasi')

@section('content')
    <x-kepala-halaman
        judul="Detail Notifikasi"
        keterangan="Informasi lengkap mengenai notifikasi aktivitas FoodLoop kamu."
    />

    @include('partials.pesan')

    <x-panel :judul="$notifikasi->jenis_perubahan">
        <p class="mb-4">
            {{ $notifikasi->isi_notifikasi }}
        </p>

        <div class="fl-data mb-4">
            Waktu: {{ \App\Support\Waktu::relatif($notifikasi->waktu_notifikasi) }}
        </div>

        <div class="fl-form-aksi">
            <a href="{{ route('notifikasi.index') }}"
               class="btn btn-sekunder">
                Kembali
            </a>

            <form action="{{ route('notifikasi.destroy', $notifikasi->id_notifikasi) }}"
                  method="POST"
                  onsubmit="return confirm('Yakin ingin menghapus notifikasi ini?')">
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-danger">
                    Hapus Notifikasi
                </button>
            </form>
        </div>
    </x-panel>
@endsection
