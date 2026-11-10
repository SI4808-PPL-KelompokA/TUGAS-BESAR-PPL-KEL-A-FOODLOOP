<div class="modal fade" id="modalKeluar" tabindex="-1" aria-labelledby="judulModalKeluar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body">
                <h2 class="h5 fw-bold" id="judulModalKeluar">Keluar dari aplikasi?</h2>
                <p class="text-muted mb-4">Kamu perlu masuk lagi untuk memakai FoodLoop.</p>
                <form method="POST" action="{{ route('logout') }}" class="d-flex justify-content-end gap-2">
                    @csrf
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-utama">Ya, keluar</button>
                </form>
            </div>
        </div>
    </div>
</div>
