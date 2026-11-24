@php
    $kategoriTersedia = $listingAktif->pluck('kategori')->filter()->unique('id_kategori_makanan')->sortBy('nama_kategori');
    $listingDipilih = old('id_listing', $listingTerpilih?->getKey());
@endphp

<div class="modal fade" id="modalAjukan" tabindex="-1" aria-labelledby="judulModalAjukan" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('permintaan.store') }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="judulModalAjukan">Tambah Permintaan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="filterKategori" class="form-label">Kategori</label>
                            <select id="filterKategori" class="form-select">
                                <option value="">Semua kategori</option>
                                @foreach ($kategoriTersedia as $k)
                                    <option value="{{ $k->id_kategori_makanan }}">{{ $k->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="inputPorsi" class="form-label">Jumlah Porsi</label>
                            <input type="number" id="inputPorsi" name="jumlah_porsi" min="1"
                                   value="{{ old('jumlah_porsi') }}"
                                   class="form-control @error('jumlah_porsi') is-invalid @enderror" placeholder="Contoh: 5">
                            @error('jumlah_porsi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="pilihListing" class="form-label">Listing</label>
                            <select id="pilihListing" name="id_listing"
                                    class="form-select @error('id_listing') is-invalid @enderror">
                                <option value="">Pilih listing...</option>
                                @foreach ($listingAktif as $l)
                                    <option value="{{ $l->getKey() }}"
                                            data-kategori="{{ $l->id_kategori_makanan }}"
                                            data-sisa="{{ $l->jumlah_porsi }}"
                                            data-tipe="{{ $l->tipe_listing }}"
                                            data-kedaluwarsa="{{ $l->batas_kedaluwarsa ? \Illuminate\Support\Carbon::parse($l->batas_kedaluwarsa)->format('d/m/Y H:i') : '' }}"
                                            @selected((string) $listingDipilih === (string) $l->getKey())>
                                        {{ $l->mitra?->nama_mitra ?? 'Donatur' }} — {{ $l->kategori?->nama_kategori ?? 'Lainnya' }} ({{ $l->jumlah_porsi }} porsi)
                                    </option>
                                @endforeach
                            </select>
                            @error('id_listing')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="infoListing" class="form-text"></div>
                        </div>

                        <div class="col-12">
                            <label for="inputCatatan" class="form-label">Catatan</label>
                            <textarea id="inputCatatan" name="catatan" rows="4" maxlength="255"
                                      class="form-control @error('catatan') is-invalid @enderror"
                                      placeholder="Tulis catatan untuk Donatur (opsional)">{{ old('catatan') }}</textarea>
                            @error('catatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="submit" class="btn btn-outline-dark">Lanjut</button>
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const kategori = document.getElementById('filterKategori');
                const listing = document.getElementById('pilihListing');
                const porsi = document.getElementById('inputPorsi');
                const info = document.getElementById('infoListing');
                if (!kategori || !listing) return;

                const opsi = Array.from(listing.options).filter(function (o) { return o.value !== ''; });

                function perbarui() {
                    const o = listing.selectedOptions[0];
                    if (!o || !o.value) {
                        info.textContent = '';
                        porsi.removeAttribute('max');
                        return;
                    }
                    porsi.max = o.dataset.sisa;
                    info.textContent = 'Sisa ' + o.dataset.sisa + ' porsi · ' + o.dataset.tipe +
                        (o.dataset.kedaluwarsa ? ' · berlaku sampai ' + o.dataset.kedaluwarsa : '');
                }

                function saring() {
                    const k = kategori.value;
                    opsi.forEach(function (o) {
                        const cocok = !k || o.dataset.kategori === k;
                        o.hidden = !cocok;
                        o.disabled = !cocok;
                    });
                    const terpilih = listing.selectedOptions[0];
                    if (terpilih && terpilih.disabled) listing.value = '';
                    perbarui();
                }

                kategori.addEventListener('change', saring);
                listing.addEventListener('change', perbarui);
                perbarui();
            })();
        </script>
    @endpush
@endonce