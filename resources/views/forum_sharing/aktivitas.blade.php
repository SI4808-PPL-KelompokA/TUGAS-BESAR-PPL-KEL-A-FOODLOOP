@extends('layouts.app')

@section('title', 'Aktivitas Forum Saya')

@section('content')
    <x-kepala-halaman
        judul="Aktivitas Forum Saya"
        :kembali="route('forum.index')"
    >
        <a href="{{ route('forum.create') }}" class="btn btn-utama">
            <x-ikon nama="tambah" /> Buat Postingan
        </a>
    </x-kepala-halaman>

    @include('partials.pesan')

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @forelse ($postingan as $p)
            <div class="col">
                <div class="card h-100">
                    @if ($p->foto_url)
                        <div class="ratio ratio-4x3">
                            <img src="{{ $p->foto_url }}"
                                 class="card-img-top object-fit-cover"
                                 alt="{{ $p->nama_makanan }}">
                        </div>
                    @else
                        <div class="ratio ratio-4x3">
                            <div class="d-flex align-items-center justify-content-center">
                                <span class="fl-cap">Foto makanan</span>
                            </div>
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
                            <span class="fl-cap">Sisa porsi</span>
                            <span class="fl-data">{{ $p->sisa_porsi }}</span>
                            <span class="fl-cap">porsi</span>
                        </div>

                        <div class="mb-2">
                            <span class="fl-cap">Batas waktu:</span>
                            <span class="fl-data">
                                {{ \App\Support\Waktu::lengkap($p->batas_waktu) }}
                            </span>
                        </div>

                        <div>
                            <span class="fl-cap">Jumlah klaim masuk:</span>
                            <span class="fl-data">{{ $p->klaim_porsi_count }}</span>
                        </div>
                    </div>

                    <div class="card-footer d-flex flex-wrap gap-2">
                        <a href="{{ route('forum.show', $p) }}"
                           class="btn btn-outline-secondary btn-sm">
                            Lihat Detail
                        </a>

                        @if ($p->klaim_porsi_count > 0)
                            <a href="{{ route('forum.klaim.masuk', $p) }}"
                               class="btn btn-sekunder btn-sm">
                                Lihat Klaim Masuk
                            </a>
                        @else
                            <span class="fl-cap">Belum ada klaim</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <x-kosong judul="Belum ada aktivitas forum" ikon="hati">
                    Kamu belum memiliki postingan sharing.

                    <x-slot:aksi>
                        <a href="{{ route('forum.create') }}" class="btn btn-utama">
                            <x-ikon nama="tambah" />
                            Buat postingan
                        </a>
                    </x-slot:aksi>
                </x-kosong>
            </div>
        @endforelse
    </div>
@endsection
