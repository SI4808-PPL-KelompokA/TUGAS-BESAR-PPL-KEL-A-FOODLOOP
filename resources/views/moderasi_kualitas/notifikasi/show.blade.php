@extends('layouts.app')

@section('title', 'Detail Notifikasi')

@section('content')
    <x-kepala-halaman
        judul="Detail Notifikasi"
        keterangan="Informasi lengkap mengenai notifikasi aktivitas FoodLoop kamu."
    />

    @include('moderasi_kualitas._popup_pesan')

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

            <button type="button"
                    class="btn btn-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#modalHapusNotifikasi{{ $notifikasi->id_notifikasi }}">
                Hapus Notifikasi
            </button>
        </div>
    </x-panel>

    @include('moderasi_kualitas.notifikasi._modal-hapus', ['item' => $notifikasi])
@endsection
