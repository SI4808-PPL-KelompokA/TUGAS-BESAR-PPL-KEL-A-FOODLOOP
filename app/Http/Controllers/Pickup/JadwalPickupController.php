<?php

namespace App\Http\Controllers\Pickup;

use App\Http\Controllers\Controller;
use App\Models\JadwalPickup;
use App\Models\Pengguna;
use App\Models\TitikPengambilan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalPickupController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $titikList = TitikPengambilan::with('mitra')
            ->orderBy('nama_titik')
            ->get();

        $query = JadwalPickup::with(['titikPengambilan', 'donatur', 'penerima'])
            ->latest('id_jadwal_pickup');

        $namaPeran = $user->peran?->nama_peran;
        if ($namaPeran === 'Mitra/Donatur') {
            $query->where('id_donatur', $user->id_pengguna);
        } elseif ($namaPeran === 'Penerima') {
            $query->where('id_penerima', $user->id_pengguna);
        }

        $jadwals = $query->get();

        return view('pickup.index', compact('jadwals', 'titikList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam' => ['required', 'date_format:H:i'],
            'id_titik' => ['required', 'integer', Rule::exists('titik_pengambilan', 'id_titik')],
        ]);

        $titik = TitikPengambilan::with('mitra')->findOrFail($validated['id_titik']);
        $user = auth()->user();

        $idDonatur = $titik->mitra->id_pengguna;
        $idPenerima = $user->peran?->nama_peran === 'Penerima'
            ? $user->id_pengguna
            : (Pengguna::whereHas('peran', fn ($q) => $q->where('nama_peran', 'Penerima'))->value('id_pengguna') ?? $user->id_pengguna);

        $slotWaktu = $validated['tanggal'].' '.$validated['jam'].':00';

        JadwalPickup::create([
            'id_donatur' => $idDonatur,
            'id_penerima' => $idPenerima,
            'id_permintaan' => null,
            'slot_waktu' => $slotWaktu,
            'id_titik' => $titik->id_titik,
            'status_jadwal' => 'Dijadwalkan',
        ]);

        return redirect()
            ->route('pickup.index')
            ->with('sukses', 'Jadwal pickup berhasil diajukan.');
    }
}