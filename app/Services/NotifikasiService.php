<?php

namespace App\Services;

use App\Models\Notifikasi;

class NotifikasiService
{
    /**
     * Notifikasi kepada Donatur ketika ada permintaan baru.
     */
    public function permintaanBaru(
        int $idDonatur,
        int $idPermintaan
    ): Notifikasi {
        return Notifikasi::create([
            'id_pengguna' => $idDonatur,
            'jenis_perubahan' => 'Permintaan Baru',
            'id_objek' => $idPermintaan,
            'isi_notifikasi' => 'Ada permintaan baru untuk listing makanan kamu.',
        ]);
    }

    /**
     * Membuat notifikasi ketika status permintaan berubah.
     */
    public function statusPermintaanBerubah(
        int $idPengguna,
        int $idPermintaan,
        string $statusBaru
    ): Notifikasi {
        return $this->buatNotifikasiPerubahanStatus(
            $idPengguna,
            'Status Permintaan',
            $idPermintaan,
            $statusBaru
        );
    }

    /**
     * Membuat notifikasi ketika status pickup berubah.
     */
    public function statusPickupBerubah(
        int $idPengguna,
        int $idPickup,
        string $statusBaru
    ): Notifikasi {
        return $this->buatNotifikasiPerubahanStatus(
            $idPengguna,
            'Status Pickup',
            $idPickup,
            $statusBaru
        );
    }

    /**
     * Membuat notifikasi perubahan status permintaan atau pickup.
     */
    private function buatNotifikasiPerubahanStatus(
        int $idPengguna,
        string $jenisPerubahan,
        int $idObjek,
        string $statusBaru
    ): Notifikasi {
        $jenisObjek = match ($jenisPerubahan) {
            'Status Permintaan' => 'permintaan',
            'Status Pickup' => 'pickup',
        };

        return Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'jenis_perubahan' => $jenisPerubahan,
            'id_objek' => $idObjek,
            'isi_notifikasi' => 'Status ' . $jenisObjek . ' makanan kamu telah berubah menjadi ' . $statusBaru . '.',
        ]);
    }

    /**
     * Notifikasi kepada pengikut Mitra ketika ada listing baru.
     */
    public function listingBaru(
        int $idPenerima,
        int $idListing
    ): Notifikasi {
        return Notifikasi::create([
            'id_pengguna' => $idPenerima,
            'jenis_perubahan' => 'Listing Baru',
            'id_objek' => $idListing,
            'isi_notifikasi' => 'Mitra yang kamu ikuti baru saja membuat listing makanan.',
        ]);
    }
}
