<?php

namespace App\Http\Controllers;

use App\Models\JadwalPickup;
use Illuminate\Http\Request;

class JadwalPickupController extends Controller
{
    // 1. Menampilkan daftar jadwal pickup (Read)
    public function index()
    {
        // Mengambil semua data jadwal pickup
        $jadwals = JadwalPickup::all();
        
        // Nanti akan diarahkan ke halaman view (frontend)
        // return view('jadwal.index', compact('jadwals'));
        return view('jadwal.index', compact('jadwals')); // Untuk uji coba sementara
    }

    // 2. Menyimpan jadwal pickup baru (Create)
    public function store(Request $request)
    {
        // Validasi input
    $request->validate([
    'tanggal' => 'required|date',
    'waktu_pickup' => 'required',
    'status_pickup' => 'in:Dijadwalkan,Dalam pengantaran,Diserahkan,Selesai,Dibatalkan',
    ]);
    
// Gabungkan tanggal dan jam menjadi format datetime MySQL
        $waktu_pickup_lengkap = $request->tanggal . ' ' . $request->waktu_pickup . ':00';

        // Simpan ke database dengan kolom yang tepat
        JadwalPickup::create([
            'id_titik' => $request->id_titik,
            'waktu_pickup' => $waktu_pickup_lengkap,
            'status_pickup' => $request->status_pickup,
        ]);
        return redirect('/jadwal-pickup')->with('success', 'Jadwal Pickup berhasil diajukan!');
    }

    // 3. Mengubah data/status jadwal (Update)
    public function update(Request $request, $id_jadwal_pickup)
    {
        $jadwal = JadwalPickup::findOrFail($id_jadwal_pickup);
        
        // Memperbarui status 
        $jadwal->update($request->all());

        return response()->json(['message' => 'Status Jadwal berhasil diperbarui!']);
    }

    // 4. Membatalkan/Menghapus jadwal (Delete)
    public function destroy($id_jadwal_pickup)
    {
        $jadwal = JadwalPickup::findOrFail($id_jadwal_pickup);
        $jadwal->delete();

        return response()->json(['message' => 'Jadwal berhasil dibatalkan.']);
    }
}