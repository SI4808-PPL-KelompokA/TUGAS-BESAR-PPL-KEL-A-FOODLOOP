@extends('layouts.app')

@section('title', 'Profil Mitra - ' . $mitra->nama_mitra)

@section('content')
    <x-kepala-halaman judul="Profil Mitra" />

    @include('partials.pesan')

    @php
        $aktif = $mitra->status_mitra === \App\Models\Mitra::STATUS_TERVERIFIKASI;
        $inisial = collect(preg_split('/\s+/', trim($mitra->nama_mitra)))
            ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    @endphp

    {{-- Profil usaha + tombol ikuti --}}
    <div class="mb-3">
        <x-panel judul="Profil usaha">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div class="d-flex gap-3">
                    <div class="border rounded bg-light fw-bold d-flex align-items-center justify-content-center px-4 py-3 align-self-start">
                        {{ $inisial }}
                    </div>
                    <div>
                        <h2 class="h4 mb-1">
                            {{ $mitra->nama_mitra }}
                            <x-status :nilai="$mitra->status_mitra" />
                        </h2>
                        <div>{{ $mitra->jenis_mitra }}</div>
                        <div class="text-muted">{{ $mitra->alamat }}</div>
                    </div>
                </div>

                <div class="col-12 col-lg-3">
                    @if (! $aktif)
                        <p class="text-muted mb-0">Mitra ini sedang ditangguhkan, sehingga tidak dapat diikuti.</p>
                    @elseif ($diikuti)
                        <button type="button" class="btn btn-sekunder w-100" disabled>
                            <x-ikon nama="centang" /> Diikuti
                        </button>
                        <p class="small text-muted mt-2 mb-1">Anda menerima notifikasi listing baru dari mitra ini di FoodLoop.</p>
                        <button type="button" class="btn btn-link p-0" data-bs-toggle="modal" data-bs-target="#modalBerhenti">
                            Berhenti mengikuti
                        </button>
                    @else
                        <form method="POST" action="{{ route('mitra.ikuti', $mitra) }}">
                            @csrf
                            <button type="submit" class="btn btn-utama w-100">
                                <x-ikon nama="tambah" /> Ikuti
                            </button>
                        </form>
                        <p class="small text-muted mt-2 mb-0">Ikuti mitra untuk menerima notifikasi saat ada listing makanan baru.</p>
                    @endif
                </div>
            </div>
        </x-panel>
    </div>

    {{-- Banner informasi --}}
    <div class="alert alert-light border mb-3" role="note">
        @if ($diikuti)
            <div class="fw-semibold">Anda mengikuti mitra ini</div>
            <div class="small">Notifikasi khusus listing baru dari mitra ini akan muncul di menu Notif.</div>
        @else
            <div class="fw-semibold">Jangan lewatkan makanan baru dari mitra ini</div>
            <div class="small">Notifikasi khusus listing baru akan muncul di menu Notif setelah Anda memilih Ikuti.</div>
        @endif
    </div>

    <div class="row g-3">
        {{-- Makanan tersedia --}}
        <div class="col-lg-8">
            <x-panel judul="Makanan tersedia">
                <p class="mb-3"><span class="fl-cap">{{ $listingAktif->count() }} listing aktif</span></p>

                @forelse ($listingAktif as $l)
                    @php
                        $tipe = $l->tipe_listing === 'Diskon' && $l->harga
                            ? 'Diskon - Rp' . number_format($l->harga, 0, ',', '.')
                            : ($l->tipe_listing ?? 'Gratis');
                    @endphp
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">{{ $l->nama_makanan ?? ($l->kategori?->nama_kategori ?? 'Makanan') }}</div>
                                @if ($l->nama_makanan && $l->kategori)
                                    <div class="small text-muted">{{ $l->kategori->nama_kategori }}</div>
                                @endif
                                <div>Tersisa <span class="fl-data">{{ $l->jumlah_porsi }}</span> porsi</div>
                                @if ($l->batas_kedaluwarsa)
                                    <div class="small text-muted">
                                        Batas ambil: {{ \App\Support\Waktu::lengkap(\Illuminate\Support\Carbon::parse($l->batas_kedaluwarsa)) }}
                                    </div>
                                @endif
                            </div>
                            <span class="fl-cap">{{ $tipe }}</span>
                        </div>
                        @if ($aktif)
                            <div class="text-end mt-2">
                                @if (auth()->user()?->peran?->nama_peran === \App\Models\Peran::PENERIMA)<a href="{{ route('laporan-masalah.create', ['jenis_objek' => \App\Models\LaporanMasalah::OBJEK_LISTING, 'id_objek' => $l->id_listing]) }}" class="btn btn-outline-danger btn-sm">Laporkan Listing</a>@endif
                                <a href="{{ route('permintaan.create', $l) }}" class="btn btn-sekunder btn-sm">Ajukan permintaan</a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum ada listing aktif dari mitra ini.</p>
                @endforelse
            </x-panel>
            <div class="mt-3">
                @include('moderasi_kualitas.ulasan._ringkasan', ['ringkasan' => \App\Models\Ulasan::ringkasanDonatur($mitra->id_pengguna)])
            </div>
        </div>

        {{-- Informasi mitra --}}
        <div class="col-lg-4">
            <x-panel judul="Informasi mitra">
                <div class="fw-semibold small mb-1">Lokasi pengambilan</div>
                @forelse ($daftarTitik as $t)
                    <dl class="fl-rincian mb-2">
                        <dt>{{ $t->nama_titik }}</dt>
                        <dd>
                            {{ $t->alamat }}@if ($t->patokan) ({{ $t->patokan }})@endif
                            @if ($t->url_peta)
                                <br><a href="{{ $t->url_peta }}" class="fl-tautan-peta" target="_blank" rel="noopener">Lihat lokasi di peta</a>
                            @endif
                        </dd>
                    </dl>
                @empty
                    <p class="text-muted small">Belum ada titik pengambilan.</p>
                @endforelse

                <hr>
                <div class="fw-semibold small mb-1">Jadwal surplus rutin</div>
                @forelse ($daftarJadwal as $j)
                    <dl class="fl-rincian mb-1">
                        <dt>{{ $j->hari }}</dt>
                        <dd><span class="fl-data">{{ substr($j->jam, 0, 5) }}</span> - sekitar {{ $j->estimasi_porsi }} porsi</dd>
                    </dl>
                @empty
                    <p class="text-muted small mb-0">Belum ada jadwal rutin.</p>
                @endforelse
            </x-panel>
        </div>
    </div>

    @if ($aktif && $diikuti)
        @include('pencarian_permintaan.mitra._modal_berhenti')
    @endif
@endsection
