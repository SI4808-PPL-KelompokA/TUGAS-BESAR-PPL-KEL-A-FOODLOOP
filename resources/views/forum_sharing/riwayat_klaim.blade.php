@extends('layouts.app')

@section('title', 'Riwayat Klaim Saya')

@section('content')
    <x-kepala-halaman
        judul="Riwayat Klaim Saya"
        :kembali="route('forum.index')"
    />

    @include('partials.pesan')

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @forelse ($klaimPorsi as $klaim)
            @php
                $postingan = $klaim->postingan;

                $bisaLihatDetail = $postingan && (
                    $klaim->status_klaim === \App\Models\KlaimPorsi::STATUS_DISETUJUI
                    || (
                        $postingan->status_postingan === \App\Models\PostinganSharing::STATUS_AKTIF
                        && $postingan->batas_waktu->isFuture()
                    )
                );
            @endphp

            <div class="col">
                <x-panel>
                    @if ($postingan)
                        <h2 class="h5 fw-bold">
                            {{ $postingan->nama_makanan }}
                        </h2>

                        <p class="fl-cap mb-2">
                            Pemilik:
                            {{ $postingan->pengunggah->nama ?? 'Pengguna tidak ditemukan' }}
                        </p>

                        <div class="mb-2">
                            <span class="fl-cap">Jumlah klaim</span>
                            <span class="fl-data">{{ $klaim->jumlah_porsi }}</span>
                            <span class="fl-cap">porsi</span>
                        </div>

                        <div class="mb-2">
                            <span class="fl-cap">Tanggal pengajuan:</span>
                            <span class="fl-data">
                                {{ \App\Support\Waktu::lengkap($klaim->waktu_pengajuan) }}
                            </span>
                        </div>

                        <div class="mb-2">
                            <span class="fl-cap">Status klaim:</span>
                            <x-status :nilai="$klaim->status_klaim" />
                        </div>

                        <div class="mb-3">
                            <span class="fl-cap">Status postingan:</span>
                            <x-status :nilai="$postingan->status_postingan" />
                        </div>

                        @if ($bisaLihatDetail)
                            <a href="{{ route('forum.show', $postingan) }}"
                               class="btn btn-sekunder btn-sm">
                                Lihat Detail
                            </a>
                        @else
                            <span class="form-text">
                                Detail postingan tidak tersedia karena klaim belum disetujui.
                            </span>
                        @endif
                    @else
                        <span class="fl-cap">Postingan sudah tidak tersedia.</span>
                    @endif
                </x-panel>
            </div>
        @empty
            <div class="col-12">
                <x-kosong judul="Belum ada riwayat klaim" ikon="hati">
                    Kamu belum pernah mengajukan klaim pada Forum Sharing.
                </x-kosong>
            </div>
        @endforelse
    </div>
@endsection
