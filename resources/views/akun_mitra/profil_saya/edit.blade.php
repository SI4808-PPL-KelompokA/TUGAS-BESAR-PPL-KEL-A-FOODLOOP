@extends('layouts.app')

@section('title', 'Profil saya')

@section('content')
    <x-kepala-halaman judul="Profil saya" keterangan="Data akun FoodLoop kamu. Nama bisa diubah di sini." />

    @include('partials.pesan')

    <x-panel class="fl-kartu-isi">
        <h2 class="fl-form-bagian">Data akun</h2>
        <dl class="fl-rincian">
            <dt>Email</dt>
            <dd>{{ $pengguna->email }}</dd>
            <dt>Peran</dt>
            <dd>{{ $pengguna->peran?->nama_peran ?? '-' }}</dd>
            <dt>Status akun</dt>
            <dd><x-status :nilai="$pengguna->status_akun" /></dd>
            <dt>Tanggal bergabung</dt>
            <dd><span class="fl-data">{{ \App\Support\Waktu::tanggal($pengguna->created_at) }}</span></dd>
        </dl>

        {{-- Judul di luar form supaya jaraknya dari rincian tetap ada (aturan :first-of-type). --}}
        <h2 class="fl-form-bagian">Ubah nama</h2>
        <form method="POST" action="{{ route('profil.update') }}" novalidate>
            @csrf
            @method('PUT')

            <label for="nama" class="form-label">Nama</label>
            <input type="text" id="nama" name="nama" value="{{ old('nama', $pengguna->nama) }}"
                class="form-control @error('nama') is-invalid @enderror" placeholder="Nama lengkap"
                maxlength="{{ \App\Models\Pengguna::MAKS_NAMA }}" autocomplete="name" required
                aria-describedby="bantuanNama @error('nama') galatNama @enderror"
                @error('nama') aria-invalid="true" @enderror>
            @error('nama')
                <div class="invalid-feedback" id="galatNama">{{ $message }}</div>
            @enderror
            <div class="form-text" id="bantuanNama">Email dan peran tidak bisa diubah sendiri. Hubungi Admin FoodLoop bila perlu.</div>

            <div class="fl-form-aksi">
                <a href="{{ route('dashboard') }}" class="btn btn-sekunder">Batal</a>
                <button type="submit" class="btn btn-utama" data-memproses="Menyimpan">Simpan perubahan</button>
            </div>
        </form>
    </x-panel>
@endsection
