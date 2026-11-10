@extends('layouts.app')

@section('title', $judul)

@section('content')
    <x-kepala-halaman :judul="$judul" />

    @include('partials.pesan')

    @if ($peran === \App\Models\Peran::MITRA)
        <x-panel class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 mb-4">
            <span class="fw-bold">Status verifikasi akun</span>
            @if ($statusMitra)
                <x-status :nilai="$statusMitra" />
            @else
                <span class="text-muted">Data usaha belum diisi.</span>
            @endif
        </x-panel>
    @endif

    <div class="fl-statistik-baris mb-4">
        @foreach ($statistik as $label => $angka)
            <x-statistik :label="$label" :angka="$angka" />
        @endforeach
    </div>

    <div class="row g-4">
        @foreach ($panel as $judulPanel)
            <div class="col-12 col-xl-6">
                <x-panel :judul="$judulPanel" class="h-100">
                    <x-kosong judul="Belum ada data">
                        Bagian ini terisi otomatis begitu fiturnya tersedia.
                    </x-kosong>
                </x-panel>
            </div>
        @endforeach
    </div>
@endsection
