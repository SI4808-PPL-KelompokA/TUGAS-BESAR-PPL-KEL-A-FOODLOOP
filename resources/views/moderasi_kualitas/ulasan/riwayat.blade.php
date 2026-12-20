@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h4 class="fw-bold">Riwayat Ulasan</h4>
        <p class="text-muted">Ulasan yang diberikan Penerima untuk makanan yang kamu bagikan.</p>
    </div>

    @if ($ulasan->isEmpty())
        <div class="alert alert-info">
            Belum ada ulasan yang diterima.
        </div>
    @else
        <div class="row">
            @foreach ($ulasan as $item)
                <div class="col-md-6 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title fw-bold">
                                {{ $item->jadwalPickup?->permintaan?->listing?->nama_makanan ?? 'Makanan' }}
                            </h5>

                            <p class="mb-2">
                                <strong>Penerima:</strong>
                                {{ $item->penerima?->nama ?? '-' }}
                            </p>

                            <p class="mb-2">
                                <strong>Rating:</strong>
                                <span class="text-warning">
                                    @for ($i = 1; $i <= 5; $i++)
                                        {!! $i <= $item->rating ? '&#9733;' : '&#9734;' !!}
                                    @endfor
                                </span>
                                ({{ $item->rating }}/5)
                            </p>

                            <p class="mb-2">
                                <strong>Komentar:</strong><br>
                                {{ $item->teks_ulasan ?: 'Tidak ada komentar.' }}
                            </p>

                            <p class="text-muted small mb-0">
                                Tanggal:
                                {{ $item->waktu_ulasan?->format('d-m-Y H:i') ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
