<div class="card h-100">
    <div class="card-body">
        <h2 class="h6 mb-3">Mitra yang Anda ikuti</h2>

        @forelse ($mitraDiikuti as $f)
            <div class="mb-3">
                <div class="fw-semibold">{{ $f->mitra?->nama_mitra ?? 'Mitra' }}</div>
                <span class="badge text-bg-light border my-1">Diikuti</span>
                <p class="text-muted small mb-2">
                    Notifikasi listing baru dari mitra ini tampil di sini. Kelola status mengikuti melalui profil mitra.
                </p>
                <a href="{{ route('mitra.profil', $f->id_mitra) }}" class="btn btn-sekunder btn-sm w-100">Lihat profil mitra</a>
            </div>
        @empty
            <p class="text-muted mb-0">Anda belum mengikuti mitra mana pun.</p>
        @endforelse
    </div>
</div>