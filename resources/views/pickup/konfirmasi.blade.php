@extends('layouts.app') <!-- Ini layout utama dari branch main -->

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Komponen Kartu (Card) standar dari PM -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white text-center py-3">
                    <h5 class="mb-0 fw-bold">Konfirmasi Kode Pickup</h5>
                </div>
                <div class="card-body p-4">
                    
                    <!-- Alert Notifikasi -->
                    @if(session('success'))
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <div>{{ session('success') }}</div>
                        </div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    <p class="text-muted text-center mb-4">
                        Masukkan kode unik yang ditunjukkan oleh Relawan atau Penerima untuk memvalidasi proses serah terima donasi.
                    </p>

                    <!-- Form Input -->
                    <form action="{{ route('pickup.konfirmasi.store') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label for="kode_pickup" class="form-label fw-bold">Kode Pickup</label>
                            <input type="text" class="form-control form-control-lg @error('kode_pickup') is-invalid @enderror" 
                                   id="kode_pickup" name="kode_pickup" placeholder="Contoh: FL-8921" required autofocus>
                            
                            @error('kode_pickup')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Komponen Tombol standar -->
                        <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                            Validasi Kode
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection