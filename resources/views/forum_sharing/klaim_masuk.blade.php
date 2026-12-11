@extends('layouts.app')

@section('title', 'Klaim Masuk')

@section('content')
    <x-kepala-halaman
        judul="Klaim Masuk"
        :kembali="route('forum.aktivitas')"
    />

    @include('partials.pesan')

    <x-panel>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">
                    {{ $postingan->nama_makanan }}
                </h2>
                <div>
                    <span class="fl-cap">Sisa porsi</span>
                    <span class="fl-data">{{ $postingan->sisa_porsi }}</span>
                    <span class="fl-cap">porsi</span>
                </div>
            </div>

            <x-status :nilai="$postingan->status_postingan" />
        </div>
    </x-panel>

    <div class="mt-4">
        <x-panel judul="Daftar Klaim">
            <ul class="fl-daftar">
                @forelse ($klaimPorsi as $klaim)
                    <li>
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                <h3 class="h6 fw-bold mb-1">
                                    {{ $klaim->pengklaim->nama ?? 'Pengguna tidak ditemukan' }}
                                </h3>

                                <p class="mb-1">
                                    Jumlah porsi:
                                    <strong>{{ $klaim->jumlah_porsi }} porsi</strong>
                                </p>

                                <p class="fl-cap mb-2">
                                    Diajukan:
                                    {{ \App\Support\Waktu::lengkap($klaim->waktu_pengajuan) }}
                                </p>

                                <x-status :nilai="$klaim->status_klaim" />
                            </div>

                            @if ($klaim->status_klaim === \App\Models\KlaimPorsi::STATUS_MENUNGGU)
                                <div class="d-flex flex-wrap gap-2">
                                    <form
                                        action="{{ route('forum.klaim.setujui', [$postingan, $klaim]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Apakah kamu yakin ingin menyetujui klaim ini?')"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-utama btn-sm">
                                            Setujui
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('forum.klaim.tolak', [$postingan, $klaim]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Apakah kamu yakin ingin menolak klaim ini?')"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </li>
                @empty
                    <li>
                        <x-kosong judul="Belum ada klaim masuk" ikon="hati">
                            Belum ada pengguna yang mengajukan klaim pada postingan ini.
                        </x-kosong>
                    </li>
                @endforelse
            </ul>
        </x-panel>
    </div>
@endsection