@extends('layouts.app')

@section('content')
    <div class="text-muted small">Forum Sharing › Detail Postingan</div>
    <h1 class="h3 fw-bold mb-3">Detail Postingan</h1>

    @if (session('sukses'))
        <div class="alert alert-success">{{ session('sukses') }}</div>
    @endif
    @if (session('galat'))
        <div class="alert alert-danger">{{ session('galat') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    @if ($postingan->foto_url)
                        <img src="{{ $postingan->foto_url }}" alt="{{ $postingan->nama_makanan }}"
                             class="img-fluid w-100" style="max-height: 420px; object-fit: cover;">
                    @else
                        <div class="bg-light d-flex align-items-center justify-content-center text-muted"
                             style="height: 320px;">Foto makanan</div>
                    @endif
                </div>

                <div class="col-md-6">
                    <h2 class="h4 fw-bold">{{ $postingan->nama_makanan }}</h2>
                    <span class="badge text-bg-light border mb-3">{{ $postingan->status_postingan }}</span>

                    <dl class="row mb-3">
                        <dt class="col-sm-4 fw-normal text-muted">Sisa Porsi:</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $postingan->sisa_porsi }} porsi</dd>

                        <dt class="col-sm-4 fw-normal text-muted">Lokasi:</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $postingan->lokasi_pengambilan }}</dd>

                        <dt class="col-sm-4 fw-normal text-muted">Batas Waktu:</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $postingan->batas_waktu->format('d/m/Y, H.i') }}</dd>

                        <dt class="col-sm-4 fw-normal text-muted">Diunggah oleh:</dt>
                        <dd class="col-sm-8 fw-semibold">
                            @if ($adalahPemilik)
                                Saya ({{ $postingan->pengunggah->nama }})
                            @else
                                {{ $postingan->pengunggah->nama }}
                            @endif
                        </dd>
                    </dl>

                    @if ($bisaKelola)
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <a href="{{ route('forum.edit', $postingan) }}" class="btn btn-outline-secondary">Ubah Postingan</a>
                            <button type="button" class="btn btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#modalTutup">Tutup Postingan</button>
                            <button type="button" class="btn btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#modalHapus">Hapus Postingan</button>
                        </div>
                        {{-- TODO PBI-15: sambungkan ke halaman Klaim Masuk (beserta jumlah klaim) --}}
                        <a class="btn btn-dark disabled" aria-disabled="true">Lihat Klaim Masuk</a>
                    @endif
                </div>
            </div>

            <hr class="my-4">

            <h3 class="h5 fw-bold">Komentar</h3>
            {{-- TODO PBI-14: daftar komentar dan form tulis komentar --}}
            <p class="text-muted mb-0">Fitur komentar akan tersedia pada PBI-14.</p>
        </div>
    </div>

    @if ($bisaKelola)
        {{-- SCR-13.5 Konfirmasi Tutup Postingan --}}
        <div class="modal fade" id="modalTutup" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <h4 class="fw-bold">Tutup postingan ini?</h4>
                        <p class="text-muted">Status postingan akan berubah menjadi Ditutup dan tidak dapat diklaim lagi.</p>
                        <form method="POST" action="{{ route('forum.tutup', $postingan) }}" class="d-flex justify-content-end gap-2">
                            @csrf
                            @method('PATCH')
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-dark">Ya, tutup</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- SCR-13.6 Konfirmasi Hapus Postingan --}}
        <div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <h4 class="fw-bold">Hapus postingan ini?</h4>
                        <p class="text-muted">
                            Postingan beserta klaim dan komentarnya akan dihapus dan tidak dapat dikembalikan.
                            Postingan yang sudah memiliki klaim Disetujui tidak dapat dihapus.
                        </p>
                        <form method="POST" action="{{ route('forum.destroy', $postingan) }}" class="d-flex justify-content-end gap-2">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-dark">Ya, hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection