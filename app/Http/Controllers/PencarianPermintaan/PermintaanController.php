<?php

namespace App\Http\Controllers\PencarianPermintaan;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Mitra;
use App\Models\Permintaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * PBI-07 (sisi Penerima): ajukan permintaan atas sebuah listing dan lihat statusnya.
 */
class PermintaanController extends Controller
{
    /** Form ajukan permintaan. */
    public function create(Listing $listing)
    {
        if ($alasan = $this->alasanTidakBisaDiajukan($listing)) {
            return redirect()->route('permintaan.saya')->with('error', $alasan);
        }

        return view('pencarian_permintaan.permintaan.create', compact('listing'));
    }

    /** Simpan permintaan baru (status awal: Menunggu). */
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        if ($alasan = $this->alasanTidakBisaDiajukan($listing)) {
            return redirect()->route('permintaan.saya')->with('error', $alasan);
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

        Permintaan::create([
            'id_listing'        => $listing->getKey(),
            'id_penerima'       => Auth::id(),
            'jumlah_porsi'      => $data['jumlah_porsi'],
            'catatan'           => $data['catatan'] ?? null,
            'status_permintaan' => Permintaan::MENUNGGU,
        ]);

        // TODO(PBI-21): panggil layanan notifikasi ke Donatur (ada permintaan baru)
        // setelah modul Clara masuk main.

        return redirect()->route('permintaan.saya')
            ->with('success', 'Permintaan berhasil dikirim. Menunggu persetujuan Donatur.');
    }

    /** Daftar permintaan milik Penerima yang login beserta statusnya. */
    public function saya()
    {
        $permintaan = Permintaan::with('listing')
            ->where('id_penerima', Auth::id())
            ->orderByDesc('waktu_pengajuan')
            ->paginate(10);

        return view('pencarian_permintaan.permintaan.saya', compact('permintaan'));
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