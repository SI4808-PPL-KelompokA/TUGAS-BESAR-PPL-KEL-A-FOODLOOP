@extends('layouts.app')

@section('title', 'Detail Listing')

@section('content')
    <x-kepala-halaman
        judul="Detail Listing"
        keterangan="Informasi lengkap makanan yang kamu bagikan."
        :kembali="route('listing.index')"
        teks-kembali="Kembali ke daftar listing"
    />

    <x-panel class="fl-kartu-isi">
        <div class="row g-4">
            <div class="col-md-5">
                @if ($listing->foto_url)
                    <img
                        src="{{ $listing->foto_url }}"
                        alt="{{ $listing->nama_makanan }}"
                        class="img-fluid rounded w-100"
                    >
                @endif
            </div>

            <div class="col-md-7">
                <div class="mb-3">
                    <span class="fl-cap">
                        {{ $listing->kategori?->nama_kategori }}
                    </span>

                    <h4 class="mt-2 mb-2">
                        {{ $listing->nama_makanan }}
                    </h4>

                    <x-status :nilai="$listing->status_listing" />
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Tipe listing</div>
                    <div>{{ $listing->tipe_harga_teks }}</div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Jumlah porsi</div>
                    <div>{{ $listing->jumlah_porsi }} porsi</div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Batas kedaluwarsa</div>
                    <div>
                        {{ \App\Support\Waktu::lengkap($listing->batas_kedaluwarsa) }}
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Titik pengambilan</div>
                    <div>
                        {{ $listing->titikPengambilan?->nama_titik ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

              
        <div class="fl-form-aksi mt-4">
            <a href="{{ route('listing.index') }}" class="btn btn-sekunder">
                Kembali
            </a>

            @if ($listing->status_listing === \App\Models\Listing::STATUS_AKTIF)
                <form
                    action="{{ route('listing.close', $listing) }}"
                    method="POST"
                    onsubmit="return confirm('Yakin ingin menutup listing ini?')"
                >
                    @csrf

                    <button type="submit" class="btn btn-danger">
                        Tutup Listing
                    </button>
                </form>
            @endif

            <form
                action="{{ route('listing.destroy', $listing) }}"
                method="POST"
                onsubmit="return confirm('Yakin ingin menghapus listing ini secara permanen?')"
            >
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-danger">
                    Hapus Listing
                </button>
            </form>
        </div>
    </x-panel>
@endsection

