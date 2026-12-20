<div class="modal fade" id="modalDetailSaya" tabindex="-1" aria-labelledby="judulDetailSaya" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="judulDetailSaya">Detail permintaan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Donatur</dt>
                    <dd class="col-sm-8" id="dsDonatur"></dd>
                    <dt class="col-sm-4">Kategori</dt>
                    <dd class="col-sm-8" id="dsKategori"></dd>
                    <dt class="col-sm-4">Tipe listing</dt>
                    <dd class="col-sm-8" id="dsTipe"></dd>
                    <dt class="col-sm-4">Jumlah Porsi</dt>
                    <dd class="col-sm-8" id="dsPorsi"></dd>
                    <dt class="col-sm-4">Diajukan</dt>
                    <dd class="col-sm-8" id="dsWaktu"></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8" id="dsStatus"></dd>
                    <dt class="col-sm-4">Catatan</dt>
                    <dd class="col-sm-8 text-break" id="dsCatatan" style="white-space: pre-line;"></dd>
                </dl>
            </div>
            <div class="modal-footer justify-content-between">
                <form id="formBatalkan" method="POST" hidden>
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-danger"
                            onclick="return confirm('Batalkan permintaan ini?')">Batalkan permintaan</button>
                </form>
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const modal = document.getElementById('modalDetailSaya');
                if (!modal) return;
                modal.addEventListener('show.bs.modal', function (e) {
                    const d = e.relatedTarget.dataset;
                    document.getElementById('dsDonatur').textContent = d.donatur;
                    document.getElementById('dsKategori').textContent = d.kategori;
                    document.getElementById('dsTipe').textContent = d.tipe;
                    document.getElementById('dsPorsi').textContent = d.porsi + ' porsi';
                    document.getElementById('dsWaktu').textContent = d.waktu;
                    document.getElementById('dsStatus').textContent = d.status;
                    document.getElementById('dsCatatan').textContent = d.catatan || '-';

                    // Batalkan hanya untuk permintaan yang masih Menunggu.
                    const form = document.getElementById('formBatalkan');
                    form.action = d.batalkan;
                    form.hidden = d.status !== 'Menunggu';
                });
            })();
        </script>
    @endpush
@endonce