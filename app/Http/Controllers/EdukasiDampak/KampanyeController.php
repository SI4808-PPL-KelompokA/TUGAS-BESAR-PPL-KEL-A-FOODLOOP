<?php

namespace App\Http\Controllers\EdukasiDampak;

use App\Http\Controllers\Controller;
use App\Http\Requests\EdukasiDampak\SimpanKampanyeRequest;
use App\Models\Kampanye;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KampanyeController extends Controller
{
    // R: daftar kampanye beserta statusnya (Admin)
    public function index(Request $request)
    {
        Kampanye::sinkronStatus();

        $status = $request->query('status');
        if (! in_array($status, Kampanye::STATUS, true)) {
            $status = null;
        }

        $kampanye = Kampanye::when($status, fn ($q) => $q->where('status_kampanye', $status))
            ->orderByDesc('tanggal_mulai')
            ->get();

        $jumlah = Kampanye::selectRaw('status_kampanye, count(*) as total')
            ->groupBy('status_kampanye')
            ->pluck('total', 'status_kampanye');

        return view('edukasi_dampak.kampanye.index', compact('kampanye', 'status', 'jumlah'));
    }

    // C: buat kampanye atau event
    public function create()
    {
        return view('edukasi_dampak.kampanye.create');
    }

    public function store(SimpanKampanyeRequest $request)
    {
        $data = $request->validated();
        $data['id_pembuat'] = Auth::id();
        $data['status_kampanye'] = Kampanye::AKAN_DATANG;

        Kampanye::create($data);
        Kampanye::sinkronStatus();

        return redirect()->route('kampanye.kelola')->with('sukses', 'Kampanye berhasil dibuat.');
    }

    // U: ubah informasi kampanye
    public function edit(Kampanye $kampanye)
    {
        if (! $kampanye->bisaDiubah()) {
            return redirect()->route('kampanye.kelola')
                ->with('galat', 'Kampanye yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        return view('edukasi_dampak.kampanye.edit', compact('kampanye'));
    }

    public function update(SimpanKampanyeRequest $request, Kampanye $kampanye)
    {
        if (! $kampanye->bisaDiubah()) {
            return redirect()->route('kampanye.kelola')
                ->with('galat', 'Kampanye yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $kampanye->update($request->validated());
        Kampanye::sinkronStatus();

        return redirect()->route('kampanye.kelola')->with('sukses', 'Perubahan kampanye disimpan.');
    }

    // U: batalkan kampanye (status Dibatalkan, tidak ada hapus)
    public function batalkan(Kampanye $kampanye)
    {
        if (! $kampanye->bisaDibatalkan()) {
            return redirect()->route('kampanye.kelola')
                ->with('galat', 'Kampanye ini tidak dapat dibatalkan.');
        }

        $kampanye->batalkan();

        return redirect()->route('kampanye.kelola')->with('sukses', 'Kampanye dibatalkan.');
    }
}
