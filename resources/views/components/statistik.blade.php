{{--
    Satu angka ringkasan. Taruh beberapa di dalam <div class="fl-statistik-baris">.
    Pakai: <x-statistik label="Listing aktif" :angka="$jumlah" />
           <x-statistik label="Porsi terselamatkan" :angka="$porsi" catatan="bulan ini" />
    :angka null = datanya belum tersedia (tampil tanda pisah, bukan angka palsu).
--}}
@props(['label', 'angka' => null, 'catatan' => null])

<div {{ $attributes->class('fl-statistik') }}>
    <div class="fl-label">{{ $label }}</div>
    @if (is_null($angka))
        <div class="fl-angka belum" aria-hidden="true">&ndash;</div>
        <span class="visually-hidden">Belum ada data</span>
    @else
        <div class="fl-angka">{{ is_numeric($angka) ? number_format($angka, 0, ',', '.') : $angka }}</div>
    @endif
    @if ($catatan)
        <div class="fl-catatan">{{ $catatan }}</div>
    @endif
</div>
