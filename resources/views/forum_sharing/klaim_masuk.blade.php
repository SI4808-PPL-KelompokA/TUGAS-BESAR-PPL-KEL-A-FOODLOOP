@extends('layouts.app')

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
                <p class="text-muted mb-1">
                    Sisa porsi: {{ $postingan->sisa_porsi }} porsi
                </p>
            </div>

            <x-status :nilai="$postingan->status_postingan" />
        </div>
    </x-panel>

    <div class="mt-4">
        <h2 class="h5 fw-bold mb-3">Daftar Klaim</h2>

        @forelse ($klaimPorsi as $klaim)
            <x-panel>
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h3 class="h6 fw-bold mb-1">
                            {{ $klaim->pengklaim->nama ?? 'Pengguna tidak ditemukan' }}
                        </h3>

                        <p class="mb-1">
                            Jumlah porsi:
                            <strong>{{ $klaim->jumlah_porsi }} porsi</strong>
                        </p>

                        <p class="text-muted small mb-2">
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

                                <button type="submit" class="btn btn-success btn-sm">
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
            </x-panel>
        @empty
            <x-panel>
                <div class="text-center py-4">
                    <h3 class="h6 fw-bold">Belum Ada Klaim Masuk</h3>
                    <p class="text-muted mb-0">
                        Belum ada pengguna yang mengajukan klaim pada postingan ini.
                    </p>
                </div>
            </x-panel>
        @endforelse
    </div>
@endsection
