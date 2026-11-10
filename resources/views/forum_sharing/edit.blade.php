@extends('layouts.app')

@section('content')
    <div class="text-muted small">
        Forum Sharing › <a href="{{ route('forum.show', $postingan) }}" class="text-muted">Detail Postingan</a> › Ubah Postingan
    </div>
    <h1 class="h3 fw-bold mb-3">Ubah Postingan Sharing</h1>

    <div class="card" style="max-width: 760px;">
        <div class="card-body">
            <form method="POST" action="{{ route('forum.update', $postingan) }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <div class="border rounded p-4 text-center" style="border-style: dashed !important;">
                        <div class="fw-semibold mb-1">Ganti Foto Makanan (opsional)</div>
                        <div class="text-muted small mb-2">
                            Foto saat ini: {{ basename($postingan->foto_makanan) }} · Format: JPG, PNG · Maks. 5 MB
                        </div>
                        <input type="file" name="foto_makanan" accept=".jpg,.jpeg,.png"
                               class="form-control @error('foto_makanan') is-invalid @enderror">
                        @error('foto_makanan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="nama_makanan" class="form-label fw-semibold">Nama Makanan *</label>
                    <input type="text" id="nama_makanan" name="nama_makanan"
                           value="{{ old('nama_makanan', $postingan->nama_makanan) }}"
                           class="form-control @error('nama_makanan') is-invalid @enderror">
                    @error('nama_makanan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="jumlah_porsi" class="form-label fw-semibold">Jumlah Porsi *</label>
                    <input type="number" id="jumlah_porsi" name="jumlah_porsi" min="1" step="1"
                           value="{{ old('jumlah_porsi', $postingan->sisa_porsi) }}"
                           class="form-control @error('jumlah_porsi') is-invalid @enderror">
                    @error('jumlah_porsi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="lokasi_pengambilan" class="form-label fw-semibold">Lokasi Pengambilan *</label>
                    <input type="text" id="lokasi_pengambilan" name="lokasi_pengambilan"
                           value="{{ old('lokasi_pengambilan', $postingan->lokasi_pengambilan) }}"
                           class="form-control @error('lokasi_pengambilan') is-invalid @enderror">
                    @error('lokasi_pengambilan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="batas_waktu" class="form-label fw-semibold">Batas Waktu Ketersediaan *</label>
                    <input type="datetime-local" id="batas_waktu" name="batas_waktu"
                           value="{{ old('batas_waktu', $postingan->batas_waktu->format('Y-m-d\TH:i')) }}"
                           class="form-control @error('batas_waktu') is-invalid @enderror">
                    @error('batas_waktu') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <p class="text-muted small">* Semua kolom wajib diisi sebelum perubahan dapat disimpan.</p>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('forum.show', $postingan) }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-dark">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection