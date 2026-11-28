<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Dampak Pribadi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .ket { color: #555; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th, td { border: 1px solid #999; padding: 8px 10px; text-align: left; }
        th { background: #eee; }
        .kecil { font-size: 10px; color: #555; margin-top: 24px; }
    </style>
</head>
<body>
    <h1>Laporan Dampak Pribadi</h1>
    <div class="ket">FoodLoop &middot; Platform Redistribusi dan Sharing Makanan Berlebih</div>

    <table>
        <tr><th style="width: 35%">Nama</th><td>{{ $pengguna->nama }}</td></tr>
        <tr><th>Peran</th><td>{{ $pengguna->peran?->nama_peran }}</td></tr>
        <tr><th>Dicetak pada</th><td>{{ \App\Support\Waktu::lengkap($dibuat) }}</td></tr>
    </table>

    <table>
        <tr><th style="width: 35%">Porsi terselamatkan</th><td>{{ $laporan->totalPorsi }} porsi</td></tr>
        <tr><th>Estimasi berat makanan</th><td>{{ $laporan->beratTampil() }} kg</td></tr>
    </table>

    <p>Angka dihitung otomatis dari {{ $laporan->sumber }}. Kontribusi Anda mendukung SDG 12 (Responsible Consumption and Production), target 12.3 dan 12.5.</p>

    <p class="kecil">Estimasi berat memakai perkiraan {{ number_format(\App\Models\LaporanDampak::BERAT_PER_PORSI_KG, 1, ',', '.') }} kg per porsi.</p>
</body>
</html>