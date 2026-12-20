@extends('layouts.app')

@section('title', 'Katalog Makanan')

@section('content')
    <x-kepala-halaman
        judul="Katalog Makanan"
        keterangan="Temukan makanan berlebih yang tersedia dari mitra FoodLoop."
    />

    <x-panel judul="Cari makanan" class="mb-4">
        <form
            action="{{ route('cari.index') }}"
            method="GET"
        >
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="cari" class="form-label">
                        Nama makanan
                    </label>

                    <input
                        type="text"
                        name="cari"
                        id="cari"
                        class="form-control"
                        placeholder="Cari nama makanan..."
                        value="{{ $kataKunci }}"
                    >
                </div>

                <div class="col-md-4">
                    <label for="kategori" class="form-label">
                        Kategori makanan
                    </label>

                    <select
                        name="kategori"
                        id="kategori"
                        class="form-select"
                    >
                        <option value="">Semua kategori</option>

                        @foreach ($daftarKategori as $kategori)
                            <option
                                value="{{ $kategori->id_kategori_makanan }}"
                                @selected(
                                    (string) $kategoriDipilih ===
                                    (string) $kategori->id_kategori_makanan
                                )
                            >
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-utama">
                        Cari
                    </button>

                    <a
                        href="{{ route('cari.index') }}"
                        class="btn btn-sekunder"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </x-panel>

    <x-panel judul="Makanan tersedia">
    @if ($daftarListing->isEmpty())
         @if (blank($kataKunci) && blank($kategoriDipilih))
        <x-kosong judul="Belum ada makanan tersedia" ikon="kotak">
            Saat ini belum ada makanan yang tersedia. Coba cek kembali nanti.
        </x-kosong>
    @else
        <x-kosong judul="Makanan tidak ditemukan" ikon="kotak">
            Coba gunakan kata kunci atau kategori yang berbeda.
        </x-kosong>
    @endif
    @endif
    </x-panel>
@endsection
