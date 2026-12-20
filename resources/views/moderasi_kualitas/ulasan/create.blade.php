
@extends('layouts.app')

@section('title', 'Beri Ulasan Donatur')

@section('content')
    <x-kepala-halaman
        judul="Beri Ulasan Donatur"
        keterangan="Bagikan pengalaman kamu setelah menerima makanan dari donatur."
    />

    @include('moderasi_kualitas._popup_pesan')

    <x-panel judul="Informasi pickup" class="mb-4">
        <div class="fw-semibold mb-2">
            {{ $pickup->permintaan?->listing?->nama_makanan ?? 'Makanan' }}
        </div>

        <p class="mb-1">
            Donatur:
            {{ $pickup->permintaan?->listing?->mitra?->nama_mitra ?? '-' }}
        </p>

        <p class="mb-0">
            Waktu pickup:
            <span class="fl-data">
                {{ $pickup->slot_waktu ? \App\Support\Waktu::lengkap($pickup->slot_waktu) : '-' }}
            </span>
        </p>
    </x-panel>

    <x-panel judul="Formulir ulasan">
        <form
            action="{{ route('ulasan.store', $pickup->id_jadwal_pickup) }}"
            method="POST"
            novalidate
        >
            @csrf

            <div class="mb-3">
                <label for="rating" class="form-label">
                    Rating
                </label>

                <select
                    name="rating"
                    id="rating"
                    class="form-select @error('rating') is-invalid @enderror"
                    required
                >
                    <option value="">Pilih rating</option>

                    @for ($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}" @selected(old('rating') == $i)>
                            {{ $i }} dari 5
                        </option>
                    @endfor
                </select>

                @error('rating')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="teks_ulasan" class="form-label">
                    Tulis Ulasan (Opsional)
                </label>

                <textarea
                    name="teks_ulasan"
                    id="teks_ulasan"
                    class="form-control @error('teks_ulasan') is-invalid @enderror"
                    rows="4"
                    placeholder="Bagikan pengalaman kamu..."
                >{{ old('teks_ulasan') }}</textarea>

                @error('teks_ulasan')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="fl-form-aksi">
                <a
                    href="{{ route('ulasan.index') }}"
                    class="btn btn-sekunder"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="btn btn-utama"
                    data-memproses="Mengirim..."
                >
                    Kirim Ulasan
                </button>
            </div>
        </form>
    </x-panel>
@endsection
