@extends('layouts.app')

@section('content')
    <x-kepala-halaman
        judul="Detail Postingan"
        :kembali="route('forum.index')"
    />

    @include('partials.pesan')

    <div class="card">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    @if ($postingan->foto_url)
                        <img src="{{ $postingan->foto_url }}"
                             alt="{{ $postingan->nama_makanan }}"
                             class="img-fluid w-100">
                    @else
                        <div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center text-muted">
                            Foto makanan
                        </div>
                    @endif
                </div>

                <div class="col-md-6">
                    <h2 class="h4 fw-bold">
                        {{ $postingan->nama_makanan }}
                    </h2>

                    <div class="mb-3">
                        <x-status :nilai="$postingan->status_postingan" />
                    </div>

                    <dl class="fl-rincian">
                        <dt>Sisa Porsi</dt>
                        <dd>{{ $postingan->sisa_porsi }} porsi</dd>

                        <dt>Lokasi</dt>
                        <dd>{{ $postingan->lokasi_pengambilan }}</dd>

                        <dt>Batas Waktu</dt>
                        <dd>
                            {{ \App\Support\Waktu::lengkap($postingan->batas_waktu) }}
                        </dd>

                        <dt>Diunggah oleh</dt>
                        <dd>
                            @if ($adalahPemilik)
                                Saya ({{ $postingan->pengunggah->nama }})
                            @else
                                {{ $postingan->pengunggah->nama }}
                            @endif
                        </dd>
                    </dl>

                    @if ($bisaKelola)
                        <div class="d-flex flex-wrap gap-2 mt-3 mb-2">
                            <a href="{{ route('forum.edit', $postingan) }}"
                               class="btn btn-outline-secondary">
                                Ubah Postingan
                            </a>

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTutup">
                                Tutup Postingan
                            </button>

                            <button type="button"
                                    class="btn btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalHapus">
                                Hapus Postingan
                            </button>
                        </div>

                        {{-- TODO PBI-15: sambungkan ke halaman Klaim Masuk (beserta jumlah klaim) --}}
                        <a class="btn btn-dark disabled" aria-disabled="true">
                            Lihat Klaim Masuk
                        </a>
                    @endif
                </div>
            </div>

            <hr class="my-4">

            <h3 class="h5 fw-bold">Komentar</h3>
            {{-- TODO PBI-14: daftar komentar dan form tulis komentar --}}
            <p class="text-muted mb-0">
                Fitur komentar akan tersedia pada PBI-14.
            </p>
        </div>
    </div>

    @if ($bisaKelola)
        {{-- SCR-13.5 Konfirmasi Tutup Postingan --}}
        <div class="modal fade" id="modalTutup" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <h4 class="fw-bold">Tutup postingan ini?</h4>

                        <p class="text-muted">
                            Status postingan akan berubah menjadi Ditutup
                            dan tidak dapat diklaim lagi.
                        </p>

                        <form method="POST"
                              action="{{ route('forum.tutup', $postingan) }}"
                              class="d-flex justify-content-end gap-2">
                            @csrf
                            @method('PATCH')

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit" class="btn btn-dark">
                                Ya, tutup
                            </button>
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
                            Postingan beserta klaim dan komentarnya akan
                            dihapus dan tidak dapat dikembalikan.
                            Postingan yang sudah memiliki klaim Disetujui
                            tidak dapat dihapus.
                        </p>

                        <form method="POST"
                              action="{{ route('forum.destroy', $postingan) }}"
                              class="d-flex justify-content-end gap-2">
                            @csrf
                            @method('DELETE')

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit" class="btn btn-bahaya">
                                Ya, hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
