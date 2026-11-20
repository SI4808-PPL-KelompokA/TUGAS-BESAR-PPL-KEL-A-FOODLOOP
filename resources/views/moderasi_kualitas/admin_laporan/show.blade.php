@extends('layouts.app')

@section('title', 'Detail Laporan Masalah')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Detail Laporan Masalah</h3>
            <p class="text-muted mb-0">
                Laporan #{{ $laporan->id_laporan_masalah }}
            </p>
        </div>

        <a href="{{ route('laporan-masalah.index') }}"
           class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    @include('partials.pesan')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Informasi Laporan</h5>
                </div>

                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">Pelapor</div>
                        <div class="col-md-8">
                            {{ $laporan->pelapor?->nama ?? 'Pengguna tidak ditemukan' }}
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">Jenis Objek</div>
                        <div class="col-md-8">{{ $laporan->jenis_objek }}</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">ID Objek</div>
                        <div class="col-md-8">{{ $laporan->id_objek }}</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">Kategori Masalah</div>
                        <div class="col-md-8">{{ $laporan->kategori_masalah }}</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">Deskripsi</div>
                        <div class="col-md-8">
                            {{ $laporan->deskripsi_masalah ?: '-' }}
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 text-muted">Waktu Laporan</div>
                        <div class="col-md-8">
                            {{ $laporan->waktu_laporan?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 text-muted">Status</div>
                        <div class="col-md-8">
                            {{ $laporan->status_laporan }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Bukti Foto</h5>
                </div>

                <div class="card-body">
                    @if ($laporan->bukti_foto)
                        <a href="{{ asset('storage/' . $laporan->bukti_foto) }}"
                           target="_blank"
                           rel="noopener noreferrer">
                            <img
                                src="{{ asset('storage/' . $laporan->bukti_foto) }}"
                                alt="Bukti laporan"
                                class="img-fluid rounded"
                                style="max-height: 400px;"
                            >
                        </a>
                    @else
                        <p class="text-muted mb-0">Tidak ada bukti foto.</p>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Tindak Lanjut Laporan</h5>
                </div>

                <div class="card-body">
                    <form
                        action="{{ route('laporan-masalah.tindak-lanjuti', $laporan->id_laporan_masalah) }}"
                        method="POST"
                    >
                        @csrf

                        <div class="mb-3">
                            <label for="status_laporan" class="form-label">
                                Status Laporan
                            </label>

                            <select
                                name="status_laporan"
                                id="status_laporan"
                                class="form-select @error('status_laporan') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih status</option>

                                <option value="Ditinjau"
                                    @selected(old('status_laporan', $laporan->status_laporan) === 'Ditinjau')>
                                    Ditinjau
                                </option>

                                <option value="Ditindaklanjuti"
                                    @selected(old('status_laporan', $laporan->status_laporan) === 'Ditindaklanjuti')>
                                    Ditindaklanjuti
                                </option>

                                <option value="Ditolak"
                                    @selected(old('status_laporan', $laporan->status_laporan) === 'Ditolak')>
                                    Ditolak
                                </option>
                            </select>

                            @error('status_laporan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="jenis_tindakan" class="form-label">
                                Jenis Tindakan
                            </label>

                            <input
                                type="text"
                                name="jenis_tindakan"
                                id="jenis_tindakan"
                                class="form-control @error('jenis_tindakan') is-invalid @enderror"
                                value="{{ old('jenis_tindakan') }}"
                                placeholder="Contoh: Pemeriksaan laporan"
                                maxlength="255"
                                required
                            >

                            @error('jenis_tindakan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if (in_array($laporan->jenis_objek, [
                            \App\Models\LaporanMasalah::OBJEK_LISTING,
                            \App\Models\LaporanMasalah::OBJEK_AKUN,
                        ], true))
                            <div class="mb-3">
                                <label for="aksi_penangguhan" class="form-label">
                                    Tindakan Penangguhan
                                </label>

                                <select
                                    name="aksi_penangguhan"
                                    id="aksi_penangguhan"
                                    class="form-select @error('aksi_penangguhan') is-invalid @enderror"
                                    required
                                >
                                    <option value="tidak_ada"
                                        @selected(old('aksi_penangguhan', 'tidak_ada') === 'tidak_ada')>
                                        Tidak menangguhkan objek
                                    </option>

                                    <option value="tangguhkan"
                                        @selected(old('aksi_penangguhan') === 'tangguhkan')>
                                        Tangguhkan objek yang dilaporkan
                                    </option>
                                </select>

                                @error('aksi_penangguhan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="balasan_pelapor" class="form-label">
                                Balasan kepada Pelapor
                            </label>

                            <textarea
                                name="balasan_pelapor"
                                id="balasan_pelapor"
                                class="form-control @error('balasan_pelapor') is-invalid @enderror"
                                rows="4"
                                placeholder="Tuliskan hasil pemeriksaan atau tanggapan kepada pelapor..."
                            >{{ old('balasan_pelapor') }}</textarea>

                            @error('balasan_pelapor')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Simpan Tindak Lanjut
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Riwayat Tindak Lanjut</h5>
                </div>

                <div class="card-body">
                    @forelse ($laporan->tindakLanjut as $tindak)
                        <div class="border-bottom pb-3 mb-3">
                            <div class="fw-semibold">
                                {{ $tindak->jenis_tindakan }}
                            </div>

                            <div class="small text-muted mb-2">
                                Admin: {{ $tindak->admin?->nama ?? '-' }}
                            </div>

                            @if ($tindak->objek_ditangguhkan)
                                <div class="small">
                                    Objek: {{ $tindak->objek_ditangguhkan }}
                                </div>
                            @endif

                            <div class="small">
                                @if ($tindak->id_objek_ditangguhkan)
                                    ID Objek: {{ $tindak->id_objek_ditangguhkan }}
                                @endif
                            </div>

                            @if ($tindak->balasan_pelapor)
                                <div class="mt-2">
                                    {{ $tindak->balasan_pelapor }}
                                </div>
                            @endif

                            <div class="small text-muted mt-2">
                                {{ $tindak->waktu_tindak_lanjut?->format('d/m/Y H:i') ?? '-' }}
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">
                            Belum ada tindak lanjut untuk laporan ini.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
