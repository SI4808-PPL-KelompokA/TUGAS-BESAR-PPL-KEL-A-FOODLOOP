@extends('layouts.app')

@section('title', 'Permintaan Masuk')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Permintaan Masuk</h1>
    </div>

    @include('pencarian_permintaan.permintaan._pesan')

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Penerima</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Jumlah Porsi</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permintaan as $p)
                        <tr>
                            <td>{{ $permintaan->firstItem() + $loop->index }}</td>
                            <td>{{ $p->waktu_pengajuan->format('d/m/Y') }}</td>
                            <td>{{ $p->penerima?->nama ?? '-' }}</td>
                            <td>{{ $p->listing?->kategori?->nama_kategori ?? '-' }}</td>
                            <td>{{ $p->jumlah_porsi }} porsi</td>
                            <td>@include('pencarian_permintaan.permintaan._badge_status', ['status' => $p->status_permintaan])</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-bs-toggle="modal" data-bs-target="#modalDetailPermintaan"
                                        @include('pencarian_permintaan.permintaan_masuk._atribut_detail', ['p' => $p])>Detail</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada permintaan masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $permintaan->links('pagination::bootstrap-5') }}
    </div>

    @include('pencarian_permintaan.permintaan_masuk._modal_detail')
@endsection