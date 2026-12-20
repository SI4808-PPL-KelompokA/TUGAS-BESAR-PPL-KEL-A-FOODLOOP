<x-panel judul="Mitra yang Anda ikuti">
    @forelse ($mitraDiikuti as $f)
        <div class="mb-3">
            <div class="fw-semibold">{{ $f->mitra?->nama_mitra ?? 'Mitra' }}</div>
            <span class="fl-cap">Diikuti</span>
            <p class="text-muted small my-2">
                Notifikasi listing baru dari mitra ini tampil di sini. Kelola status mengikuti melalui profil mitra.
            </p>
            <a href="{{ route('mitra.profil', $f->id_mitra) }}" class="btn btn-sekunder btn-sm w-100">Lihat profil mitra</a>
        </div>
    @empty
        <p class="text-muted mb-0">Anda belum mengikuti mitra mana pun.</p>
    @endforelse
</x-panel>
