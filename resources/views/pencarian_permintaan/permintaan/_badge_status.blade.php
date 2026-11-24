@php
    $kelasStatus = match ($status) {
        'Menunggu'  => 'text-bg-warning',
        'Disetujui' => 'text-bg-success',
        'Ditolak'   => 'text-bg-danger',
        'Selesai'   => 'text-bg-secondary',
        default     => 'text-bg-light border',
    };
@endphp
<span class="badge {{ $kelasStatus }}">{{ $status }}</span>