@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">Laporkan Masalah</h4>
                </div>

                <div class="card-body">
                    <p class="form-text">
                        Sampaikan laporan apabila ditemukan masalah pada objek ini.
                    </p>

                    <form action="{{ route('laporan-masalah.store') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          novalidate>
                        @csrf

                        <input type="hidden" name="jenis_objek" value="{{ $jenisObjek }}">
                        <input type="hidden" name="id_objek" value="{{ $idObjek }}">

                        <div class="mb-3">
                            <label class="form-label">Jenis Objek</label>
                            <input type="text" class="form-control"
                                   value="{{ $jenisObjek }}" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">ID Objek</label>
                            <input type="text" class="form-control"
                                   value="{{ $idObjek }}" disabled>
                        </div>

                        <div class="mb-3">
                            <label for="kategori_masalah" class="form-label">
                                Kategori Masalah
                            </label>

                            <select name="kategori_masalah" id="kategori_masalah"
                                    class="form-select @error('kategori_masalah') is-invalid @enderror"
                                    required>
                                <option value="">Pilih kategori masalah</option>

                                <option value="Kedaluwarsa"
                                    @selected(old('kategori_masalah') === 'Kedaluwarsa')>
                                    Kedaluwarsa
                                </option>

                                <option value="Tidak sesuai"
                                    @selected(old('kategori_masalah') === 'Tidak sesuai')>
                                    Tidak sesuai
                                </option>

                                <option value="Spam"
                                    @selected(old('kategori_masalah') === 'Spam')>
                                    Spam
                                </option>
                            </select>

                            @error('kategori_masalah')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        @if ($jenisObjek !== \App\Models\LaporanMasalah::OBJEK_POSTINGAN_SHARING)
                            <div class="mb-3">
                                <label for="deskripsi_masalah" class="form-label">
                                    Deskripsi Masalah
                                </label>

                                <textarea name="deskripsi_masalah"
                                          id="deskripsi_masalah"
                                          class="form-control @error('deskripsi_masalah') is-invalid @enderror"
                                          rows="4"
                                          placeholder="Jelaskan masalah yang ditemukan...">{{ old('deskripsi_masalah') }}</textarea>

                                @error('deskripsi_masalah')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="bukti_foto" class="form-label">
                                Bukti Foto

                                @if ($jenisObjek === \App\Models\LaporanMasalah::OBJEK_POSTINGAN_SHARING)
                                    <span class="text-danger">*</span>
                                @endif
                            </label>

                            <input type="file" name="bukti_foto" id="bukti_foto"
                                   class="form-control @error('bukti_foto') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png"
                                   @required($jenisObjek === \App\Models\LaporanMasalah::OBJEK_POSTINGAN_SHARING)>

                            @error('bukti_foto')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror

                            <div class="form-text">
                                Format JPG, JPEG, atau PNG. Maksimal 5 MB.
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ url()->previous() }}"
                               class="btn btn-secondary">
                                Kembali
                            </a>

                            <button type="submit" class="btn btn-primary">
                                Kirim Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@if ($errors->any() || session('galat'))
    @include('moderasi_kualitas._popup_pesan')
@elseif (session('sukses'))
    <div class="modal fade"
         id="modalLaporanBerhasil"
         tabindex="-1"
         aria-labelledby="judulLaporanBerhasil"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">

                    <div class="text-success mb-3"
                         style="font-size: 56px;"
                         aria-hidden="true">
                        &#10003;
                    </div>

                    <h5 class="fw-bold mb-3"
                        id="judulLaporanBerhasil">
                        Laporan Berhasil Dikirim
                    </h5>

                    <p class="form-text mb-4">
                        {{ session('sukses') }}
                        Laporan Anda akan ditinjau oleh Admin FoodLoop.
                    </p>

                    <button type="button"
                            class="btn btn-success px-5"
                            data-bs-dismiss="modal">
                        OK
                    </button>

                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            const modalElement = document.getElementById('modalLaporanBerhasil');

            if (modalElement && window.bootstrap) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            }
        });
    </script>
@endif
@endsection
