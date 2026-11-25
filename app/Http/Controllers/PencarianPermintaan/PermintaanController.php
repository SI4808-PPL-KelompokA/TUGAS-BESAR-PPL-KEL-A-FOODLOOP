<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Permintaan;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * PBI-07 (sisi Penerima): ajukan permintaan atas sebuah listing dan lihat riwayatnya.
 */
class PermintaanController extends Controller
{
    private const STATUS = [
        Permintaan::MENUNGGU,
        Permintaan::DISETUJUI,
        Permintaan::DITOLAK,
        Permintaan::SELESAI,
        Permintaan::DIBATALKAN,
    ];

    /** Halaman riwayat permintaan + modal Tambah. */
    public function saya(Request $request)
    {
        return view('pencarian_permintaan.permintaan.index', $this->dataHalaman($request) + [
            'listingTerpilih' => null,
        ]);
    }

    /** Dari halaman listing: halaman yang sama, modal Tambah terbuka dengan listing terpilih. */
    public function create(Request $request, Listing $listing)
    {
        if ($alasan = $this->alasanTidakBisaDiajukan($listing)) {
            return redirect()->route('permintaan.index')->with('error', $alasan);
        }

        return view('pencarian_permintaan.permintaan.index', $this->dataHalaman($request) + [
            'listingTerpilih' => $listing,
        ]);
    }

    /** Simpan permintaan baru (status awal: Menunggu). */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'id_listing' => ['required', 'integer', 'exists:listing,id_listing'],
        ], [
            'id_listing.required' => 'Pilih listing terlebih dahulu.',
            'id_listing.integer'  => 'Listing tidak valid.',
            'id_listing.exists'   => 'Listing tidak ditemukan.',
        ]);

        $listing = Listing::findOrFail($request->input('id_listing'));

        if ($alasan = $this->alasanTidakBisaDiajukan($listing)) {
            return back()->withInput()->withErrors(['id_listing' => $alasan]);
        }

        $data = $request->validate([
            'jumlah_porsi' => ['required', 'integer', 'min:1', 'max:' . (int) $listing->jumlah_porsi],
            'catatan'      => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah_porsi.required' => 'Jumlah porsi wajib diisi.',
            'jumlah_porsi.integer'  => 'Jumlah porsi harus berupa angka bulat.',
            'jumlah_porsi.min'      => 'Jumlah porsi minimal 1.',
            'jumlah_porsi.max'      => 'Jumlah porsi melebihi stok yang tersedia (:max porsi).',
            'catatan.max'           => 'Catatan maksimal 255 karakter.',
        ]);

        $permintaan = Permintaan::create([
            'id_listing'        => $listing->getKey(),
            'id_penerima'       => Auth::id(),
            'jumlah_porsi'      => $data['jumlah_porsi'],
            'catatan'           => $data['catatan'] ?? null,
            'status_permintaan' => Permintaan::MENUNGGU,
        ]);

        $idDonatur = Mitra::where('id_mitra', $listing->id_mitra)->value('id_pengguna');
        if ($idDonatur) {
            app(NotifikasiService::class)->permintaanBaru((int) $idDonatur, (int) $permintaan->id_permintaan);
        }

        return redirect()->route('permintaan.index')
            ->with('success', 'Permintaan berhasil dikirim. Menunggu persetujuan Donatur.');
    }

        public function batalkan(Permintaan $permintaan): RedirectResponse
    {
        abort_if((int) $permintaan->id_penerima !== (int) Auth::id(), 403);

        $galat = DB::transaction(function () use ($permintaan) {
            $saatIni = Permintaan::whereKey($permintaan->getKey())->lockForUpdate()->firstOrFail();

            if ($saatIni->status_permintaan !== Permintaan::MENUNGGU) {
                return 'Permintaan ini sudah diproses dan tidak dapat dibatalkan.';
            }

            $saatIni->update(['status_permintaan' => Permintaan::DIBATALKAN]);

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        return back()->with('success', 'Permintaan dibatalkan.');
    }

    /** Data untuk halaman riwayat: tabel (dengan pencarian + filter status) dan opsi modal. */
    private function dataHalaman(Request $request): array
    {
        $status = array_values(array_intersect((array) $request->query('status', []), self::STATUS));
        $kata   = trim((string) $request->query('q', ''));

        $permintaan = Permintaan::with(['listing.kategori', 'listing.mitra'])
            ->where('id_penerima', Auth::id())
            ->when($status, fn ($w) => $w->whereIn('status_permintaan', $status))
            ->when($kata !== '', function ($w) use ($kata) {
                $like = '%' . $kata . '%';
                $w->where(function ($x) use ($like) {
                    $x->whereHas('listing.kategori', fn ($k) => $k->where('nama_kategori', 'like', $like))
                      ->orWhereHas('listing.mitra', fn ($m) => $m->where('nama_mitra', 'like', $like));
                });
            })
            ->orderByDesc('waktu_pengajuan')
            ->paginate(10)
            ->withQueryString();

        $idMitraSaya = Mitra::where('id_pengguna', Auth::id())->value('id_mitra');

        // Listing yang boleh diajukan (untuk dropdown di modal Tambah).
        $listingAktif = Listing::with(['mitra', 'kategori'])
            ->where('status_listing', 'Aktif')
            ->where('jumlah_porsi', '>', 0)
            ->where(fn ($w) => $w->whereNull('batas_kedaluwarsa')->orWhere('batas_kedaluwarsa', '>', now()))
            ->when($idMitraSaya, fn ($w) => $w->where('id_mitra', '!=', $idMitraSaya))
            ->orderBy('batas_kedaluwarsa')
            ->limit(200)
            ->get();

        return [
            'permintaan'    => $permintaan,
            'listingAktif'  => $listingAktif,
            'daftarStatus'  => self::STATUS,
        ];
    }

    /**
     * Alasan (teks) kenapa listing tidak bisa diajukan, atau null jika boleh.
     */
    private function alasanTidakBisaDiajukan(Listing $listing): ?string
    {
        $idMitra = Mitra::where('id_pengguna', Auth::id())->value('id_mitra');
        if ($idMitra !== null && (int) $idMitra === (int) $listing->id_mitra) {
            return 'Anda tidak dapat mengajukan permintaan untuk listing milik sendiri.';
        }

        if ($listing->status_listing !== 'Aktif') {
            return 'Listing ini sudah tidak aktif.';
        }

        if ($listing->batas_kedaluwarsa && Carbon::parse($listing->batas_kedaluwarsa)->isPast()) {
            return 'Listing ini sudah melewati batas kedaluwarsa.';
        }

        if ((int) $listing->jumlah_porsi <= 0) {
            return 'Stok porsi listing ini sudah habis.';
        }

        $sudahMenunggu = Permintaan::where('id_listing', $listing->getKey())
            ->where('id_penerima', Auth::id())
            ->where('status_permintaan', Permintaan::MENUNGGU)
            ->exists();
        if ($sudahMenunggu) {
            return 'Anda masih memiliki permintaan yang menunggu untuk listing ini.';
        }

        return null;
    }
}