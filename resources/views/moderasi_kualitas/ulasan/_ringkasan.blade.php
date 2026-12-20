<x-panel judul="Rating dan Ulasan" class="mb-4">
    @if ($ringkasan['jumlah_ulasan'] === 0)
        <x-kosong judul="Belum ada ulasan" ikon="kotak">
            Ulasan dari penerima akan ditampilkan di sini.
        </x-kosong>
    @else
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="fs-2 fw-bold">
                {{ number_format($ringkasan['rata_rata'], 1, ',', '.') }}/5
            </div>

            <div>
                <div class="text-warning fs-5">
                    @for ($i = 1; $i <= 5; $i++)
                        {!! $i <= round($ringkasan['rata_rata']) ? '&#9733;' : '&#9734;' !!}
                    @endfor
                </div>

                <div class="fl-data">
                    Berdasarkan {{ $ringkasan['jumlah_ulasan'] }} ulasan
                </div>
            </div>
        </div>

        <h6 class="fw-bold mb-3">Ulasan terbaru</h6>

        @foreach ($ringkasan['ulasan_terbaru'] as $item)
            <div class="fl-daftar">
                <div class="fl-daftar-isi">
                    <div class="fl-daftar-judul">
                        {{ $item->penerima?->nama ?? 'Penerima' }}
                    </div>

                    <div class="text-warning mb-2">
                        @for ($i = 1; $i <= 5; $i++)
                            {!! $i <= $item->rating ? '&#9733;' : '&#9734;' !!}
                        @endfor

                        <span class="fl-data">
                            ({{ $item->rating }}/5)
                        </span>
                    </div>

                    <div class="fl-daftar-ket">
                        {{ $item->teks_ulasan ?: 'Tidak ada komentar.' }}
                    </div>

                    <div class="fl-data mt-2">
                        {{ \App\Support\Waktu::lengkap($item->waktu_ulasan) }}
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</x-panel>