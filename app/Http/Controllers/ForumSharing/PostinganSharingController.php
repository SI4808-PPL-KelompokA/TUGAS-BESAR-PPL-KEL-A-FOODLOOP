<?php

namespace App\Http\Controllers\ForumSharing;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForumSharing\SimpanPostinganRequest;
use App\Models\KlaimPorsi;
use App\Models\LaporanMasalah;
use Illuminate\Support\Facades\DB;
use App\Models\PostinganSharing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class PostinganSharingController extends Controller
{
    /** SCR-13.1: daftar postingan, urut terbaru (default). */
    public function index(Request $request)
    {
        $urut = $request->query('urut') === 'terlama' ? 'terlama' : 'terbaru';
        $arah = $urut === 'terlama' ? 'asc' : 'desc';

        $postingan = PostinganSharing::where(
            'status_postingan',
            PostinganSharing::STATUS_AKTIF
        )
            ->where('batas_waktu', '>', now())
            ->orderBy('waktu_dibuat', $arah)
            ->orderBy('id_postingan_sharing', $arah)
            ->get();

        return view('forum_sharing.index', compact('postingan', 'urut'));
    }

        /**
     * PBI-15: Menampilkan aktivitas forum milik pengguna.
     */
    public function aktivitasSaya()
    {
        $postingan = PostinganSharing::withCount('klaimPorsi')
            ->where('id_pengunggah', auth()->id())
            ->orderBy('waktu_dibuat', 'desc')
            ->get();

        return view('forum_sharing.aktivitas', compact('postingan'));
    }

    /** SCR-13.2: form buat. */
    public function create()
    {
        return view('forum_sharing.create');
    }

    /** UC-13 langkah 4-6: simpan, status Aktif. */
    public function store(SimpanPostinganRequest $request)
    {
        $data = $request->validated();

        PostinganSharing::create([
            'id_pengunggah' => auth()->id(),
            'nama_makanan' => $data['nama_makanan'],
            'foto_makanan' => $request->file('foto_makanan')->store('postingan_sharing', 'public'),
            'sisa_porsi' => $data['jumlah_porsi'],
            'lokasi_pengambilan' => $data['lokasi_pengambilan'],
            'batas_waktu' => $data['batas_waktu'],
            'status_postingan' => PostinganSharing::STATUS_AKTIF,
        ]);

        return redirect()->route('forum.index')->with('sukses', 'Postingan berhasil diterbitkan.');
    }

    
    /** SCR-13.3: detail postingan + data PBI-14. */
    public function show(PostinganSharing $postingan)
    {
        $postingan->load('pengunggah');

        $idPengguna = auth()->id();
        $adalahPemilik = $postingan->dimilikiOleh($idPengguna);
        $klaimSaya = $this->klaimPengguna($postingan, $idPengguna);
        [$klaimDisetujui, $bolehKomentar, $bisaKlaim, $bisaKelola] = $this->statusAksesDetail(
            $postingan,
            $adalahPemilik,
            $klaimSaya
        );

        $this->pastikanBolehLihatDetail($postingan, $adalahPemilik || $klaimDisetujui);

        return view('forum_sharing.show', [
            'postingan' => $postingan,
            'adalahPemilik' => $adalahPemilik,
            'bisaKelola' => $bisaKelola,
            'komentar' => $postingan->komentar()->with('penulis')->orderBy('waktu_komentar')->get(),
            'klaimSaya' => $klaimSaya,
            'laporanSaya' => LaporanMasalah::where('id_pelapor', $idPengguna)
                ->where('jenis_objek', LaporanMasalah::OBJEK_POSTINGAN_SHARING)
                ->where('id_objek', $postingan->getKey())
                ->latest('id_laporan_masalah')
                ->get(['kategori_masalah', 'status_laporan']),
            'semuaKlaim' => $postingan->klaimPorsi()->with('pengklaim')->orderBy('waktu_pengajuan', 'desc')->get(),
            'bolehKomentar' => $bolehKomentar,
            'bisaKlaim' => $bisaKlaim,
        ]);
    }



    /** SCR-13.4: form ubah. */
    public function edit(PostinganSharing $postingan)
    {
        $this->pastikanBisaKelola($postingan);

        return view('forum_sharing.edit', compact('postingan'));
    }

    /** UC-13 langkah 11-12: simpan perubahan. */
    public function update(SimpanPostinganRequest $request, PostinganSharing $postingan)
    {
        return DB::transaction(function () use ($request, $postingan) {
            $terkini = PostinganSharing::whereKey($postingan->getKey())->lockForUpdate()->firstOrFail();
            $this->pastikanBisaKelola($terkini);

            if ((string) $request->input('stok_awal') !== (string) $terkini->sisa_porsi) {
                return redirect()->route('forum.edit', $terkini)->withErrors([
                    'jumlah_porsi' => 'Stok telah berubah. Periksa jumlah terbaru dan masukkan kembali perubahan.',
                ]);
            }

            $terkini->perbaruiData($request->validated(), $request->file('foto_makanan'));

            return redirect()->route('forum.show', $terkini)->with('sukses', 'Perubahan berhasil disimpan.');
        });
    }

    /** SCR-13.5: tutup postingan, status menjadi Ditutup. */
    public function tutup(PostinganSharing $postingan)
    {
        $this->pastikanBisaKelola($postingan);

        $postingan->update(['status_postingan' => PostinganSharing::STATUS_DITUTUP]);

        return redirect()->route('forum.show', $postingan)->with('sukses', 'Postingan berhasil ditutup.');
    }

    /** SCR-13.6: hapus postingan beserta klaim dan komentar terkait. */
    public function destroy(PostinganSharing $postingan)
    {
        $this->pastikanBisaKelola($postingan);

        if ($postingan->punyaKlaimDisetujui()) {
            return redirect()->route('forum.show', $postingan)->with(
                'galat',
                'Postingan ini sudah memiliki klaim yang disetujui sehingga tidak dapat dihapus. Gunakan “Tutup Postingan”.'
            );
        }

        $postingan->hapusBesertaRelasi();

        return redirect()->route('forum.index')->with('sukses', 'Postingan berhasil dihapus.');
    }

    private function klaimPengguna(PostinganSharing $postingan, ?int $idPengguna): Collection
    {
        return $postingan->klaimPorsi()
            ->where('id_pengklaim', $idPengguna)
            ->orderBy('waktu_pengajuan', 'desc')
            ->get();
    }

    /** Hitung flag akses dan interaksi pada halaman detail postingan. */
    private function statusAksesDetail(
        PostinganSharing $postingan,
        bool $adalahPemilik,
        Collection $klaimSaya
    ): array {
        $aktif = $postingan->berstatusAktif();
        $klaimDisetujui = $klaimSaya->contains('status_klaim', KlaimPorsi::STATUS_DISETUJUI);
        $bolehKomentar = $postingan->bolehDikomentariOleh(auth()->id());
        $bisaKlaim = ! $adalahPemilik && $aktif && $postingan->batas_waktu->isFuture() && $postingan->sisa_porsi > 0;

        return [$klaimDisetujui, $bolehKomentar, $bisaKlaim, $adalahPemilik && $aktif];
    }

    /** Postingan nonaktif hanya bisa dilihat pemilik atau pengklaim yang disetujui. */
    private function pastikanBolehLihatDetail(PostinganSharing $postingan, bool $punyaAksesKhusus): void
    {
        if (! $postingan->berstatusAktif()) {
            abort_unless(
                $punyaAksesKhusus,
                403,
                'Kamu tidak memiliki akses ke postingan ini.'
            );
        }
    }

    /** Alternatif A5: hanya pemilik, hanya status Aktif. */
    private function pastikanBisaKelola(PostinganSharing $postingan): void
    {
        abort_unless(
            $postingan->dimilikiOleh(auth()->id()) && $postingan->berstatusAktif(),
            403,
            'Anda tidak dapat mengelola postingan ini.'
        );
    }
}
