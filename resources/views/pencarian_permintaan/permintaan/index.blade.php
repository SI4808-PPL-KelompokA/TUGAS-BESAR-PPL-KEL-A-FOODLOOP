@extends('layouts.app')

@section('title', 'Permintaan FoodLoop')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Permintaan FoodLoop</h1>
    </div>

    @include('pencarian_permintaan.permintaan._pesan')

    <form id="formCari" method="GET" action="{{ route('permintaan.index') }}" class="card card-body mb-3">
        <div class="input-group">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                   placeholder="Cari kategori atau nama Donatur" aria-label="Cari permintaan">
            <button class="btn btn-outline-secondary" type="submit">Cari</button>
        </div>
    </form>

    <div class="row g-3">
        <div class="col-lg-3">
            <button type="button" class="btn btn-outline-secondary w-100 mb-3"
                    data-bs-toggle="modal" data-bs-target="#modalAjukan">Tambah</button>

            <div class="card">
                <div class="card-body">
                    <h2 class="h6">Filter Status</h2>
                    @foreach ($daftarStatus as $s)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="status[]" value="{{ $s }}"
                                   id="status{{ $s }}" form="formCari"
                                   @checked(in_array($s, (array) request('status', [])))
                                   onchange="this.form.submit()">
                            <label class="form-check-label" for="status{{ $s }}">{{ $s }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Donatur</th>
                                <th scope="col">Jumlah Porsi</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($permintaan as $p)
                                @php
                                    $l = $p->listing;
                                    $tipe = $l?->tipe_listing ?? '-';
                                    if ($tipe === 'Diskon' && $l?->harga) {
                                        $tipe .= ' (Rp ' . number_format($l->harga, 0, ',', '.') . ')';
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $permintaan->firstItem() + $loop->index }}</td>
                                    <td>{{ $p->waktu_pengajuan->format('d/m/Y') }}</td>
                                    <td>{{ $l?->kategori?->nama_kategori ?? '-' }}</td>
                                    <td>{{ $l?->mitra?->nama_mitra ?? '-' }}</td>
                                    <td>{{ $p->jumlah_porsi }} porsi</td>
                                    <td>@include('pencarian_permintaan.permintaan._badge_status', ['status' => $p->status_permintaan])</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal" data-bs-target="#modalDetailSaya"
                                                data-donatur="{{ $l?->mitra?->nama_mitra ?? '-' }}"
                                                data-kategori="{{ $l?->kategori?->nama_kategori ?? '-' }}"
                                                data-tipe="{{ $tipe }}"
                                                data-porsi="{{ $p->jumlah_porsi }}"
                                                data-catatan="{{ $p->catatan }}"
                                                data-status="{{ $p->status_permintaan }}"
                                                data-waktu="{{ $p->waktu_pengajuan->format('d/m/Y H:i') }}"
                                                data-batalkan="{{ route('permintaan.batalkan', $p) }}">Detail</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada permintaan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-3">
                {{ $permintaan->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    @include('pencarian_permintaan.permintaan._modal_ajukan')
    @include('pencarian_permintaan.permintaan._modal_detail')
@endsection

@push('scripts')
    @if ($listingTerpilih || $errors->any())
        <script>
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAjukan')).show();
        </script>
    @endif
@endpush