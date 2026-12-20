@extends('layouts.app')

@section('title', 'Laporan Saya')

@section('content')
    <x-kepala-halaman
        judul="Laporan Saya"
        keterangan="Pantau status laporan masalah dan balasan dari Admin FoodLoop."
    />

    <x-panel judul="Riwayat laporan">
        @forelse ($laporan as $item)
            @php
                $balasan = $item->tindakLanjut->first();
            @endphp

            <div class="fl-daftar">
                <div class="fl-daftar-isi">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div class="fl-daftar-judul">
                            {{ $item->nama_objek }}
                        </div>

                        <x-status :nilai="$item->status_laporan" />
                    </div>

                    <div class="fl-daftar-ket mb-2">
                        {{ $item->jenis_objek }} -
                        {{ $item->kategori_masalah }}
                    </div>

                    <div class="fl-data mb-3">
                        Dilaporkan:
                        {{ \App\Support\Waktu::lengkap($item->waktu_laporan) }}
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold mb-1">
                            Deskripsi laporan
                        </div>

                        <div>
                            {{ $item->deskripsi_masalah ?: 'Tidak ada deskripsi tambahan.' }}
                        </div>
                    </div>

                    @if ($balasan)
                        <div class="fl-kutipan mb-2">
                            <div class="fw-semibold mb-1">
                                Balasan Admin
                            </div>

                            <div>
                                {{ $balasan->balasan_pelapor }}
                            </div>

                            <div class="fl-data mt-2">
                                {{ \App\Support\Waktu::lengkap($balasan->waktu_tindak_lanjut) }}
                            </div>
                        </div>
                    @else
                        <div class="form-text">
                            Belum ada balasan dari Admin.
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <x-kosong judul="Belum ada laporan" ikon="kotak">
                Laporan masalah yang kamu kirim akan ditampilkan di sini.
            </x-kosong>
        @endforelse

        @if ($laporan->hasPages())
            <div class="mt-3">
                {{ $laporan->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </x-panel>
@endsection