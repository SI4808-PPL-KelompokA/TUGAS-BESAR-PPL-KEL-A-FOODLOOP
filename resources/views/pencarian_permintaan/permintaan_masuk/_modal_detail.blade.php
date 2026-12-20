<div class="modal fade" id="modalDetailPermintaan" tabindex="-1" aria-labelledby="judulDetailPermintaan" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="judulDetailPermintaan">Detail permintaan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <div class="fw-semibold">Kategori</div>
                        <div id="dmKategori"></div>
                    </div>
                    <div class="col-4">
                        <div class="fw-semibold">Tipe listing</div>
                        <div id="dmTipe"></div>
                    </div>
                    <div class="col-4">
                        <div class="fw-semibold">Jumlah Porsi</div>
                        <div id="dmPorsi"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="fw-semibold">Catatan</div>
                    <div id="dmCatatan" class="border rounded p-2 bg-light text-break" style="white-space: pre-line; min-height: 5rem;"></div>
                </div>

                <hr>
                <p class="mb-1">Jumlah stock tersisa : <span id="dmStok"></span> porsi</p>
                <p class="mb-0" id="dmInfo"></p>
            </div>

            <div class="modal-footer justify-content-between" id="dmAksi">
                <form id="formTerima" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-dark" id="tombolTerima">Terima</button>
                </form>
                <form id="formTolak" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-dark">Tolak</button>
                </form>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const modal = document.getElementById('modalDetailPermintaan');
                if (!modal) return;

                modal.addEventListener('show.bs.modal', function (e) {
                    const d = e.relatedTarget.dataset;
                    const porsi = parseInt(d.porsi, 10);
                    const stok = parseInt(d.stok, 10);
                    const menunggu = d.status === 'Menunggu';
                    const cukup = stok >= porsi;

                    document.getElementById('judulDetailPermintaan').textContent = d.penerima;
                    document.getElementById('dmKategori').textContent = d.kategori;
                    document.getElementById('dmTipe').textContent = d.tipe;
                    document.getElementById('dmPorsi').textContent = porsi + ' porsi';
                    document.getElementById('dmCatatan').textContent = d.catatan || '-';
                    document.getElementById('dmStok').textContent = stok;

                    let info;
                    if (!menunggu) {
                        info = 'Permintaan ini sudah ' + d.status.toLowerCase() + '.';
                    } else if (cukup) {
                        info = 'Anda bisa menerima permintaan dari ' + d.penerima;
                    } else {
                        info = 'Stok tidak cukup untuk menerima permintaan ini.';
                    }
                    document.getElementById('dmInfo').textContent = info;

                    document.getElementById('formTerima').action = d.setujui;
                    document.getElementById('formTolak').action = d.tolak;
                    document.getElementById('tombolTerima').disabled = !cukup;
                    document.getElementById('dmAksi').hidden = !menunggu;
                });
            })();
        </script>
    @endpush
@endonce