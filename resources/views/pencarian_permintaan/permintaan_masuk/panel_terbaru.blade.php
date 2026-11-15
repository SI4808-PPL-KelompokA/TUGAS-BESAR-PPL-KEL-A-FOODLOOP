<div class="card h-100">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 mb-0">Permintaan terbaru</h2>
            <a href="{{ route('permintaan-masuk.index') }}" class="btn btn-sm btn-outline-secondary">Lihat semua</a>
        </div>

        @include('pencarian_permintaan.permintaan._pesan')

        @if ($permintaanTerbaru->isEmpty())
            <p class="text-muted mb-0">Belum ada permintaan masuk.</p>
        @else
            <div class="list-group list-group-flush">
                @foreach ($permintaanTerbaru as $p)
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center text-start"
                            data-bs-toggle="modal" data-bs-target="#modalDetailPermintaan"
                            @include('pencarian_permintaan.permintaan_masuk._atribut_detail', ['p' => $p])>
                        <span>
                            <span class="d-block fw-semibold">{{ $p->penerima?->nama ?? 'Penerima' }}</span>
                            <small class="text-muted">{{ $p->jumlah_porsi }} porsi - {{ $p->listing?->kategori?->nama_kategori ?? 'Lainnya' }}</small>
                        </span>
                        @include('pencarian_permintaan.permintaan._badge_status', ['status' => $p->status_permintaan])
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</div>

@include('pencarian_permintaan.permintaan_masuk._modal_detail')