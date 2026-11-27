
@extends('layouts.app')

@section('content')
    <x-kepala-halaman
        judul="Aktivitas Forum Saya"
        :kembali="route('forum.index')"
    >
        <a href="{{ route('forum.create') }}" class="btn btn-dark">
            <x-ikon nama="tambah" /> Buat Postingan
        </a>
    </x-kepala-halaman>

    @include('partials.pesan')

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @forelse ($postingan as $p)
            <div class="col">
                <div class="card h-100">
                    @if ($p->foto_url)
                        <img src="{{ $p->foto_url }}"
                             class="card-img-top"
                             alt="{{ $p->nama_makanan }}">
                    @else
                        <div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center text-muted">
                            Foto makanan
                        </div>
                    @endif

                    <div class="card-body">
                        <h2 class="h5 fw-bold">
                            {{ $p->nama_makanan }}
                        </h2>

                        <div class="mb-2">
                            <x-status :nilai="$p->status_postingan" />
                        </div>

                        <div class="mb-2">
                            Sisa porsi: {{ $p->sisa_porsi }} porsi
                        </div>

                        <div class="text-muted mb-2">
                            Batas waktu:
                            {{ \App\Support\Waktu::lengkap($p->batas_waktu) }}
                        </div>

                        <div class="text-muted">
                            Jumlah klaim masuk:
                            {{ $p->klaim_porsi_count }}
                        </div>
                    </div>

                    <div class="card-footer bg-white d-flex flex-wrap gap-2">
                        <a href="{{ route('forum.show', $p) }}"
                           class="btn btn-outline-secondary btn-sm">
                            Lihat Detail
                        </a>

                        @if ($p->klaim_porsi_count > 0)
                            <a href="{{ route('forum.klaim.masuk', $p) }}"
                               class="btn btn-utama btn-sm">
                                Lihat Klaim Masuk
                            </a>
                        @else
                            <button class="btn btn-utama btn-sm" disabled>
                                Belum Ada Klaim
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <x-panel>
                    <div class="text-center py-4">
                        <h3 class="h5 fw-bold">Belum Ada Aktivitas Forum</h3>
                        <p class="text-muted">
                            Kamu belum memiliki postingan sharing.
                        </p>
                        <a href="{{ route('forum.create') }}" class="btn btn-utama">
                            Buat Postingan
                        </a>
                    </div>
                </x-panel>
            </div>
        @endforelse
    </div>
@endsection