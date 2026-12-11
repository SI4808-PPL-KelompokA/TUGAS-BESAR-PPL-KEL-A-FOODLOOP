@extends('layouts.app')

@section('title', 'Peta Sebaran Makanan')

@section('content')
    <x-kepala-halaman judul="Peta Sebaran Makanan"
                      keterangan="Temukan listing aktif dalam radius Anda. Klik kelompok area untuk melihat makanan." />

    <nav class="fl-saring mb-3">
        <a href="{{ route('cari.index') }}">Daftar makanan</a>
        <a href="{{ route('peta.index') }}" class="aktif" aria-current="page">Peta sebaran makanan</a>
        <a href="{{ route('permintaan.index') }}">Permintaan saya</a>
    </nav>

    {{-- Izin lokasi ditolak (UC 4.1.9, error situation) --}}
    <div id="peringatanLokasi" class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert" hidden>
        <div>
            <div class="fw-semibold">Izin lokasi tidak diberikan</div>
            <div class="small">Lokasi GPS belum tersedia. Masukkan alamat secara manual atau izinkan akses lokasi melalui browser.</div>
        </div>
        <button type="button" id="tombolCoba" class="btn btn-sekunder">Coba izin lokasi lagi</button>
    </div>

    <div id="petaGagal" class="alert alert-warning" role="alert" hidden>
        Peta gagal dimuat. Anda tetap dapat memasukkan dan memilih alamat pada formulir lokasi manual.
    </div>
    <div id="pesanGalat" class="alert alert-danger" role="alert" hidden>
        Gagal memuat data makanan. Silakan coba lagi.
    </div>

    {{-- Lokasi dan radius --}}
    <div class="mb-3">
        <x-panel judul="Lokasi pencarian">
            <div class="row g-2 align-items-end">
                <div class="col-lg-6">
                    <label for="lokasiTeks" class="form-label">Lokasi</label>
                    <input type="text" id="lokasiTeks" class="form-control" value="Mencari lokasi Anda..." readonly>
                </div>
                <div class="col-auto">
                    <button type="button" id="tombolUbahLokasi" class="btn btn-sekunder">Ubah lokasi</button>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="pilihRadius" class="form-label">Radius</label>
                    <select id="pilihRadius" class="form-select">
                        @foreach ($radiusPilihan as $r)
                            <option value="{{ $r }}" @selected($r === $radiusDefault)>{{ $r }} km</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="button" id="tombolTerapkan" class="btn btn-utama">Terapkan</button>
                </div>
            </div>
        </x-panel>
    </div>

    <div class="row g-3">
        {{-- Peta --}}
        <div class="col-lg-8">
            <x-panel judul="Peta">
                <div class="ratio ratio-16x9">
                    <div id="peta" role="region" aria-label="Peta sebaran makanan"></div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <p class="form-text mb-0">
                        Lingkaran bernomor: jumlah listing per area (titik pengambilan). Garis putus-putus: batas radius.
                    </p>
                    <button type="button" id="tombolPusatkan" class="btn btn-sekunder btn-sm">Pusatkan lokasi saya</button>
                </div>
            </x-panel>
        </div>

        <div class="col-lg-4">
            {{-- Lokasi manual (tampil saat izin ditolak atau "Ubah lokasi") --}}
            <div id="panelManual" class="mb-3" hidden>
                <x-panel judul="Tentukan lokasi manual">
                    <label for="inputAlamat" class="form-label">Alamat atau nama tempat</label>
                    <input type="text" id="inputAlamat" class="form-control mb-2" placeholder="Contoh: Jl. Ganesha No. 10, Bandung">
                    <button type="button" id="tombolCariAlamat" class="btn btn-sekunder w-100 mb-2">Cari alamat</button>
                    <div id="galatAlamat" class="alert alert-danger py-2 small mb-2" role="alert" hidden></div>
                    <div id="daftarAlamat" class="list-group mb-2"></div>

                    <div id="kotakDipilih" class="border rounded p-2 mb-2" hidden>
                        <div class="fl-cap">Alamat dipilih</div>
                        <div id="alamatDipilih" class="small"></div>
                    </div>

                    <p class="form-text">Anda juga dapat mengklik langsung di peta untuk menaruh titik. Radius dihitung dari titik pilihan, bukan lokasi GPS Anda.</p>
                    <p class="form-text">Pencarian alamat memakai layanan OpenStreetMap (Nominatim).</p>
                    <button type="button" id="tombolGunakan" class="btn btn-sekunder w-100">Gunakan lokasi ini</button>
                </x-panel>
            </div>

            {{-- Daftar makanan di sekitar --}}
            <x-panel judul="Makanan di sekitar Anda">
                <p id="ringkasan" class="form-text">Menunggu lokasi...</p>

                <div id="tanpaHasil" hidden>
                    <p class="mb-2">Tidak ada makanan tersedia di sekitar Anda.</p>
                    <button type="button" id="tombolPerbesar" class="btn btn-sekunder btn-sm" hidden>Perbesar radius ke 5 km</button>
                </div>

                <div id="daftarKelompok"></div>
                <p id="diperbarui" class="fl-cap mt-2 mb-0"></p>
            </x-panel>
        </div>
    </div>
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const URL_DATA = @json(route('peta.data'));
            const RADIUS_SARAN = 5;                 // saran saat tidak ada hasil (proposal 4.5.45)
            const PUSAT_AWAL = [-6.9175, 107.6191]; // Bandung, hanya tampilan awal peta

            const el = function (id) { return document.getElementById(id); };
            const bikin = function (tag, kelas, teks) {
                const n = document.createElement(tag);
                if (kelas) n.className = kelas;
                if (teks !== undefined && teks !== null) n.textContent = teks;
                return n;
            };
            const koma = function (angka) { return String(angka).replace('.', ','); };

            let pusat = null;         // {lat, lng, label}
            let pilihanManual = null; // {lat, lng, label}
            let peta = null, lapisanHasil = null, lapisanPusat = null, penandaManual = null;
            let marker = {};

            // ---------- Peta (Leaflet + OpenStreetMap) ----------
            if (typeof L !== 'undefined') {
                try {
                    peta = L.map('peta').setView(PUSAT_AWAL, 13);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; kontributor <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                    }).addTo(peta);
                    lapisanHasil = L.layerGroup().addTo(peta);
                    lapisanPusat = L.layerGroup().addTo(peta);
                    peta.on('click', function (e) {
                        if (!el('panelManual').hidden) pilihTitikManual(e.latlng.lat, e.latlng.lng, 'Titik dipilih di peta');
                    });
                } catch (e) {
                    peta = null;
                }
            }
            if (!peta) {
                el('petaGagal').hidden = false;
                el('panelManual').hidden = false;
            }

            // ---------- Tampilan hasil ----------
            function teksTipe(l) {
                if (l.tipe === 'Diskon' && l.harga) return 'Diskon \u2022 Rp' + Number(l.harga).toLocaleString('id-ID');
                return l.tipe || 'Gratis';
            }

            function kartuListing(l) {
                const kotak = bikin('div', 'border rounded p-2 mb-2');
                const baris = bikin('div', 'd-flex justify-content-between align-items-start gap-2');
                baris.appendChild(bikin('div', 'fw-semibold', l.nama_makanan));
                baris.appendChild(bikin('span', 'fl-cap', teksTipe(l)));
                kotak.appendChild(baris);
                kotak.appendChild(bikin('div', 'small', (l.mitra || 'Donatur') + (l.kategori ? ' \u2022 ' + l.kategori : '')));
                kotak.appendChild(bikin('div', 'form-text',
                    l.sisa_porsi + ' porsi tersisa' + (l.batas_ambil ? ' \u2022 s.d. ' + l.batas_ambil : '')));
                const aksi = bikin('div', 'text-end mt-1');
                const a = bikin('a', 'btn btn-sekunder btn-sm', 'Ajukan permintaan');
                a.href = l.url_ajukan;
                aksi.appendChild(a);
                kotak.appendChild(aksi);
                return kotak;
            }

            function isiPopup(k) {
                const w = bikin('div');
                w.appendChild(bikin('div', 'fw-semibold', k.nama_titik));
                w.appendChild(bikin('div', 'fl-cap mb-2', koma(k.jarak_km) + ' km dari Anda'));
                k.listing.forEach(function (l) { w.appendChild(kartuListing(l)); });
                return w;
            }

            function barisKelompok(k) {
                const g = bikin('div', 'mb-3');
                const kepala = bikin('button', 'btn btn-sekunder btn-sm w-100 d-flex justify-content-between mb-2');
                kepala.type = 'button';
                kepala.appendChild(bikin('span', null, k.nama_titik));
                kepala.appendChild(bikin('span', null, k.listing.length + ' listing \u2022 ' + koma(k.jarak_km) + ' km'));
                kepala.addEventListener('click', function () {
                    if (peta && marker[k.id_titik]) {
                        peta.flyTo([k.lat, k.lng], Math.max(peta.getZoom(), 15));
                        marker[k.id_titik].openPopup();
                    }
                });
                g.appendChild(kepala);
                k.listing.forEach(function (l) { g.appendChild(kartuListing(l)); });
                return g;
            }

            function gambarPeta(hasil) {
                lapisanHasil.clearLayers();
                lapisanPusat.clearLayers();
                marker = {};

                const titikPusat = [hasil.pusat.lat, hasil.pusat.lng];
                const lingkaranRadius = L.circle(titikPusat, {
                    radius: hasil.radius_km * 1000, color: 'currentColor', weight: 1.5, dashArray: '6 6', fill: false
                }).addTo(lapisanPusat);
                L.circleMarker(titikPusat, {
                    radius: 7, color: 'currentColor', weight: 2, fillColor: 'currentColor', fillOpacity: 1
                }).bindTooltip(pusat && pusat.manual ? 'Lokasi pilihan' : 'Lokasi Anda', { permanent: true, direction: 'right' })
                  .addTo(lapisanPusat);

                hasil.kelompok.forEach(function (k) {
                    const ikon = L.divIcon({
                        className: '',
                        iconSize: [36, 36],
                        iconAnchor: [18, 18],
                        html: '<div class="d-flex align-items-center justify-content-center h-100">' +
                              '<span class="fl-data border bg-body rounded-pill px-2">' + k.listing.length + '</span></div>'
                    });
                    marker[k.id_titik] = L.marker([k.lat, k.lng], { icon: ikon, title: k.nama_titik })
                        .bindPopup(isiPopup(k), { minWidth: 240, maxWidth: 320 })
                        .addTo(lapisanHasil);
                });

                peta.fitBounds(lingkaranRadius.getBounds(), { padding: [16, 16] });

                if (hasil.kelompok.length === 0) {
                    L.popup({ closeButton: false, autoClose: false, closeOnClick: false })
                        .setLatLng(titikPusat)
                        .setContent('Tidak ada makanan tersedia di sekitar Anda')
                        .openOn(peta);
                }
            }

            function render(hasil) {
                const daftar = el('daftarKelompok');
                daftar.replaceChildren();

                el('ringkasan').textContent = hasil.total_listing + ' listing aktif \u2022 ' +
                    hasil.total_area + ' area \u2022 Radius ' + hasil.radius_km + ' km';
                el('tanpaHasil').hidden = hasil.kelompok.length > 0;
                el('tombolPerbesar').hidden = hasil.radius_km >= RADIUS_SARAN;
                el('diperbarui').textContent = 'Data ' + hasil.diperbarui;

                if (peta) gambarPeta(hasil);
                hasil.kelompok.forEach(function (k) { daftar.appendChild(barisKelompok(k)); });
            }

            function kosongkan(pesan) {
                el('daftarKelompok').replaceChildren();
                el('tanpaHasil').hidden = true;
                el('diperbarui').textContent = '';
                el('ringkasan').textContent = pesan;
                if (peta) { lapisanHasil.clearLayers(); lapisanPusat.clearLayers(); }
            }

            // ---------- Ambil data ----------
            function muatData() {
                if (!pusat) return;
                el('pesanGalat').hidden = true;
                el('ringkasan').textContent = 'Memuat data...';

                const q = new URLSearchParams({ lat: pusat.lat, lng: pusat.lng, radius: el('pilihRadius').value });
                fetch(URL_DATA + '?' + q.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(render)
                    .catch(function () {
                        el('pesanGalat').hidden = false;
                        el('ringkasan').textContent = '';
                    });
            }

            // ---------- Lokasi GPS ----------
            function hapusPenandaManual() {
                if (penandaManual) { penandaManual.remove(); penandaManual = null; }
            }

            function setPusat(lat, lng, label, manual) {
                pusat = { lat: lat, lng: lng, label: label, manual: !!manual };
                el('lokasiTeks').value = label;
            }

            function lokasiDitolak() {
                pusat = null;
                el('lokasiTeks').value = 'Lokasi belum ditentukan';
                el('peringatanLokasi').hidden = false;
                el('panelManual').hidden = false;
                kosongkan('Tentukan lokasi pencarian agar FoodLoop dapat menampilkan makanan di sekitar Anda.');
            }

            function mintaLokasi() {
                el('lokasiTeks').value = 'Mencari lokasi Anda...';
                if (!('geolocation' in navigator)) { lokasiDitolak(); return; }

                navigator.geolocation.getCurrentPosition(function (pos) {
                    el('peringatanLokasi').hidden = true;
                    el('panelManual').hidden = true;
                    hapusPenandaManual();
                    setPusat(pos.coords.latitude, pos.coords.longitude,
                        'Lokasi saya \u2022 ' + pos.coords.latitude.toFixed(4) + ', ' + pos.coords.longitude.toFixed(4));
                    muatData();
                }, lokasiDitolak, { timeout: 10000, maximumAge: 60000 });
            }

            // ---------- Lokasi manual ----------
            function galatAlamat(teks) {
                const k = el('galatAlamat');
                k.textContent = teks;
                k.hidden = false;
            }

            function pilihTitikManual(lat, lng, label) {
                pilihanManual = { lat: lat, lng: lng, label: label };
                el('alamatDipilih').textContent = label;
                el('kotakDipilih').hidden = false;
                el('galatAlamat').hidden = true;

                if (peta) {
                    if (penandaManual) penandaManual.remove();
                    penandaManual = L.marker([lat, lng], {
                        icon: L.divIcon({
                            className: '', iconSize: [96, 24], iconAnchor: [48, 12],
                            html: '<span class="fl-cap border bg-body px-2">Lokasi pilihan</span>'
                        })
                    }).addTo(peta);
                    peta.flyTo([lat, lng], 15);
                }
            }

            function cariAlamat() {
                const kata = el('inputAlamat').value.trim();
                if (!kata) return;

                const tombol = el('tombolCariAlamat');
                const daftar = el('daftarAlamat');
                tombol.disabled = true;
                el('galatAlamat').hidden = true;
                daftar.replaceChildren();

                // Geocoding OpenStreetMap (Nominatim), hanya dipanggil saat tombol ditekan.
                fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=id&q=' +
                      encodeURIComponent(kata), { headers: { Accept: 'application/json' } })
                    .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(function (hasil) {
                        if (!hasil.length) {
                            galatAlamat('Alamat tidak ditemukan. Coba kata kunci lain atau klik langsung di peta.');
                            return;
                        }
                        hasil.forEach(function (h) {
                            const b = bikin('button', 'list-group-item list-group-item-action small', h.display_name);
                            b.type = 'button';
                            b.addEventListener('click', function () {
                                pilihTitikManual(parseFloat(h.lat), parseFloat(h.lon), h.display_name);
                            });
                            daftar.appendChild(b);
                        });
                    })
                    .catch(function () {
                        galatAlamat('Pencarian alamat gagal. Klik langsung di peta untuk memilih lokasi.');
                    })
                    .finally(function () { tombol.disabled = false; });
            }

            // ---------- Tombol ----------
            el('tombolCoba').addEventListener('click', mintaLokasi);
            el('tombolUbahLokasi').addEventListener('click', function () {
                el('panelManual').hidden = !el('panelManual').hidden;
            });
            el('tombolTerapkan').addEventListener('click', function () {
                if (pusat) muatData(); else mintaLokasi();
            });
            el('tombolPerbesar').addEventListener('click', function () {
                el('pilihRadius').value = String(RADIUS_SARAN);
                muatData();
            });
            el('tombolPusatkan').addEventListener('click', function () {
                if (peta && pusat) peta.setView([pusat.lat, pusat.lng], 14);
            });
            el('tombolCariAlamat').addEventListener('click', cariAlamat);
            el('inputAlamat').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); cariAlamat(); }
            });
            el('tombolGunakan').addEventListener('click', function () {
                if (!pilihanManual) { galatAlamat('Pilih alamat atau klik di peta terlebih dahulu.'); return; }
                hapusPenandaManual();
                setPusat(pilihanManual.lat, pilihanManual.lng, 'Lokasi manual \u2022 ' + pilihanManual.label, true);
                el('peringatanLokasi').hidden = true;
                el('panelManual').hidden = true;
                muatData();
            });

            mintaLokasi();
        })();
    </script>
@endpush
