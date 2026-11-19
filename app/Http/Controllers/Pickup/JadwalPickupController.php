<?php

namespace App\Http\Controllers\Pickup;

use App\Http\Controllers\Controller;
use App\Models\JadwalPickup;
use App\Models\KonfirmasiSerahTerima;
use App\Models\TitikPengambilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam' => ['required', 'date_format:H:i'],
            'id_titik' => ['required', 'integer', Rule::exists('titik_pengambilan', 'id_titik')],
        ], [
            'required' => 'Kolom ini wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal pengambilan tidak boleh sebelum hari ini.',
            'jam.date_format' => 'Pilih slot waktu yang tersedia.',
            'id_titik.exists' => 'Titik pengambilan tidak ditemukan.',
            'id_titik.integer' => 'Titik pengambilan tidak ditemukan.',
        ]);

        $titik = TitikPengambilan::with('mitra')->findOrFail($validated['id_titik']);

        // Route ini hanya untuk Penerima (middleware peran:Penerima).
        $idDonatur = $titik->mitra->id_pengguna;
        $idPenerima = auth()->id();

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

    public function konfirmasi()
    {
        $user = auth()->user();

        $daftarKonfirmasi = KonfirmasiSerahTerima::with(['jadwalPickup.titikPengambilan', 'jadwalPickup.penerima'])
            ->whereHas('jadwalPickup', fn ($q) => $q->where('id_donatur', $user->id_pengguna))
            ->latest('id_konfirmasi')
            ->get();

        return view('pickup.konfirmasi', compact('daftarKonfirmasi'));
    }

    public function storeKonfirmasi(Request $request)
    {
        $validated = $request->validate([
            'kode_pickup' => ['required', 'string', 'max:32'],
        ], [
            'kode_pickup.required' => 'Masukkan kode pickup.',
            'kode_pickup.max' => 'Kode pickup maksimal 32 karakter.',
        ]);

        $user = auth()->user();
        $kode = strtoupper(trim($validated['kode_pickup']));

        $konfirmasi = KonfirmasiSerahTerima::with('jadwalPickup')
            ->where('kode_pickup', $kode)
            ->first();

        if (! $konfirmasi || ! $konfirmasi->jadwalPickup || (int) $konfirmasi->jadwalPickup->id_donatur !== (int) $user->id_pengguna) {
            return back()
                ->withInput()
                ->with('galat', 'Kode pickup tidak valid atau bukan milik jadwal pickup Anda.');
        }

        if ($konfirmasi->status_serah_terima !== 'Menunggu') {
            return back()
                ->withInput()
                ->with('galat', 'Kode pickup ini sudah pernah diverifikasi atau tidak lagi berstatus Menunggu.');
        }

        DB::transaction(function () use ($konfirmasi) {
            $konfirmasi->update([
                'status_serah_terima' => 'Berhasil',
            ]);

            $konfirmasi->jadwalPickup->update([
                'status_jadwal' => 'Selesai',
            ]);
        });

        return redirect()
            ->route('pickup.konfirmasi')
            ->with('sukses', 'Konfirmasi serah terima berhasil! Status jadwal pickup telah diperbarui menjadi Selesai.');
    }
}
