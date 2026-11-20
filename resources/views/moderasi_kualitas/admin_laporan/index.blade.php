@extends('layouts.app')

@section('title', 'Daftar Laporan Masalah')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Laporan Masalah</h3>
            <p class="text-muted mb-0">Kelola laporan masalah dari pengguna FoodLoop.</p>
        </div>
    </div>

    @include('partials.pesan')

    <div class="card shadow-sm">
        <div class="card-body">
            @if ($laporan->isEmpty())
                <div class="text-center py-5">
                    <h5>Belum Ada Laporan</h5>
                    <p class="text-muted mb-0">Belum ada laporan masalah yang masuk.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Pelapor</th>
                                <th>Jenis Objek</th>
                                <th>Kategori</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($laporan as $item)
                                <tr>
                                    <td>{{ $laporan->firstItem() + $loop->index }}</td>
                                    <td>
                                        {{ $item->pelapor?->nama ?? 'Pengguna tidak ditemukan' }}
                                    </td>
                                    <td>
                                        {{ $item->jenis_objek }}
                                        <div class="small text-muted">
                                            ID: {{ $item->id_objek }}
                                        </div>
                                    </td>
                                    <td>{{ $item->kategori_masalah }}</td>
                                    <td>
                                        {{ $item->waktu_laporan?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td>
                                        @php
                                            $warnaStatus = [
                                                'Baru' => 'primary',
                                                'Ditinjau' => 'warning',
                                                'Ditindaklanjuti' => 'success',
                                                'Ditolak' => 'danger',
                                            ];
                                        @endphp

                                        <span class="badge bg-{{ $warnaStatus[$item->status_laporan] ?? 'secondary' }}">
                                            {{ $item->status_laporan }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('laporan-masalah.show', $item->id_laporan_masalah) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $laporan->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
