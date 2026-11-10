@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <div class="text-muted small">Forum Sharing</div>
            <h1 class="h3 fw-bold mb-0">Forum Sharing</h1>
        </div>
        <div class="d-flex gap-2">
            {{-- TODO PBI-15: sambungkan ke halaman Aktivitas Forum Saya --}}
            <a class="btn btn-outline-secondary disabled" aria-disabled="true">Aktivitas Forum Saya</a>
            <a href="{{ route('forum.create') }}" class="btn btn-dark">+ Buat Postingan</a>
        </div>
    </div>

    @if (session('sukses'))
        <div class="alert alert-success">{{ session('sukses') }}</div>
    @endif
    @if (session('galat'))
        <div class="alert alert-danger">{{ session('galat') }}</div>
    @endif

    <form method="GET" action="{{ route('forum.index') }}" class="mb-4">
        <select name="urut" class="form-select w-auto" onchange="this.form.submit()">
            <option value="terbaru" @selected($urut === 'terbaru')>Urutkan: Terbaru</option>
            <option value="terlama" @selected($urut === 'terlama')>Urutkan: Terlama</option>
        </select>
    </form>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @forelse ($postingan as $p)
            <div class="col">
                <div class="card h-100">
                    @if ($p->foto_url)
                        <img src="{{ $p->foto_url }}" class="card-img-top" alt="{{ $p->nama_makanan }}"
                             style="height: 220px; object-fit: cover;">
                    @else
                        <div class="bg-light d-flex align-items-center justify-content-center text-muted"
                             style="height: 220px;">Foto makanan</div>
                    @endif

                    <div class="card-body">
                        <h2 class="h5 fw-bold">{{ $p->nama_makanan }}</h2>
                        <div class="fw-semibold">Sisa: {{ $p->sisa_porsi }} porsi</div>
                        <div class="text-muted">Lokasi: {{ $p->lokasi_pengambilan }}</div>
                        <div class="text-muted">Batas waktu: {{ $p->batas_waktu->format('d/m/Y, H.i') }}</div>
                    </div>

                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <span class="badge text-bg-light border">{{ $p->status_postingan }}</span>
                        <a href="{{ route('forum.show', $p) }}" class="btn btn-outline-secondary btn-sm">Lihat Detail</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-muted">Belum ada postingan.</div>
        @endforelse
    </div>
@endsection