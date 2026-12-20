<?php

namespace App\Http\Controllers\ModerasiKualitas;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModerasiKualitas\SimpanLaporanMasalahRequest;
use App\Models\LaporanMasalah;
use App\Models\Listing;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Storage;

class LaporanMasalahController extends Controller
{
    /**
     * Menampilkan halaman form laporan masalah.
     */
    public function create(string $jenis_objek, int $id_objek)
    {
        $jenisValid = [
            LaporanMasalah::OBJEK_LISTING,
            LaporanMasalah::OBJEK_AKUN,
            LaporanMasalah::OBJEK_POSTINGAN_SHARING,
        ];

        abort_unless(in_array($jenis_objek, $jenisValid, true), 404);

        if ($jenis_objek === LaporanMasalah::OBJEK_LISTING) {
            $objek = Listing::findOrFail($id_objek);
        } elseif ($jenis_objek === LaporanMasalah::OBJEK_AKUN) {
            $objek = Pengguna::findOrFail($id_objek);
        } else {
            abort(404, 'Objek postingan sharing belum tersedia.');
        }

        return view('moderasi_kualitas.laporan_masalah.create', [
            'jenisObjek' => $jenis_objek,
            'idObjek' => $id_objek,
            'objek' => $objek,
        ]);
    }

    /**
     * Menampilkan semua laporan masalah untuk Admin.
     */
    public function index()
    {
        $laporan = LaporanMasalah::with('pelapor')
            ->orderByDesc('waktu_laporan')
            ->paginate(15);

        return view('moderasi_kualitas.laporan_masalah.index', compact('laporan'));
    }

    /**
     * Menampilkan riwayat laporan milik pengguna yang sedang login.
     */
    public function saya()
    {
        abort_unless(auth()->check(), 403);

        $laporan = LaporanMasalah::query()
            ->where('id_pelapor', auth()->id())
            ->with([
                'tindakLanjut' => function ($query) {
                    $query->whereNotNull('balasan_pelapor')
                        ->where('balasan_pelapor', '!=', '')
                        ->orderByDesc('waktu_tindak_lanjut')
                        ->orderByDesc('id_tindak_lanjut')
                        ->limit(1);
                },
            ])
            ->orderByDesc('waktu_laporan')
            ->orderByDesc('id_laporan_masalah')
            ->paginate(15);

        LaporanMasalah::muatObjek($laporan->items());

        return view('moderasi_kualitas.laporan_saya.index', compact('laporan'));
    }

    /**
     * Menyimpan laporan masalah dari pengguna.
     */
    public function store(SimpanLaporanMasalahRequest $request)
    {
        $validated = $request->validated();

        $pathFoto = null;

        if ($request->hasFile('bukti_foto')) {
            $pathFoto = $request->file('bukti_foto')
                ->store('bukti_laporan', 'public');
        }

        try {
            LaporanMasalah::create([
                'id_pelapor' => auth()->id(),
                'jenis_objek' => $validated['jenis_objek'],
                'id_objek' => $validated['id_objek'],
                'kategori_masalah' => $validated['kategori_masalah'],
                'deskripsi_masalah' => $validated['deskripsi_masalah'] ?? null,
                'bukti_foto' => $pathFoto,
            ]);
        } catch (\Throwable $exception) {
            if ($pathFoto !== null) {
                Storage::disk('public')->delete($pathFoto);
            }

            throw $exception;
        }

        return redirect()->back()
            ->with('sukses', 'Laporan berhasil dikirim.');
    }
}