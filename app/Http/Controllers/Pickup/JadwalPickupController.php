<?php

namespace App\Http\Controllers\Pickup;

use App\Http\Controllers\Controller;
use App\Models\JadwalPickup;
use App\Models\KonfirmasiSerahTerima;
use Illuminate\Http\Request;

class JadwalPickupController extends Controller
{
    // 1. Menampilkan daftar jadwal pickup (PBI-10)
    public function index()
    {
        $jadwals = JadwalPickup::all();

        return view('pickup.index', compact('jadwals'));
    }

    // 2. Menyimpan jadwal pickup baru (PBI-10)
    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'waktu_pickup' => 'required',
            'status_pickup' => 'in:Dijadwalkan,Dalam pengantaran,Diserahkan,Selesai,Dibatalkan',
        ]);

        $waktu_pickup_lengkap = $request->tanggal . ' ' . $request->waktu_pickup . ':00';

        JadwalPickup::create([
            'id_titik' => $request->id_titik,
            'waktu_pickup' => $waktu_pickup_lengkap,
            'status_pickup' => $request->status_pickup,
        ]);

        return redirect('/pickup')->with('success', 'Jadwal Pickup berhasil diajukan!');
    }

    // 3. Mengubah data/status jadwal (PBI-10)
    public function update(Request $request, $id_jadwal_pickup)
    {
        $jadwal = JadwalPickup::findOrFail($id_jadwal_pickup);
        $jadwal->update($request->all());

        return response()->json(['message' => 'Status Jadwal berhasil diperbarui!']);
    }

    // 4. Membatalkan/Menghapus jadwal (PBI-10)
    public function destroy($id_jadwal_pickup)
    {
        $jadwal = JadwalPickup::findOrFail($id_jadwal_pickup);
        $jadwal->delete();

        return response()->json(['message' => 'Jadwal berhasil dibatalkan.']);
    }

    // 5. Menampilkan halaman form input kode konfirmasi (PBI-12)
    public function konfirmasi()
    {
        return view('pickup.konfirmasi');
    }

    // 6. Memproses validasi kode pickup (PBI-12)
    public function storeKonfirmasi(Request $request)
    {
        $request->validate([
            'kode_pickup' => 'required|string',
        ]);

        $konfirmasi = KonfirmasiSerahTerima::where('kode_pickup', $request->kode_pickup)->first();

        if (! $konfirmasi) {
            return back()->with('error', 'Kode Pickup tidak valid atau tidak ditemukan.');
        }

        $konfirmasi->update([
            'status_serah_terima' => 'Berhasil',
        ]);

        if ($konfirmasi->jadwalPickup) {
            $konfirmasi->jadwalPickup->update([
                'status_pickup' => 'Selesai',
            ]);
        }

        return redirect()->back()->with('success', 'Konfirmasi serah terima berhasil! Makanan telah diserahkan.');
    }
}