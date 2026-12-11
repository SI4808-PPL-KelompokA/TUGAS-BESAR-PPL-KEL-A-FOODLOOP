<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\TitikPengambilan;
use App\Support\Waktu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * PBI-09: peta sebaran listing aktif berdasarkan radius dari lokasi Penerima (UC 4.1.9).
 * Lokasi Penerima hanya dipakai untuk menghitung jarak dan TIDAK disimpan.
 */
class PetaSebaranController extends Controller
{
    /** Pilihan radius (km) sesuai proposal: radius sempit 1 km dan default 5 km. */
    private const RADIUS_PILIHAN = [1, 5];
    private const RADIUS_DEFAULT = 5;

    private const KM_PER_DERAJAT = 111.32;
    private const RADIUS_BUMI_KM = 6371.0;

    /** Halaman peta. Data diambil JS lewat data(). */
    public function index()
    {
        return view('pencarian_permintaan.peta.index', [
            'radiusPilihan' => self::RADIUS_PILIHAN,
            'radiusDefault' => self::RADIUS_DEFAULT,
        ]);
    }

    /** JSON: listing aktif dalam radius, dikelompokkan per titik pengambilan. */
    public function data(Request $request): JsonResponse
    {
        $input = $request->validate([
            'lat'    => ['required', 'numeric', 'between:-90,90'],
            'lng'    => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', Rule::in(self::RADIUS_PILIHAN)],
        ]);

        $lat = (float) $input['lat'];
        $lng = (float) $input['lng'];
        $radius = (int) $input['radius'];

        // 1) Saring kasar pakai kotak koordinat di database (portabel MySQL dan SQLite).
        $selisihLat = $radius / self::KM_PER_DERAJAT;
        $selisihLng = $radius / (self::KM_PER_DERAJAT * max(cos(deg2rad($lat)), 0.01));

        $kandidat = TitikPengambilan::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$lat - $selisihLat, $lat + $selisihLat])
            ->whereBetween('longitude', [$lng - $selisihLng, $lng + $selisihLng])
            ->get();

        // 2) Hitung jarak sebenarnya (Haversine) dan buang yang di luar radius.
        $jarak = [];
        foreach ($kandidat as $titik) {
            $km = $this->jarakKm($lat, $lng, (float) $titik->latitude, (float) $titik->longitude);
            if ($km <= $radius) {
                $jarak[$titik->getKey()] = $km;
            }
        }
        $titikDalam = $kandidat->filter(fn ($t) => isset($jarak[$t->getKey()]))
            ->keyBy(fn ($t) => $t->getKey());

        // 3) Listing aktif milik titik-titik tersebut.
        $listing = $titikDalam->isEmpty()
            ? collect()
            : Listing::with(['kategori', 'mitra'])
                ->whereIn('id_titik', $titikDalam->keys())
                ->where('status_listing', 'Aktif')
                ->where('jumlah_porsi', '>', 0)
                ->where(fn ($w) => $w->whereNull('batas_kedaluwarsa')->orWhere('batas_kedaluwarsa', '>', now()))
                ->whereHas('mitra', fn ($m) => $m->where('status_mitra', Mitra::STATUS_TERVERIFIKASI))
                ->orderBy('batas_kedaluwarsa')
                ->get();

        // 4) Kelompokkan per titik pengambilan, urut dari yang terdekat.
        $kelompok = $listing->groupBy('id_titik')
            ->map(function ($items, $idTitik) use ($titikDalam, $jarak) {
                $titik = $titikDalam[$idTitik];

                return [
                    'id_titik'   => (int) $idTitik,
                    'nama_titik' => $titik->nama_titik,
                    'alamat'     => $titik->alamat,
                    'lat'        => (float) $titik->latitude,
                    'lng'        => (float) $titik->longitude,
                    'jarak_km'   => round($jarak[$idTitik], 1),
                    'listing'    => $items->map(fn ($l) => $this->susunListing($l))->values()->all(),
                ];
            })
            ->sortBy('jarak_km')
            ->values();

        return response()->json([
            'pusat'         => ['lat' => $lat, 'lng' => $lng],
            'radius_km'     => $radius,
            'total_listing' => $listing->count(),
            'total_area'    => $kelompok->count(),
            'kelompok'      => $kelompok,
            'diperbarui'    => Waktu::lengkap(now()),
        ]);
    }

    /** Bentuk data satu listing untuk popup dan panel samping. */
    private function susunListing(Listing $l): array
    {
        return [
            'id_listing'  => $l->getKey(),
            'nama_makanan' => $l->nama_makanan ?? ($l->kategori?->nama_kategori ?? 'Makanan'),
            'kategori'    => $l->kategori?->nama_kategori,
            'tipe'        => $l->tipe_listing,
            'harga'       => $l->harga ? (int) $l->harga : null,
            'sisa_porsi'  => (int) $l->jumlah_porsi,
            'batas_ambil' => $l->batas_kedaluwarsa
                ? Waktu::lengkap(Carbon::parse($l->batas_kedaluwarsa))
                : null,
            'mitra'       => $l->mitra?->nama_mitra,
            'url_ajukan'  => route('permintaan.create', $l),
            'url_profil'  => $l->id_mitra ? route('mitra.profil', $l->id_mitra) : null,
        ];
    }

    /** Jarak dua koordinat dalam km (rumus Haversine). */
    private function jarakKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::RADIUS_BUMI_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
