<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pickup - FoodLoop</title>
    <!-- Tailwind CSS (CDN untuk pengembangan cepat) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
    </style>
</head>
<body class="flex">

    <!-- Sidebar Kiri -->
    <aside class="w-64 h-screen bg-green-700 text-white flex flex-col fixed shadow-lg">
        <div class="p-6 font-bold text-2xl tracking-wide border-b border-green-600">
            FoodLoop
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="#" class="block px-4 py-3 rounded-lg hover:bg-green-600 transition">Beranda</a>
            <a href="#" class="block px-4 py-3 rounded-lg bg-green-800 font-semibold shadow-inner">Jadwal Pickup</a>
            <a href="#" class="block px-4 py-3 rounded-lg hover:bg-green-600 transition">Riwayat</a>
            <a href="#" class="block px-4 py-3 rounded-lg text-red-300 hover:bg-red-600 hover:text-white transition mt-8">Keluar</a>
        </nav>
    </aside>

    <!-- Konten Utama -->
    <main class="ml-64 p-8 w-full min-h-screen">
        <!-- Topbar -->
        <header class="flex justify-between items-center mb-8 bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <h1 class="text-3xl font-bold text-gray-800">Jadwal Pickup Donasi</h1>
            <div class="flex items-center space-x-4">
                <span class="text-gray-500 text-xl cursor-pointer hover:text-green-600">🔔</span>
                <div class="flex items-center space-x-2">
                    <div class="w-10 h-10 rounded-full bg-green-200 border-2 border-green-500 flex items-center justify-center text-green-800 font-bold">B</div>
                    <span class="font-medium text-gray-700">Penerima</span>
                </div>
            </div>
        </header>

        <!-- Area Form Penjadwalan -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 max-w-3xl mx-auto">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 border-b pb-4">Tentukan Jadwal Pengambilan</h2>
            
            <div class="bg-orange-50 border-l-4 border-orange-400 p-4 mb-8 rounded-r-lg">
                <p class="font-semibold text-orange-800">Info Donasi:</p>
                <p class="text-orange-700">100 Porsi Nasi Kotak - Warung Bu Tejo</p>
            </div>

            <form action="{{ url('/jadwal-pickup') }}" method="POST" class="space-y-6">
                <!-- CSRF Token (Penting untuk Laravel) -->
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Pengambilan</label>
                        <input type="date" name="tanggal" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:border-green-500 transition shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Slot Waktu (WIB)</label>
                        <select name="waktu_pickup" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:border-green-500 transition shadow-sm bg-white">
                            <option value="">Pilih Slot Waktu...</option>
                            <option value="13:00">13:00 - 14:00</option>
                            <option value="15:00">15:00 - 16:00</option>
                            <option value="17:00">17:00 - 18:00</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Titik Kumpul (Drop-off Point)</label>
                    <select name="id_titik" required
                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:border-green-500 transition shadow-sm bg-white">
                        <option value="">Pilih Lokasi Titik Kumpul...</option>
                        <option value="1">Gerbang Utama Kampus</option>
                        <option value="2">Posko BEM Fakultas</option>
                        <option value="3">Masjid Raya Kampus</option>
                    </select>
                </div>

                <!-- Input tersembunyi untuk melengkapi data -->
                <input type="hidden" name="status_pickup" value="Dijadwalkan">

                <div class="pt-6">
                    <button type="submit" 
                        class="w-full bg-gray-900 hover:bg-black text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-transform transform hover:-translate-y-1 focus:ring-4 focus:ring-gray-300">
                        Ajukan Jadwal
                    </button>
                </div>
            </form>
        <!-- Area Tabel Riwayat -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 max-w-3xl mx-auto mt-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6 border-b pb-4">Riwayat Jadwal Pickup</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="py-3 px-4 text-sm font-semibold text-gray-600">ID</th>
                            <th class="py-3 px-4 text-sm font-semibold text-gray-600">Waktu Pickup</th>
                            <th class="py-3 px-4 text-sm font-semibold text-gray-600">Titik</th>
                            <th class="py-3 px-4 text-sm font-semibold text-gray-600">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwals as $jadwal)
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="py-3 px-4 text-sm text-gray-700">{{ $jadwal->id_jadwal_pickup }}</td>
                            <td class="py-3 px-4 text-sm text-gray-700">{{ $jadwal->waktu_pickup }}</td>
                            <td class="py-3 px-4 text-sm text-gray-700">Titik {{ $jadwal->id_titik }}</td>
                            <td class="py-3 px-4 text-sm text-gray-700">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                    {{ $jadwal->status_pickup }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($jadwals->isEmpty())
                <p class="text-center text-gray-500 text-sm mt-4">Belum ada riwayat jadwal pickup.</p>
            @endif
        </div>
        </div>
    </main>

</body>
</html>