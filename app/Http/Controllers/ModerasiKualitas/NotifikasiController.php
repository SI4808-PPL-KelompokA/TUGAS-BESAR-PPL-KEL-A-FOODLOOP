<?php

namespace App\Http\Controllers\ModerasiKualitas;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Database\QueryException;

class NotifikasiController extends Controller
{
    /**
     * Menampilkan daftar notifikasi pengguna yang sedang login.
     */
    public function index()
    {
        $notifikasi = Notifikasi::where('id_pengguna', auth()->id())
            ->orderByDesc('waktu_notifikasi')
            ->paginate(15);

        return view('moderasi_kualitas.notifikasi.index', compact('notifikasi'));
    }

    /**
     * Menampilkan detail notifikasi milik pengguna yang login.
     */
    public function show(int $id)
    {
        $notifikasi = Notifikasi::where('id_pengguna', auth()->id())
            ->where('id_notifikasi', $id)
            ->firstOrFail();

        return view('moderasi_kualitas.notifikasi.show', compact('notifikasi'));
    }

    /**
     * Menghapus notifikasi milik pengguna yang login.
     */
    public function destroy(int $id)
    {
        $notifikasi = Notifikasi::where('id_pengguna', auth()->id())
            ->where('id_notifikasi', $id)
            ->firstOrFail();

        try {
            if (! $notifikasi->delete()) {
                return redirect()->route('notifikasi.index')
                    ->with('galat', 'Notifikasi gagal dihapus. Silakan coba lagi.');
            }
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('notifikasi.index')
                ->with('galat', 'Notifikasi gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('notifikasi.index')
            ->with('sukses', 'Notifikasi berhasil dihapus.');
    }
}
