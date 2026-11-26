@extends('layouts.app')

@section('title', 'Profil Mitra - ' . $mitra->nama_mitra)

@section('content')
    <x-kepala-halaman judul="Profil Mitra" />

    @include('partials.pesan')

    @php
        $aktif = $mitra->status_mitra === 'Terverifikasi';
        $inisial = collect(preg_split('/\s+/', trim($mitra->nama_mitra)))
            ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    @endphp

    {{-- Kartu profil + tombol ikuti --}}
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between gap-3">
            <div class="d-flex gap-3">
                <div class="border rounded bg-light fw-bold d-flex align-items-center justify-content-center px-4 py-3 align-self-start">
                    {{ $inisial }}
                </div>
                <div>
                    <h2 class="h4 mb-1">
                        {{ $mitra->nama_mitra }}
                        <x-status :nilai="$mitra->status_mitra" />
                    </h2>
                    <div>{{ $mitra->jenis_mitra }}</div>
                    <div class="text-muted">{{ $mitra->alamat }}</div>
                </div>
            </div>

            <div class="col-12 col-lg-3">
                @if (! $aktif)
                    <p class="text-muted mb-0">Mitra ini sedang ditangguhkan, sehingga tidak dapat diikuti.</p>
                @elseif ($diikuti)
                    <button type="button" class="btn btn-sekunder w-100" disabled>&#10003; Diikuti</button>
                    <p class="small text-muted mt-2 mb-1">Anda menerima notifikasi listing baru dari mitra ini di FoodLoop.</p>
                    <button type="button" class="btn btn-link p-0" data-bs-toggle="modal" data-bs-target="#modalBerhenti">
                        Berhenti mengikuti
                    </button>
                @else
                    <form method="POST" action="{{ route('mitra.ikuti', $mitra) }}">
                        @csrf
                        <button type="submit" class="btn btn-utama w-100">+ Ikuti</button>
                    </form>
                    <p class="small text-muted mt-2 mb-0">Ikuti mitra untuk menerima notifikasi saat ada listing makanan baru.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Banner informasi --}}
    <div class="alert alert-light border mb-3" role="note">
        @if ($diikuti)
            <div class="fw-semibold">Anda mengikuti mitra ini</div>
            <div class="small">Notifikasi khusus listing baru dari mitra ini akan muncul di menu Notif.</div>
        @else
            <div class="fw-semibold">Jangan lewatkan makanan baru dari mitra ini</div>
            <div class="small">Notifikasi khusus listing baru akan muncul di menu Notif setelah Anda memilih Ikuti.</div>
        @endif
    </div>

    <div class="row g-3">
        {{-- Makanan tersedia --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0">Makanan tersedia</h2>
                        <span class="badge text-bg-light border">{{ $listingAktif->count() }} listing aktif</span>
                    </div>

                    @forelse ($listingAktif as $l)
                        @php
                            $tipe = $l->tipe_listing === 'Diskon' && $l->harga
                                ? 'Diskon - Rp' . number_format($l->harga, 0, ',', '.')
                                : ($l->tipe_listing ?? 'Gratis');
                            $batas = $l->batas_kedaluwarsa
                                ? \Illuminate\Support\Carbon::parse($l->batas_kedaluwarsa)->format('d/m/Y H:i')
                                : null;
                        @endphp
                        <div class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $l->kategori?->nama_kategori ?? 'Makanan' }}</div>
                                    <div>Tersisa {{ $l->jumlah_porsi }} porsi</div>
                                    @if ($batas)
                                        <div class="small text-muted">Batas ambil: {{ $batas }}</div>
                                    @endif
                                </div>
                                <span class="badge text-bg-light border">{{ $tipe }}</span>
                            </div>
                            @if ($aktif)
                                <div class="text-end mt-2">
                                    <a href="{{ route('permintaan.create', $l) }}" class="btn btn-sekunder btn-sm">Ajukan permintaan</a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada listing aktif dari mitra ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Informasi mitra --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h2 class="h6 mb-3">Informasi mitra</h2>

                    <div class="fw-semibold small">Lokasi pengambilan</div>
                    @forelse ($daftarTitik as $t)
                        <div class="mb-2">
                            <div>{{ $t->nama_titik }}</div>
                            <div class="small text-muted">{{ $t->alamat }}@if ($t->patokan) ({{ $t->patokan }})@endif</div>
                            @if ($t->latitude && $t->longitude)
                                <a class="small" target="_blank" rel="noopener"
                                   href="https://www.openstreetmap.org/?mlat={{ $t->latitude }}&mlon={{ $t->longitude }}#map=17/{{ $t->latitude }}/{{ $t->longitude }}">Lihat lokasi di peta</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small">Belum ada titik pengambilan.</p>
                    @endforelse

                    <hr>
                    <div class="fw-semibold small">Jadwal surplus rutin</div>
                    @forelse ($daftarJadwal as $j)
                        <div class="small">{{ $j->hari }}, {{ substr($j->jam, 0, 5) }} - sekitar {{ $j->estimasi_porsi }} porsi</div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada jadwal rutin.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if ($aktif && $diikuti)
        @include('pencarian_permintaan.mitra._modal_berhenti')
    @endif
@endsection