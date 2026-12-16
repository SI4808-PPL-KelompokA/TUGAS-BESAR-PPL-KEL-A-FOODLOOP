<?php

namespace App\Http\Controllers\ModerasiKualitas;

use App\Http\Controllers\Controller;
use App\Models\LaporanMasalah;
use App\Models\Listing;
use App\Models\Pengguna;
use App\Models\TindakLanjut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminLaporanMasalahController extends Controller
{
    /**
     * Menampilkan daftar laporan masalah.
     */
    public function index()
    {
        $laporan = LaporanMasalah::with('pelapor')
            ->orderByDesc('waktu_laporan')
            ->paginate(10);

        return view(
            'moderasi_kualitas.admin_laporan.index',
            compact('laporan')
        );
    }

    /**
     * Menampilkan detail laporan masalah.
     */
    public function show(int $id)
    {
        $laporan = LaporanMasalah::with([
            'pelapor',
            'tindakLanjut.admin',
        ])->findOrFail($id);

        return view(
            'moderasi_kualitas.admin_laporan.show',
            compact('laporan')
        );
    }

    /**
     * Memastikan jenis objek laporan dapat ditangguhkan.
     */
    private function objekBisaDitangguhkan(LaporanMasalah $laporan): bool
    {
        return in_array(
            $laporan->jenis_objek,
            [
                LaporanMasalah::OBJEK_LISTING,
                LaporanMasalah::OBJEK_AKUN,
            ],
            true
        );
    }

    /**
     * Memvalidasi data tindak lanjut laporan.
     */
    private function validasiTindakLanjut(
        Request $request,
        bool $objekBisaDitangguhkan
    ): array {
        $validated = $request->validate([
            'status_laporan' => [
                'required',
                Rule::in([
                    'Ditinjau',
                    'Ditindaklanjuti',
                    'Ditolak',
                ]),
            ],
            'jenis_tindakan' => [
                'required',
                'string',
                'max:255',
            ],
            'aksi_penangguhan' => [
                $objekBisaDitangguhkan ? 'required' : 'nullable',
                Rule::in([
                    'tidak_ada',
                    'tangguhkan',
                ]),
            ],
            'balasan_pelapor' => [
                'nullable',
                'string',
            ],
        ], [
            'status_laporan.required' => 'Status laporan wajib dipilih.',
            'status_laporan.in' => 'Status laporan tidak valid.',
            'jenis_tindakan.required' => 'Jenis tindakan wajib diisi.',
            'jenis_tindakan.max' => 'Jenis tindakan maksimal 255 karakter.',
            'aksi_penangguhan.required' => 'Tindakan penangguhan wajib dipilih.',
            'aksi_penangguhan.in' => 'Pilihan tindakan penangguhan tidak valid.',
        ]);

        if ($validated['status_laporan'] === 'Ditolak' && ($validated['aksi_penangguhan'] ?? null) === 'tangguhkan') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'aksi_penangguhan' => 'Laporan yang ditolak tidak dapat disertai tindakan penangguhan.',
            ]);
        }

        return $validated;
    }

    /**
     * Menangguhkan listing atau akun jika diminta.
     */
    private function tangguhkanObjekJikaDiminta(
        LaporanMasalah $laporan,
        array $validated,
        bool $objekBisaDitangguhkan
    ): array {
        $objekDitangguhkan = null;
        $idObjekDitangguhkan = null;

        if (
            !$objekBisaDitangguhkan ||
            $validated['aksi_penangguhan'] !== 'tangguhkan'
        ) {
            return [$objekDitangguhkan, $idObjekDitangguhkan];
        }

        if ($laporan->jenis_objek === LaporanMasalah::OBJEK_LISTING) {
            $objek = Listing::findOrFail($laporan->id_objek);

            $objek->update([
                'status_listing' => Listing::STATUS_DITANGGUHKAN,
            ]);

            $objekDitangguhkan = LaporanMasalah::OBJEK_LISTING;
            $idObjekDitangguhkan = $objek->getKey();
        }

        if ($laporan->jenis_objek === LaporanMasalah::OBJEK_AKUN) {
            $objek = Pengguna::findOrFail($laporan->id_objek);

            $objek->update([
                'status_akun' => Pengguna::STATUS_DITANGGUHKAN,
            ]);

            $objekDitangguhkan = LaporanMasalah::OBJEK_AKUN;
            $idObjekDitangguhkan = $objek->getKey();
        }

        return [$objekDitangguhkan, $idObjekDitangguhkan];
    }

    /**
     * Menyimpan perubahan status dan riwayat tindak lanjut.
     */
    private function simpanTindakLanjut(
        Request $request,
        LaporanMasalah $laporan,
        array $validated,
        bool $objekBisaDitangguhkan
    ): void {
        [
            $objekDitangguhkan,
            $idObjekDitangguhkan,
        ] = $this->tangguhkanObjekJikaDiminta(
            $laporan,
            $validated,
            $objekBisaDitangguhkan
        );

        $laporan->update([
            'status_laporan' => $validated['status_laporan'],
        ]);

        TindakLanjut::create([
            'id_laporan_masalah' => $laporan->id_laporan_masalah,
            'id_admin' => $request->user()->id_pengguna,
            'jenis_tindakan' => $validated['jenis_tindakan'],
            'objek_ditangguhkan' => $objekDitangguhkan,
            'id_objek_ditangguhkan' => $idObjekDitangguhkan,
            'balasan_pelapor' => $validated['balasan_pelapor'] ?? null,
            'waktu_tindak_lanjut' => now(),
        ]);
    }

    /**
     * Menyimpan tindak lanjut Admin terhadap laporan.
     */
    public function tindakLanjuti(Request $request, int $id)
    {
        $laporan = LaporanMasalah::findOrFail($id);

        $objekBisaDitangguhkan = $this->objekBisaDitangguhkan($laporan);

        $validated = $this->validasiTindakLanjut(
            $request,
            $objekBisaDitangguhkan
        );

        DB::transaction(function () use (
            $request,
            $laporan,
            $validated,
            $objekBisaDitangguhkan
        ) {
            $this->simpanTindakLanjut(
                $request,
                $laporan,
                $validated,
                $objekBisaDitangguhkan
            );
        });

        return redirect()
            ->route('laporan-masalah.show', $laporan->id_laporan_masalah)
            ->with('sukses', 'Tindak lanjut laporan berhasil disimpan.');
    }
}
