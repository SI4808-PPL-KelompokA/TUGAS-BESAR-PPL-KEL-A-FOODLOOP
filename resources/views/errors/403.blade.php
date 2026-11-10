@extends(auth()->check() ? 'layouts.app' : 'layouts.tamu')

@section('title', 'Akses ditolak')

@section('content')
    <div class="fl-panel mx-auto mt-4" style="max-width: 520px;">
        <h1 class="h4 fw-bold">Akses ditolak</h1>
        <p class="text-muted">{{ $exception->getMessage() ?: 'Kamu tidak memiliki akses ke halaman ini.' }}</p>
        <a href="{{ url('/') }}" class="btn btn-utama">Kembali ke dashboard</a>
    </div>
@endsection
