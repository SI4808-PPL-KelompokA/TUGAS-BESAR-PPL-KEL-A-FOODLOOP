<?php

namespace App\Http\Controllers\Pickup;

use App\Http\Controllers\Controller;
use App\Models\JadwalPickup;
use App\Models\KonfirmasiSerahTerima;
use App\Models\Permintaan;
use App\Models\TugasPengantaran;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalPickupController extends Controller
{
    /** Slot yang sama dengan pilihan di form pickup/index.blade.php. */
    private const SLOT_JAM = ['09:00', '11:00', '13:00', '15:00', '17:00'];

    public function index()
    {
        $user = auth()->user();

        $query = JadwalPickup::with(['titikPengambilan', 'donatur', 'penerima', 'konfirmasiSerahTerima'])
            ->latest('id_jadwal_pickup');

        $namaPeran = $user->peran?->nama_peran;
        $permintaanList = collect();

        if ($namaPeran === 'Mitra/Donatur') {
            $query->where('id_donatur', $user->id_pengguna);
        } elseif ($namaPeran === 'Penerima') {
            $query->where('id_penerima', $user->id_pengguna);

            $idTerpakai = JadwalPickup::whereNotNull('id_permintaan')
                ->where('status_jadwal', '!=', 'Dibatalkan')
                ->pluck('id_permintaan');

            $permintaanList = Permintaan::with('listing.titikPengambilan')
                ->where('id_penerima', $user->id_pengguna)
                ->where('status_permintaan', Permintaan::DISETUJUI)
                ->whereNotIn('id_permintaan', $idTerpakai)
                ->latest('id_permintaan')
                ->get();
        }

        $jadwals = $query->get();

        return view('pickup.index', compact('jadwals', 'permintaanList'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->peran?->nama_peran !== 'Penerima') {
            return back()->with('galat', 'Hanya penerima yang dapat mengajukan jadwal pickup.');
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam' => ['required', Rule::in(self::SLOT_JAM)],
            'id_permintaan' => ['required', 'integer'],
        ], [
            'required' => 'Kolom ini wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal pengambilan tidak boleh sebelum hari ini.',
            'jam.in' => 'Pilih slot waktu yang tersedia.',
            'id_permintaan.integer' => 'Permintaan tidak valid.',
        ]);

        $idPenerima = (int) $user->id_pengguna;
        $slotWaktu = Carbon::parse($validated['tanggal'].' '.$validated['jam']);

        if ($slotWaktu->isPast()) {
            return back()->withInput()->withErrors(['jam' => 'Slot waktu ini sudah lewat. Pilih slot berikutnya.']);
        }

        $hasil = DB::transaction(function () use ($validated, $idPenerima, $slotWaktu) {
            $permintaan = Permintaan::with('listing.titikPengambilan.mitra')
                ->where('id_permintaan', $validated['id_permintaan'])
                ->lockForUpdate()
                ->first();

            if (! $permintaan || (int) $permintaan->id_penerima !== $idPenerima) {
                return ['galat' => 'Permintaan tidak ditemukan atau bukan milik Anda.'];
            }

            if ($permintaan->status_permintaan !== Permintaan::DISETUJUI) {
                return ['galat' => 'Hanya permintaan berstatus Disetujui yang dapat dijadwalkan.'];
            }

            $sudahAdaJadwal = JadwalPickup::where('id_permintaan', $permintaan->id_permintaan)
                ->where('status_jadwal', '!=', 'Dibatalkan')
                ->lockForUpdate()
                ->exists();

            if ($sudahAdaJadwal) {
                return ['galat' => 'Permintaan ini sudah memiliki jadwal pickup aktif.'];
            }

            if ($permintaan->listing?->batas_kedaluwarsa && $slotWaktu->gt($permintaan->listing->batas_kedaluwarsa)) {
                return ['galat' => 'Slot waktu melewati batas kedaluwarsa makanan. Pilih waktu yang lebih awal.'];
            }

            $titik = $permintaan->listing?->titikPengambilan;
            $idDonatur = $titik?->mitra?->id_pengguna;

            if (! $titik || ! $idDonatur) {
                return ['galat' => 'Titik pengambilan pada listing permintaan ini tidak ditemukan.'];
            }

            $jadwal = JadwalPickup::create([
                'id_donatur' => $idDonatur,
                'id_penerima' => $idPenerima,
                'id_permintaan' => $permintaan->id_permintaan,
                'slot_waktu' => $slotWaktu,
                'id_titik' => $titik->id_titik,
                'status_jadwal' => 'Menunggu',
            ]);

            $kode = $this->buatKodePickupUnik();

            KonfirmasiSerahTerima::create([
                'id_jadwal_pickup' => $jadwal->id_jadwal_pickup,
                'kode_pickup' => $kode,
                'status_serah_terima' => 'Menunggu',
            ]);

            app(NotifikasiService::class)->statusPickupBerubah(
                (int) $idDonatur,
                (int) $jadwal->id_jadwal_pickup,
                'Menunggu'
            );

            return ['kode' => $kode];
        });

        if (isset($hasil['galat'])) {
            return back()
                ->withInput()
                ->with('galat', $hasil['galat']);
        }

        return redirect()
            ->route('pickup.index')
            ->with('sukses', "Jadwal pickup berhasil diajukan (Kode Pickup: {$hasil['kode']}). Menunggu persetujuan donatur.");
    }

    public function setujui(JadwalPickup $jadwal)
    {
        if ((int) $jadwal->id_donatur !== (int) auth()->id()) {
            return back()->with('galat', 'Anda tidak memiliki akses untuk menyetujui jadwal pickup ini.');
        }

        if ($jadwal->status_jadwal !== 'Menunggu') {
            return back()->with('galat', 'Hanya jadwal berstatus Menunggu yang dapat disetujui.');
        }

        DB::transaction(function () use ($jadwal) {
            $jadwal->update([
                'status_jadwal' => 'Disetujui',
            ]);

            if (! $jadwal->konfirmasiSerahTerima) {
                KonfirmasiSerahTerima::create([
                    'id_jadwal_pickup' => $jadwal->id_jadwal_pickup,
                    'kode_pickup' => $this->buatKodePickupUnik(),
                    'status_serah_terima' => 'Menunggu',
                ]);
            }

            TugasPengantaran::firstOrCreate(
                ['id_jadwal_pickup' => $jadwal->id_jadwal_pickup],
                [
                    'id_relawan' => null,
                    'status_pengantaran' => 'Tersedia',
                ]
            );

            app(NotifikasiService::class)->statusPickupBerubah(
                (int) $jadwal->id_penerima,
                (int) $jadwal->id_jadwal_pickup,
                'Disetujui'
            );
        });

        return redirect()
            ->route('pickup.index')
            ->with('sukses', 'Jadwal pickup berhasil disetujui dan tugas pengantaran tersedia untuk relawan.');
    }

    public function batalkan(JadwalPickup $jadwal)
    {
        $userId = (int) auth()->id();

        if ((int) $jadwal->id_donatur !== $userId && (int) $jadwal->id_penerima !== $userId) {
            return back()->with('galat', 'Anda tidak memiliki akses untuk membatalkan jadwal pickup ini.');
        }

        if (! in_array($jadwal->status_jadwal, ['Menunggu', 'Disetujui', 'Dijadwalkan'], true)) {
            return back()->with('galat', 'Jadwal pickup ini sudah tidak dapat dibatalkan.');
        }

        // Penerima hanya boleh membatalkan jadwal yang belum disetujui donatur.
        if ((int) $jadwal->id_penerima === $userId && $jadwal->status_jadwal !== 'Menunggu') {
            return back()->with('galat', 'Jadwal yang sudah disetujui donatur tidak dapat dibatalkan.');
        }

        if ($jadwal->tugasPengantaran && $jadwal->tugasPengantaran->status_pengantaran !== 'Tersedia') {
            return back()->with('galat', 'Jadwal yang sudah diambil relawan tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($jadwal, $userId) {
            if ($jadwal->tugasPengantaran && $jadwal->tugasPengantaran->status_pengantaran === 'Tersedia') {
                $jadwal->tugasPengantaran->delete();
            }

            $jadwal->update([
                'status_jadwal' => 'Dibatalkan',
            ]);

            $idTujuan = $userId === (int) $jadwal->id_donatur
                ? (int) $jadwal->id_penerima
                : (int) $jadwal->id_donatur;

            if ($idTujuan > 0 && $idTujuan !== $userId) {
                app(NotifikasiService::class)->statusPickupBerubah(
                    $idTujuan,
                    (int) $jadwal->id_jadwal_pickup,
                    'Dibatalkan'
                );
            }
        });

        return redirect()
            ->route('pickup.index')
            ->with('sukses', 'Jadwal pickup telah dibatalkan.');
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

        $konfirmasi = KonfirmasiSerahTerima::with('jadwalPickup.permintaan')
            ->where('kode_pickup', $kode)
            ->first();

        if (! $konfirmasi || ! $konfirmasi->jadwalPickup || (int) $konfirmasi->jadwalPickup->id_donatur !== (int) $user->id_pengguna) {
            return back()
                ->withInput()
                ->with('galat', 'Kode pickup tidak valid atau bukan milik jadwal pickup Anda.');
        }

        if ($konfirmasi->jadwalPickup->status_jadwal === 'Menunggu') {
            return back()
                ->withInput()
                ->with('galat', 'Jadwal pickup belum disetujui. Silakan setujui jadwal terlebih dahulu di halaman Jadwal Pickup.');
        }

        if ($konfirmasi->jadwalPickup->status_jadwal === 'Dibatalkan') {
            return back()
                ->withInput()
                ->with('galat', 'Jadwal pickup ini sudah dibatalkan sehingga kode tidak dapat dikonfirmasi.');
        }

        if ($konfirmasi->status_serah_terima !== 'Menunggu') {
            return back()
                ->withInput()
                ->with('galat', 'Kode pickup ini sudah pernah diverifikasi atau tidak lagi berstatus Menunggu.');
        }

        $galatPermintaan = DB::transaction(function () use ($konfirmasi) {
            $permintaan = $konfirmasi->jadwalPickup->permintaan;

            if ($permintaan && ($galat = $permintaan->selesaikan())) {
                return $galat;
            }

            $konfirmasi->update([
                'status_serah_terima' => 'Berhasil',
            ]);

            $konfirmasi->jadwalPickup->update([
                'status_jadwal' => 'Selesai',
            ]);

            app(NotifikasiService::class)->statusPickupBerubah(
                (int) $konfirmasi->jadwalPickup->id_penerima,
                (int) $konfirmasi->jadwalPickup->id_jadwal_pickup,
                'Selesai'
            );

            return null;
        });

        if ($galatPermintaan) {
            return back()
                ->withInput()
                ->with('galat', $galatPermintaan);
        }

        return redirect()
            ->route('pickup.konfirmasi')
            ->with('sukses', 'Konfirmasi serah terima berhasil! Status jadwal pickup telah diperbarui menjadi Selesai.');
    }

    private function buatKodePickupUnik(): string
    {
        do {
            $kode = 'FL-'.random_int(1000, 9999);
        } while (KonfirmasiSerahTerima::where('kode_pickup', $kode)->exists());

        return $kode;
    }
}