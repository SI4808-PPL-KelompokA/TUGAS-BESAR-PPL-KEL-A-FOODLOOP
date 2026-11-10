@extends('layouts.tamu')

@section('title', 'Masuk')

@section('content')
    <div class="row g-0 fl-masuk">
        <div class="col-lg-6 fl-masuk-kiri">
            <div class="fl-merek">
                <span class="fl-logo">Logo</span>
                FoodLoop
            </div>

            <div class="my-auto py-5">
                <h1 class="h2 fw-bold">Makanan berlebih, sampai ke yang membutuhkan.</h1>
                <p class="text-muted mt-3">
                    FoodLoop menghubungkan pemilik makanan berlebih yang masih layak dengan penerima di sekitarnya.
                </p>
                <ul class="text-muted mt-3 ps-3">
                    <li>Mitra membagikan surplus makanan sebelum kedaluwarsa.</li>
                    <li>Penerima mencari dan mengajukan permintaan.</li>
                    <li>Relawan membantu mengantar bila diperlukan.</li>
                </ul>
            </div>

            <div class="small text-muted">Mendukung SDG 12: konsumsi dan produksi yang bertanggung jawab.</div>
        </div>

        <div class="col-lg-6 fl-masuk-kanan">
            <div class="fl-panel fl-kartu-masuk">
                <h2 class="h3 fw-bold">Masuk</h2>
                <p class="text-muted">Masuk dengan akun FoodLoop kamu.</p>

                @include('partials.pesan')

                <form method="POST" action="{{ route('login.proses') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="Input email" autocomplete="email" autofocus required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="kata_sandi" class="form-label">Kata sandi</label>
                        <div class="input-group has-validation">
                            <input type="password" id="kata_sandi" name="kata_sandi"
                                class="form-control @error('kata_sandi') is-invalid @enderror"
                                placeholder="Input kata sandi" autocomplete="current-password" required>
                            <button type="button" class="btn btn-outline-secondary" id="lihatSandi"
                                aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                            @error('kata_sandi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="ingat_saya" name="ingat_saya" value="1"
                            @checked(old('ingat_saya'))>
                        <label class="form-check-label" for="ingat_saya">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-utama w-100 py-2">Masuk</button>
                </form>

                <div class="text-center small mt-4">
                    @if (Route::has('register'))
                        <div>Belum punya akun? <a href="{{ route('register') }}" class="link-dark">Daftar</a></div>
                    @endif
                    @if (Route::has('register.mitra'))
                        <div class="mt-1">Punya usaha / acara?
                            <a href="{{ route('register.mitra') }}" class="link-dark">Daftar sebagai mitra</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('lihatSandi').addEventListener('click', function () {
            const kolom = document.getElementById('kata_sandi');
            const tampil = kolom.type === 'password';
            kolom.type = tampil ? 'text' : 'password';
            this.textContent = tampil ? 'Sembunyikan' : 'Lihat';
            this.setAttribute('aria-pressed', tampil);
        });
    </script>
@endpush
