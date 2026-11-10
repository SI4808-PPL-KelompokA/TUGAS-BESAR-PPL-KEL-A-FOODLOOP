@extends('layouts.app')

@section('title', $judul)

@section('content')
    <h1 class="h3 fw-bold mb-4">{{ $judul }}</h1>

    @include('partials.pesan')

    @if ($peran === \App\Models\Peran::MITRA)
        <div class="fl-panel d-flex align-items-center gap-3 mb-4">
            <span class="fw-semibold">Status verifikasi akun</span>
            <span class="badge text-bg-light border">{{ $statusMitra ?? 'Belum ada data usaha' }}</span>
        </div>
    @endif

    <div class="row g-4 mb-4">
        @foreach ($statistik as $label => $angka)
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="fl-panel fl-statistik h-100">
                    <div class="fl-label">{{ $label }}</div>
                    <div class="fl-angka">{{ $angka ?? '-' }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        @foreach ($panel as $judulPanel)
            <div class="col-12 col-xl-6">
                <div class="fl-panel h-100">
                    <h2 class="h6 fw-bold pb-3 mb-0 border-bottom">{{ $judulPanel }}</h2>
                    <div class="fl-kosong">Belum ada data.</div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
