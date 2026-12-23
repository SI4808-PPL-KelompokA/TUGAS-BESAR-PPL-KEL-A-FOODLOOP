@extends('layouts.app')

@section('title', 'Tugas Pengantaran')

@section('content')
    <x-kepala-halaman judul="Tugas Pengantaran"
        keterangan="Ambil tugas pengantaran donasi yang tersedia dan perbarui status pengantaran hingga selesai." />

    @include('partials.pesan')

    <div class="fl-statistik-baris mb-4">
        <x-statistik label="Tugas tersedia" :angka="$tugasTersedia->count()" ikon="kotak" />
        <x-statistik label="Sedang diantar" :angka="$tugasSaya->where('status_pengantaran', 'Diambil')->count()" ikon="sepeda" />
        <x-statistik label="Pengantaran selesai" :angka="$tugasSaya->where('status_pengantaran', 'Selesai')->count()" ikon="lokasi" />
    </div>

    <div class="row g-4">
        <div class="col-12">
            <x-panel judul="Daftar tugas tersedia">
                @if ($tugasTersedia->isEmpty())
                    <x-kosong judul="Belum ada tugas pengantaran tersedia" ikon="sepeda">
                        Tugas baru akan otomatis muncul di sini setelah donatur menyetujui jadwal pickup.
                    </x-kosong>
                @else
                    <div class="fl-tabel mt-3">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tugas</th>
                                    <th>Makanan</th>
                                    <th>Slot waktu</th>
                                    <th>Titik pengambilan</th>
                                    <th>Donatur</th>
                                    <th>Penerima</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tugasTersedia as $tugas)
                                    <tr>
                                        <td class="fl-data">#{{ $tugas->id_tugas }}</td>
                                        <td>{{ $tugas->jadwalPickup?->permintaan?->listing?->nama_makanan ?? '-' }} <span class="fl-data">({{ $tugas->jadwalPickup?->permintaan?->jumlah_porsi ?? 0 }} porsi)</span></td>
                                        <td class="fl-data">{{ \App\Support\Waktu::lengkap($tugas->jadwalPickup?->slot_waktu) }}</td>
                                        <td>
                                            <div class="fw-bold">{{ $tugas->jadwalPickup?->titikPengambilan?->nama_titik ?? '-' }}</div>
                                            <div class="small text-muted">{{ $tugas->jadwalPickup?->titikPengambilan?->alamat ?? '' }}</div>
                                        </td>
                                        <td>{{ $tugas->jadwalPickup?->donatur?->nama ?? '-' }}</td>
                                        <td>{{ $tugas->jadwalPickup?->penerima?->nama ?? '-' }}</td>
                                        <td><x-status :nilai="$tugas->status_pengantaran" /></td>
                                        <td class="text-end">
                                            <form action="{{ route('pickup.pengantaran.ambil', $tugas) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sekunder btn-sm">Ambil tugas</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <div class="col-12">
            <x-panel judul="Riwayat & tugas pengantaran saya">
                @if ($tugasSaya->isEmpty())
                    <x-kosong judul="Anda belum mengambil tugas pengantaran" ikon="kotak">
                        Pilih tugas pada daftar di atas untuk mulai membantu pengantaran makanan.
                    </x-kosong>
                @else
                    <div class="fl-tabel mt-3">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tugas</th>
                                    <th>Makanan</th>
                                    <th>Slot waktu</th>
                                    <th>Titik pengambilan</th>
                                    <th>Penerima</th>
                                    <th>Kode pickup</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tugasSaya as $tugas)
                                    <tr>
                                        <td class="fl-data">#{{ $tugas->id_tugas }}</td>
                                        <td>{{ $tugas->jadwalPickup?->permintaan?->listing?->nama_makanan ?? '-' }} <span class="fl-data">({{ $tugas->jadwalPickup?->permintaan?->jumlah_porsi ?? 0 }} porsi)</span></td>
                                        <td class="fl-data">{{ \App\Support\Waktu::lengkap($tugas->jadwalPickup?->slot_waktu) }}</td>
                                        <td>{{ $tugas->jadwalPickup?->titikPengambilan?->nama_titik ?? '-' }}</td>
                                        <td>{{ $tugas->jadwalPickup?->penerima?->nama ?? '-' }}</td>
                                        <td class="fl-data">{{ $tugas->jadwalPickup?->konfirmasiSerahTerima?->kode_pickup ?? '-' }}</td>
                                        <td><x-status :nilai="$tugas->status_pengantaran" /></td>
                                        <td class="text-end">
                                            @if ($tugas->status_pengantaran === 'Diambil')
                                                <form action="{{ route('pickup.pengantaran.selesai', $tugas) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sekunder btn-sm">Selesaikan pengantaran</button>
                                                </form>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
@endsection