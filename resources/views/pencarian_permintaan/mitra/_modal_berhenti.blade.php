<div class="modal fade" id="modalBerhenti" tabindex="-1" aria-labelledby="judulModalBerhenti" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="judulModalBerhenti">Berhenti mengikuti mitra?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-2">{{ $mitra->nama_mitra }}</p>
                <p class="mb-2">
                    Setelah berhenti mengikuti, Anda tidak lagi menerima notifikasi khusus listing makanan baru dari mitra ini.
                </p>
                <p class="text-muted mb-0">
                    Profil dan listing aktif tetap dapat dilihat. Status akan kembali menjadi "Ikuti", dan Anda dapat mengikuti lagi kapan saja.
                </p>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-sekunder" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="{{ route('mitra.berhenti-ikuti', $mitra) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-utama">Berhenti mengikuti</button>
                </form>
            </div>
        </div>
    </div>
</div>
