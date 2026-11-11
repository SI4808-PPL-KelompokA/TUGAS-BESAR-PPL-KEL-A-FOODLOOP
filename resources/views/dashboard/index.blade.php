@extends('layouts.app')

@section('title', $judul)

@section('content')
    <x-kepala-halaman :judul="$judul" :keterangan="'Halo, '.auth()->user()->nama.'. Ini ringkasan hari ini.'" />

    @include('partials.pesan')

    @if ($peran === \App\Models\Peran::MITRA)
        {{-- Langkah terpenting Mitra: data usaha harus lengkap dan terverifikasi sebelum bisa membuat listing. --}}
        <x-panel class="fl-langkah mb-4">
            <div class="fl-langkah-isi">
                <span class="fl-cap">Status verifikasi akun</span>
                @if ($statusMitra)
                    <x-status :nilai="$statusMitra" />
                @else
                    <span class="fw-bold">Data usaha belum diisi</span>
                @endif
            </div>
            @unless ($statusMitra === 'Terverifikasi')
                <p class="fl-langkah-teks">
                    @if ($statusMitra === 'Menunggu verifikasi')
                        Data usahamu sedang ditinjau Admin. Kamu bisa membuat listing setelah terverifikasi.
                    @else
                        Lengkapi data usaha, lalu Admin akan memverifikasinya. Setelah itu kamu bisa membuat listing.
                    @endif
                </p>
            @endunless
            @if (! $statusMitra && Route::has('profil-mitra.edit'))
                <a href="{{ route('profil-mitra.edit') }}" class="btn btn-utama btn-sm">Lengkapi data usaha</a>
            @endif
        </x-panel>
    @endif

    <div class="fl-statistik-baris mb-4">
        @foreach ($statistik as [$label, $angka, $ikon])
            <x-statistik :label="$label" :angka="$angka" :ikon="$ikon" />
        @endforeach
    </div>

    <div class="row g-4">
        @foreach ($panel as [$judulPanel, $ikonPanel, $kosong])
            <div class="col-12 col-xl-6">
                <x-panel :judul="$judulPanel" class="h-100">
                    <x-kosong :judul="$kosong['judul']" :ikon="$ikonPanel">{{ $kosong['teks'] }}</x-kosong>
                </x-panel>
            </div>
        @endforeach
    </div>
@endsection
