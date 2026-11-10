{{--
    Layout bersama FoodLoop (milik Nug). Dipakai semua halaman setelah login.

    Cara pakai di view modul:
        @extends('layouts.app')
        @section('title', 'Judul tab browser')      (opsional)
        @section('content') ... @endsection
        @push('scripts') ... @endpush                (opsional, untuk JS halaman)

    Pesan sukses/gagal: @include('partials.pesan') di dalam content,
    lalu dari controller: ->with('sukses', '...') atau ->with('galat', '...').
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FoodLoop') - FoodLoop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/foodloop.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @include('layouts.partials.sidebar')

    <div class="fl-utama">
        @include('layouts.partials.topbar')

        <main class="fl-konten">
            @yield('content')
        </main>
    </div>

    @include('layouts.partials.modal-keluar')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Buka/tutup sidebar di layar kecil.
        document.getElementById('tombolMenu')?.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('terbuka');
        });
    </script>
    @stack('scripts')
</body>
</html>
