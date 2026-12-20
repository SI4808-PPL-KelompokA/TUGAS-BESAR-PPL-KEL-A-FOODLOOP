<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Http\Resources\PencarianPermintaan\ListingPetaResource;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\TitikPengambilan;
use App\Support\Waktu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $input = $this->validasiLokasi($request);
        $lat = (float) $input['lat'];
        $lng = (float) $input['lng'];
        $radius = (int) $input['radius'];

        $titikDalam = $this->titikDalamRadius($lat, $lng, $radius);
        $daftarListing = $this->listingAktifDiTitik($titikDalam->keys()->all());
        $kelompok = $this->kelompokkanPerTitik($daftarListing, $titikDalam);

        return response()->json([
            'pusat'         => ['lat' => $lat, 'lng' => $lng],
            'radius_km'     => $radius,
            'total_listing' => $daftarListing->count(),
            'total_area'    => $kelompok->count(),
            'kelompok'      => $kelompok,
            'diperbarui'    => Waktu::lengkap(now()),
        ]);
    }

    private function validasiLokasi(Request $request): array
    {
        return $request->validate([
            'lat'    => ['required', 'numeric', 'between:-90,90'],
            'lng'    => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', Rule::in(self::RADIUS_PILIHAN)],
        ]);
    }

    /**
     * Titik pengambilan dalam radius, lengkap dengan jaraknya.
     * Saring kasar pakai kotak koordinat di database (portabel MySQL dan SQLite),
     * lalu hitung jarak sebenarnya (Haversine) dan buang yang di luar radius.
     *
     * @return Collection<int, array{titik: TitikPengambilan, jarak_km: float}> dikunci id_titik
     */
    private function titikDalamRadius(float $lat, float $lng, int $radius): Collection
    {
        $selisihLat = $radius / self::KM_PER_DERAJAT;
        $selisihLng = $radius / (self::KM_PER_DERAJAT * max(cos(deg2rad($lat)), 0.01));

        $kandidat = TitikPengambilan::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$lat - $selisihLat, $lat + $selisihLat])
            ->whereBetween('longitude', [$lng - $selisihLng, $lng + $selisihLng])
            ->get();

        return $kandidat
            ->map(fn ($titik) => [
                'titik'    => $titik,
                'jarak_km' => $this->jarakKm($lat, $lng, (float) $titik->latitude, (float) $titik->longitude),
            ])
            ->filter(fn ($item) => $item['jarak_km'] <= $radius)
            ->keyBy(fn ($item) => $item['titik']->getKey());
    }

    /** Listing Aktif, ada stok, belum kedaluwarsa, dari mitra terverifikasi, di titik-titik itu. */
    private function listingAktifDiTitik(array $idTitik): Collection
    {
        if ($idTitik === []) {
            return collect();
        }

        return Listing::with(['kategori', 'mitra'])
            ->whereIn('id_titik', $idTitik)
            ->where('status_listing', 'Aktif')
            ->where('jumlah_porsi', '>', 0)
            ->where(fn ($query) => $query->whereNull('batas_kedaluwarsa')->orWhere('batas_kedaluwarsa', '>', now()))
            ->whereHas('mitra', fn ($mitra) => $mitra->where('status_mitra', Mitra::STATUS_TERVERIFIKASI))
            ->orderBy('batas_kedaluwarsa')
            ->get();
    }

    /** Kelompokkan listing per titik pengambilan, urut dari yang terdekat. */
    private function kelompokkanPerTitik(Collection $daftarListing, Collection $titikDalam): Collection
    {
        return $daftarListing->groupBy('id_titik')
            ->map(function ($listingDiTitik, $idTitik) use ($titikDalam) {
                $titik = $titikDalam[$idTitik]['titik'];

                return [
                    'id_titik'   => (int) $idTitik,
                    'nama_titik' => $titik->nama_titik,
                    'alamat'     => $titik->alamat,
                    'lat'        => (float) $titik->latitude,
                    'lng'        => (float) $titik->longitude,
                    'jarak_km'   => round($titikDalam[$idTitik]['jarak_km'], 1),
                    'listing'    => $listingDiTitik
                        ->map(fn ($listing) => (new ListingPetaResource($listing))->resolve())
                        ->values()
                        ->all(),
                ];
            })
            ->sortBy('jarak_km')
            ->values();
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