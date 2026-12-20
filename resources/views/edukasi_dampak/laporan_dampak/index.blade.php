@extends('layouts.app')

@section('title', 'Laporan Dampak')

@section('content')
<x-kepala-halaman judul="Laporan dampak pribadi">
    <a href="{{ route('laporan-dampak.unduh') }}" class="btn btn-utama"><x-ikon nama="dokumen" />Unduh laporan</a>
</x-kepala-halaman>

@include('partials.pesan')

<div class="fl-statistik-baris mb-3">
    <x-statistik label="Porsi terselamatkan" :angka="$laporan->totalPorsi" ikon="kotak" catatan="porsi" />
    <x-statistik label="Estimasi berat makanan" :angka="$laporan->beratTampil()" ikon="daun" catatan="kilogram" />
</div>

<x-panel judul="Tentang laporan ini">
    @if ($laporan->kosong())
        <x-kosong judul="Belum ada dampak tercatat" ikon="daun">
            Dampak akan muncul setelah {{ $laporan->sumber }}.
        </x-kosong>
    @else
        <p class="mb-2">Angka di atas dihitung otomatis dari {{ $laporan->sumber }}.</p>
        <p class="mb-0">Kontribusi Anda membantu mengurangi makanan terbuang, sejalan dengan SDG 12 tentang konsumsi dan produksi yang bertanggung jawab.</p>
    @endif
    <p class="form-text mt-3 mb-0">Estimasi berat memakai perkiraan {{ number_format(\App\Models\LaporanDampak::BERAT_PER_PORSI_KG, 1, ',', '.') }} kg per porsi.</p>
</x-panel>
@endsection