@extends('layouts.tamu')

@section('title', 'Masuk')

@section('content')
    <div class="row g-0 fl-masuk">
        <div class="col-lg-6 fl-masuk-kiri">
            <img src="{{ asset('img/ikon.png') }}" alt="" class="fl-masuk-hias" width="340" height="376">

            <img src="{{ asset('img/logo.png') }}" alt="FoodLoop" class="fl-masuk-logo" width="190" height="63">

            <div class="fl-masuk-pesan fl-muncul">
                <h1>Makanan berlebih, sampai ke yang membutuhkan.</h1>
                <p>FoodLoop menghubungkan pemilik makanan berlebih yang masih layak dengan penerima di sekitarnya.</p>
                <ul class="fl-masuk-alur">
                    <li>Mitra membagikan surplus makanan sebelum kedaluwarsa.</li>
                    <li>Penerima mencari dan mengajukan permintaan.</li>
                    <li>Relawan membantu mengantar bila diperlukan.</li>
                </ul>
            </div>

            <div class="fl-masuk-kaki">Mendukung SDG 12: konsumsi dan produksi yang bertanggung jawab.</div>
        </div>

        <div class="col-lg-6 fl-masuk-kanan">
            <div class="fl-panel fl-kartu-masuk fl-muncul kedua">
                <h2>Masuk</h2>
                <p class="text-muted mb-4">Masuk dengan akun FoodLoop kamu.</p>

                @include('partials.pesan')

                <form method="POST" action="{{ route('login.proses') }}" id="formMasuk" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="nama@email.com" autocomplete="email" autofocus required
                            @error('email') aria-describedby="galatEmail" @enderror>
                        @error('email')
                            <div class="invalid-feedback" id="galatEmail">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="kata_sandi" class="form-label">Kata sandi</label>
                        <div class="input-group has-validation">
                            <input type="password" id="kata_sandi" name="kata_sandi"
                                class="form-control @error('kata_sandi') is-invalid @enderror"
                                placeholder="Kata sandi kamu" autocomplete="current-password" required
                                @error('kata_sandi') aria-describedby="galatSandi" @enderror>
                            <button type="button" class="btn btn-sekunder" id="lihatSandi"
                                aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                            @error('kata_sandi')
                                <div class="invalid-feedback" id="galatSandi">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" class="form-check-input" id="ingat_saya" name="ingat_saya" value="1"
                            @checked(old('ingat_saya'))>
                        <label class="form-check-label" for="ingat_saya">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-utama btn-lg w-100" id="tombolMasuk">Masuk</button>
                </form>

                @if (Route::has('register') || Route::has('register.mitra'))
                    <div class="text-center small mt-4">
                        @if (Route::has('register'))
                            <div>Belum punya akun? <a href="{{ route('register') }}" class="fw-bold">Daftar</a></div>
                        @endif
                        @if (Route::has('register.mitra'))
                            <div class="mt-1">Punya usaha / acara?
                                <a href="{{ route('register.mitra') }}" class="fw-bold">Daftar sebagai mitra</a>
                            </div>
                        @endif
                    </div>
                @endif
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
            this.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        // Cegah kirim ganda dan beri tahu bahwa sedang diproses.
        document.getElementById('formMasuk').addEventListener('submit', function () {
            const tombol = document.getElementById('tombolMasuk');
            tombol.classList.add('memproses');
            tombol.textContent = 'Memproses...';
        });
    </script>
@endpush
