# Laporan code smell dan keamanan FoodLoop

Syarat asprak PPL sebelum tubes dikumpulkan: lolos pengecekan code smell dan keamanan.
Dipindai pada 15 Desember 2026, pada branch `nugraha` commit `52152d2` (modul 1 dan file bersama sudah diperbaiki). Kode modul lain sama dengan `main`, jadi nomor baris di laporan ini berlaku juga untuk `main` setelah PR ini di-merge.

## Cara memakai laporan ini (untuk anggota dan AI-nya)

1. Cari bagian dengan namamu di **Bagian C**. Kerjakan hanya file modulmu sendiri.
2. Arti label:
   - **Perbaiki**: wajib dikerjakan.
   - **Opsional**: rapikan kalau sempat.
   - **Abaikan**: false positive atau konvensi Laravel; jangan diubah.
3. Perbaiki tanpa mengubah perilaku fitur: tampilan, nama route, pesan ke pengguna, dan isi database tetap sama. Yang berubah hanya susunan kodenya.
4. Pola perbaikan yang dipakai di modul 1, bisa ditiru:
   - **Kode duplikat**: ekstrak blok yang sama ke satu method privat, lalu panggil dari semua tempat.
   - **Method terlalu panjang**: pecah per langkah, misalnya cek akses, validasi, ubah data, kirim notifikasi.
   - **Feature envy** (controller mengubah banyak kolom model lain): pindahkan logikanya ke method di model, misalnya `$klaim->setujui()` atau `$jadwal->batalkan()`.
   - **Pesan validasi disalin di banyak Request**: pindahkan ke `lang/id/<modul>.php`. Contohnya ada di `lang/id/akun_mitra.php` dan `app/Http/Requests/AkunMitra/SimpanTitikRequest.php`.
   - **Mengambil data mitra pengguna yang login**: pakai `$request->user()->wajibMitra()`, yang mengembalikan `Mitra` atau 403. Jangan menulis ulang `mitra()->first()` + `abort_unless`.
5. Setelah memperbaiki:
   - jalankan `php artisan test` dan pastikan tes modulmu tetap lulus;
   - cek halamannya di browser;
   - commit kecil, misalnya `Code smell modul 5: ekstrak cek akses klaim porsi`.
6. Setelah PR ini di-merge, semua anggota menjalankan `composer install`, karena versi library naik (lihat Bagian B).

Kalau memakai AI (Claude Code dan sejenisnya), beri perintah seperti ini:

```
Baca docs/audit/laporan-code-smell-trivy.md bagian C untuk <namamu>.
Perbaiki semua temuan berlabel Perbaiki di file modulku saja, tanpa mengubah
perilaku, tampilan, route, atau database. Ikuti pola di bagian "Cara memakai
laporan ini". Jalankan php artisan test setelahnya, lalu ringkas perubahannya.
```

## Ringkasan

| Pengecekan | Hasil |
|---|---|
| Keamanan (Trivy) | Bersih. 0 kerentanan library, 0 secret, 0 misconfiguration di kode kita. Sisanya hanya Dockerfile bawaan `vendor/laravel/sail` (Abaikan). |
| Code smell | 101 temuan, tidak ada P1 (Mendesak). Yang wajib diperbaiki: **16 temuan Perbaiki** di modul 2–7. Modul 1 dan file bersama tidak punya temuan Perbaiki. |

| Pemilik | Perbaiki | Opsional | Abaikan |
|---|---|---|---|
| Nug (modul 1 + file bersama) | 0 | 0 | 8 |
| Ica (modul 2) | 1 | 4 | 8 |
| Nico (modul 3) | 4 | 5 | 8 |
| Bitha (modul 4) | 2 | 2 | 5 |
| Intan (modul 5) | 5 | 2 | 6 |
| Rhein (modul 6) | 1 | 2 | 8 |
| Clara (modul 7) | 3 | 5 | 6 |

Seeder punya 8 temuan tambahan (data contoh lokal, Bagian D).

Tes saat dipindai: 129 lulus, 4 gagal. Keempatnya `UlasanTest` (modul 7) dan sudah gagal sebelum perbaikan ini, karena `jadwal_pickup.id_donatur` tidak diisi di data tes.

## Cara pengecekan

| Pengecekan | Tool | Yang dipindai |
|---|---|---|
| Code smell | Code Smell Explorer (zip dari asprak), Python | 78 kelas PHP di `app/` dan `database/seeders/` |
| Keamanan | Trivy 0.77.0: `trivy fs --scanners vuln,secret,misconfig .` | Seluruh folder proyek: kode, `composer.lock`, `package-lock.json`, `vendor/`, `.env` |

Catatan:
- Tool code smell dari asprak awalnya diatur untuk repo lain. Daftar file yang dipindai diganti dengan file PHP FoodLoop lewat skrip pembungkus; kode tool-nya tidak diubah.
- Skala keparahan code smell: P1 Mendesak, P2 Tinggi, P3 Sedang, P4 Rendah, P5 Kecil.

## Bagian A. Keamanan (Trivy)

| Target | Kerentanan | Secret | Misconfiguration | Keterangan |
|---|---|---|---|---|
| Kode kita (`app/`, `routes/`, `resources/`, `config/`, `database/`) | - | 0 | 0 | Bersih |
| `composer.lock` | 0 | - | - | Bersih setelah upgrade library di Bagian B |
| `package-lock.json` | 0 | - | - | Bersih |
| `.env` | - | 0 | - | Tidak ditandai. File ini ada di `.gitignore`, jadi tidak pernah masuk repo. |

### Dipisah: vendor dan node_modules (bukan kode kita)

| Lokasi | Temuan | Label | Alasan |
|---|---|---|---|
| `vendor/laravel/sail/runtimes/8.0` sampai `8.5/Dockerfile` | 24 misconfiguration: 18 HIGH (6x DS-0002 image berjalan sebagai root, 12x DS-0029 `apt-get` tanpa `--no-install-recommends`) dan 6 LOW (DS-0026 tanpa HEALTHCHECK) | **Abaikan** | Bawaan paket Laravel Sail. Proyek ini memakai XAMPP, bukan Sail atau Docker, dan `vendor/` tidak di-commit. |
| `vendor/laravel/framework/.../package-lock.json` | 0 | - | Bersih |
| `node_modules/` | - | - | Tidak ada (belum di-install) |

Akun contoh berkata sandi `password` hanya dibuat `AkunContohSeeder` saat `APP_ENV=local`, dan tidak ditandai Trivy.

## Bagian B. Perubahan library di PR ini

`composer.lock` dinaikkan untuk menutup kerentanan yang ditemukan Trivy:
- laravel/framework 12.77.0
- nesbot/carbon 3.15.2
- symfony/http-foundation, http-kernel, routing, mailer 7.4.26

Semuanya masih di versi besar yang sama, dan `composer.json` tidak berubah. **Setelah pull `main`, jalankan `composer install`.**

## Bagian C. Code smell per pemilik

### Nug (modul 1 + file bersama)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Http/Controllers/Controller.php:5` | P3 Sedang | Shotgun surgery | dipakai 26 kelas lain | **Abaikan** | Kelas inti yang memang dipakai banyak kelas lain (model utama atau base controller). |
| 2 | `app/Models/Mitra.php:19` | P3 Sedang | Shotgun surgery | dipakai 21 kelas lain | **Abaikan** | Kelas inti yang memang dipakai banyak kelas lain (model utama atau base controller). |
| 3 | `app/Models/Pengguna.php:16` | P3 Sedang | Shotgun surgery | dipakai 29 kelas lain | **Abaikan** | Kelas inti yang memang dipakai banyak kelas lain (model utama atau base controller). |
| 4 | `app/Models/Mitra.php:19` | P4 Rendah | Keterikatan antarkelas | Mitra <-> Pengguna / Mitra <-> TitikPengambilan / Mitra <-> VerifikasiMitra | **Abaikan** | Relasi Eloquent dua arah (belongsTo/hasMany) yang memang diminta ERD. |
| 5 | `app/Http/Middleware/PastikanAkunAktif.php:14` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 16 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 6 | `app/Http/Middleware/PastikanMitraTerverifikasi.php:15` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 14 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 7 | `app/Http/Middleware/PastikanPeran.php:19` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 11 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 8 | `app/Providers/AppServiceProvider.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 10 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |

### Ica (modul 2)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Http/Requests/Listing/SimpanJadwalSurplusRequest.php:48-53, 56-61` (messages) | P3 Sedang | Kode duplikat | 11 dari 52 baris (21.2%) berupa salinan / sama 13 baris dengan SimpanListingRequest / sama 13 baris dengan SimpanLaporanMasalahRequest / baris 48-53 muncul di 3 tempat /  | **Opsional** | Pesan validasi ditulis ulang di tiap Request. Pindahkan ke `lang/id/<modul>.php` dan pakai `:attribute` (contoh di modul 1: `lang/id/akun_mitra.php`). |
| 2 | `app/Http/Requests/Listing/SimpanListingRequest.php:77-107, 110-117` (messages, attributes) | P3 Sedang | Kode duplikat | 30 dari 96 baris (31.2%) berupa salinan / sama 28 baris dengan SimpanPostinganRequest / sama 22 baris dengan KampanyeController / sama 17 baris dengan SimpanLaporanMasala | **Opsional** | Pesan validasi ditulis ulang di tiap Request. Pindahkan ke `lang/id/<modul>.php` dan pakai `:attribute` (contoh di modul 1: `lang/id/akun_mitra.php`). |
| 3 | `app/Models/Listing.php:9` | P3 Sedang | Shotgun surgery | dipakai 14 kelas lain | **Abaikan** | Kelas inti yang memang dipakai banyak kelas lain (model utama atau base controller). |
| 4 | `app/Http/Controllers/Listing/ListingController.php:24-76, 204-255, 119-156` (katalog, update, store) | P4 Rendah | Method terlalu panjang | katalog: 41 baris, kompleksitas 3, kedalaman 1 / update: 36 baris, kompleksitas 5, kedalaman 1 / store: 28 baris, kompleksitas 4, kedalaman 1 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 5 | `app/Http/Controllers/Listing/ListingController.php:204-255, 292-326` (update, destroy) | P4 Rendah | Feature envy | update: memakai 5 data milik 3 kelas lain / destroy: memakai 5 data milik 2 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 6 | `app/Http/Requests/Listing/SimpanListingRequest.php:16-75` (rules) | P4 Rendah | Method terlalu panjang | rules: 50 baris, kompleksitas 3, kedalaman 0 | **Abaikan** | Isinya hanya daftar aturan validasi; panjang karena banyak field. |
| 7 | `app/Console/Commands/PeriksaStatusListing.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 29 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 8 | `app/Http/Controllers/Listing/JadwalSurplusController.php:126-136` (mitra) | P5 Kecil | Kode duplikat | 7 dari 84 baris (8.3%) berupa salinan / sama 13 baris dengan ListingController / baris 126-136 muncul di 2 tempat | **Perbaiki** | Blok kode yang sama muncul lagi (baris 126-136 muncul di 2 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 9 | `app/Http/Controllers/Listing/JadwalSurplusController.php:128` (mitra) | P5 Kecil | Rantai pemanggilan | mitra baris 128: $request->user->mitra->first | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 10 | `app/Http/Controllers/Listing/ListingController.php:19` (store, update) | P5 Kecil | Primitive obsession | store: membaca 7 kunci array / update: membaca 6 kunci array | **Abaikan** | Membaca beberapa kunci dari `$request->validated()`; wajar untuk controller Laravel. |
| 11 | `app/Http/Controllers/Listing/ListingController.php:363` (mitra) | P5 Kecil | Rantai pemanggilan | mitra baris 363: $request->user->mitra->first | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 12 | `app/Http/Requests/Listing/SimpanJadwalSurplusRequest.php:15-43` (rules) | P5 Kecil | Method terlalu panjang | rules: 26 baris, kompleksitas 1, kedalaman 0 | **Abaikan** | Isinya hanya daftar aturan validasi; panjang karena banyak field. |
| 13 | `app/Models/JadwalSurplus.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 25 baris, dipakai 2 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |

### Nico (modul 3)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Http/Controllers/PencarianPermintaan/PermintaanMasukController.php:35-78` (setujui) | P3 Sedang | Feature envy | setujui: memakai 14 data milik 4 kelas lain | **Perbaiki** | Method lebih banyak mengubah data model lain daripada datanya sendiri. Pindahkan logikanya ke method di model itu (mis. `$klaim->setujui()`, `$jadwal->batalkan()`). |
| 2 | `app/Http/Controllers/PencarianPermintaan/PetaSebaranController.php:112-128, 38-109` (susunListing, data) | P3 Sedang | Feature envy | susunListing: memakai 16 data milik 1 kelas lain / data: memakai 10 data milik 3 kelas lain | **Perbaiki** | Method lebih banyak mengubah data model lain daripada datanya sendiri. Pindahkan logikanya ke method di model itu (mis. `$klaim->setujui()`, `$jadwal->batalkan()`). |
| 3 | `app/Models/Permintaan.php:16-31` | P3 Sedang | Kode duplikat | 14 dari 30 baris (46.7%) berupa salinan / sama 15 baris dengan Notifikasi / baris 16-31 muncul di 2 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 4 | `app/Http/Controllers/PencarianPermintaan/PermintaanController.php:50-92, 118-154` (store, dataHalaman) | P4 Rendah | Method terlalu panjang | store: 36 baris, kompleksitas 4, kedalaman 1 / dataHalaman: 31 baris, kompleksitas 1, kedalaman 2 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 5 | `app/Http/Controllers/PencarianPermintaan/PermintaanController.php:159-187` (alasanTidakBisaDiajukan) | P4 Rendah | Feature envy | alasanTidakBisaDiajukan: memakai 7 data milik 2 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 6 | `app/Http/Controllers/PencarianPermintaan/PermintaanMasukController.php:45-51, 92-98` | P4 Rendah | Kode duplikat | 10 dari 78 baris (12.8%) berupa salinan / sama 17 baris dengan PermintaanController / baris 45-51 muncul di 2 tempat / baris 92-98 muncul di 2 tempat | **Perbaiki** | Blok kode yang sama muncul lagi (baris 45-51 muncul di 2 tempat ; baris 92-98 muncul di 2 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 7 | `app/Http/Controllers/PencarianPermintaan/PermintaanMasukController.php:35-78` (setujui) | P4 Rendah | Method terlalu panjang | setujui: 34 baris, kompleksitas 8, kedalaman 2 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 8 | `app/Http/Controllers/PencarianPermintaan/PetaSebaranController.php:38-109` (data) | P4 Rendah | Method terlalu panjang | data: 59 baris, kompleksitas 4, kedalaman 2 | **Perbaiki** | Pecah jadi beberapa method kecil sesuai langkahnya (cek akses, validasi, ubah data, notifikasi), atau pindahkan logika perubahan status ke method model. |
| 9 | `app/Http/Controllers/PencarianPermintaan/PetaSebaranController.php:131` (jarakKm) | P4 Rendah | Parameter terlalu banyak | jarakKm(4 parameter) | **Abaikan** | Rumus jarak butuh 4 angka (lat1, lng1, lat2, lng2); wajar. |
| 10 | `app/Http/Controllers/PencarianPermintaan/PetaSebaranController.php:54, 74, 84` (data) | P4 Rendah | Rantai pemanggilan | data baris 54: TitikPengambilan::whereNotNull()->whereNotNull->whereBetween->whereBetween->get / data baris 74: Listing::with()->whereIn->where->where->where->whereHas /  | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 11 | `app/Http/Controllers/PencarianPermintaan/ProfilMitraController.php:22-49` (show) | P4 Rendah | Feature envy | show: memakai 5 data milik 1 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 12 | `app/Http/Controllers/PencarianPermintaan/PermintaanController.php:123` (dataHalaman) | P5 Kecil | Rantai pemanggilan | dataHalaman baris 123: Permintaan::with()->where->when->when->orderByDesc->paginate | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 13 | `app/Http/Controllers/PencarianPermintaan/PermintaanMasukController.php:25` (index) | P5 Kecil | Rantai pemanggilan | index baris 25: Permintaan::with()->whereHas->orderByRaw->orderByDesc->paginate | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 14 | `app/Http/Controllers/PencarianPermintaan/PetaSebaranController.php:19` | P5 Kecil | Nama kurang jelas | variabel: $km, $l, $lat1, $lat2, $lng1, $lng2, $m, $t, $w | **Opsional** | Ganti variabel satu huruf ($l, $m, $t, $w, $km) dengan nama yang menjelaskan isinya. |
| 15 | `app/View/Components/PencarianPermintaan/MitraDiikuti.php:14` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 15 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 16 | `app/View/Components/PencarianPermintaan/PermintaanTerbaru.php:15` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 18 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 17 | `app/View/Components/PencarianPermintaan/PermintaanTerbaru.php:26` (render) | P5 Kecil | Rantai pemanggilan | render baris 26: Permintaan::with()->whereHas->orderByDesc->limit->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |

### Bitha (modul 4)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Models/KonfirmasiSerahTerima.php:10-22` | P2 Tinggi | Kode duplikat | 9 dari 14 baris (64.3%) berupa salinan / sama 13 baris dengan TugasPengantaran / baris 10-22 muncul di 2 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 2 | `app/Models/TugasPengantaran.php:10-22` | P2 Tinggi | Kode duplikat | 9 dari 18 baris (50.0%) berupa salinan / sama 13 baris dengan KonfirmasiSerahTerima / baris 10-22 muncul di 2 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 3 | `app/Http/Controllers/Pickup/JadwalPickupController.php:130-176, 190-249, 87-128` (batalkan, storeKonfirmasi, setujui) | P3 Sedang | Feature envy | batalkan: memakai 16 data milik 1 kelas lain / storeKonfirmasi: memakai 14 data milik 2 kelas lain / setujui: memakai 7 data milik 1 kelas lain | **Perbaiki** | Method lebih banyak mengubah data model lain daripada datanya sendiri. Pindahkan logikanya ke method di model itu (mis. `$klaim->setujui()`, `$jadwal->batalkan()`). |
| 4 | `app/Http/Controllers/Pickup/JadwalPickupController.php:190-249, 40-85, 130-176` (storeKonfirmasi, store, batalkan) | P4 Rendah | Method terlalu panjang | storeKonfirmasi: 49 baris, kompleksitas 7, kedalaman 1 / store: 38 baris, kompleksitas 1, kedalaman 1 / batalkan: 36 baris, kompleksitas 13, kedalaman 2 / setujui: 35 bar | **Perbaiki** | Pecah jadi beberapa method kecil sesuai langkahnya (cek akses, validasi, ubah data, notifikasi), atau pindahkan logika perubahan status ke method model. |
| 5 | `app/Http/Controllers/Pickup/TugasPengantaranController.php:38-73, 75-100` (ambil, selesai) | P4 Rendah | Feature envy | ambil: memakai 7 data milik 1 kelas lain / selesai: memakai 6 data milik 1 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 6 | `app/Http/Controllers/Pickup/JadwalPickupController.php:182` (konfirmasi) | P5 Kecil | Rantai pemanggilan | konfirmasi baris 182: KonfirmasiSerahTerima::with()->whereHas->latest->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 7 | `app/Http/Controllers/Pickup/TugasPengantaranController.php:38-73` (ambil) | P5 Kecil | Method terlalu panjang | ambil: 29 baris, kompleksitas 6, kedalaman 2 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 8 | `app/Http/Controllers/Pickup/TugasPengantaranController.php:15` (index) | P5 Kecil | Rantai pemanggilan | index baris 15: TugasPengantaran::with()->where->whereNull->whereHas->latest->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 9 | `app/Models/JadwalPickup.php:9` | P5 Kecil | Keterikatan antarkelas | JadwalPickup <-> KonfirmasiSerahTerima / JadwalPickup <-> TugasPengantaran | **Abaikan** | Relasi Eloquent dua arah (belongsTo/hasMany) yang memang diminta ERD. |

### Intan (modul 5)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Models/PostinganSharing.php:18-37` | P2 Tinggi | Kode duplikat | 17 dari 60 baris (28.3%) berupa salinan / sama 19 baris dengan Artikel / sama 13 baris dengan Kampanye / baris 18-37 muncul di 3 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 2 | `app/Http/Controllers/ForumSharing/KlaimPorsiController.php:16-22, 128-153, 194-219` (setujui, tolak, store) | P3 Sedang | Kode duplikat | 46 dari 182 baris (25.3%) berupa salinan / sama 9 baris dengan KomentarController / baris 128-153 muncul di 2 tempat / baris 194-219 muncul di 2 tempat / baris 16-22 munc | **Perbaiki** | Blok kode yang sama muncul lagi (baris 128-153 muncul di 2 tempat ; baris 194-219 muncul di 2 tempat ; baris 16-22 muncul di 1 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 3 | `app/Http/Controllers/ForumSharing/KlaimPorsiController.php:127-188, 193-234, 16-65` (setujui, tolak, store) | P3 Sedang | Feature envy | setujui: memakai 12 data milik 2 kelas lain / tolak: memakai 7 data milik 2 kelas lain / store: memakai 5 data milik 1 kelas lain | **Perbaiki** | Method lebih banyak mengubah data model lain daripada datanya sendiri. Pindahkan logikanya ke method di model itu (mis. `$klaim->setujui()`, `$jadwal->batalkan()`). |
| 4 | `app/Http/Requests/ForumSharing/SimpanPostinganRequest.php:29-43` (messages) | P3 Sedang | Kode duplikat | 14 dari 36 baris (38.9%) berupa salinan / sama 19 baris dengan SimpanListingRequest / sama 13 baris dengan KampanyeController / baris 29-43 muncul di 4 tempat | **Opsional** | Pesan validasi ditulis ulang di tiap Request. Pindahkan ke `lang/id/<modul>.php` dan pakai `:attribute` (contoh di modul 1: `lang/id/akun_mitra.php`). |
| 5 | `app/Models/PostinganSharing.php:9` | P3 Sedang | Kelas mirip dengan antarmuka berbeda | mirip 19 baris dengan Artikel | **Abaikan** | Kemiripan muncul dari deklarasi standar ($table, $fillable, pesan validasi), bukan logika yang sama. |
| 6 | `app/Http/Controllers/ForumSharing/KlaimPorsiController.php:127-188, 16-65, 193-234` (setujui, store, tolak) | P4 Rendah | Method terlalu panjang | setujui: 51 baris, kompleksitas 6, kedalaman 2 / store: 41 baris, kompleksitas 6, kedalaman 2 / tolak: 35 baris, kompleksitas 3, kedalaman 2 / destroy: 27 baris, kompleks | **Perbaiki** | Pecah jadi beberapa method kecil sesuai langkahnya (cek akses, validasi, ubah data, notifikasi), atau pindahkan logika perubahan status ke method model. |
| 7 | `app/Http/Controllers/ForumSharing/KomentarController.php:13-22` (store) | P4 Rendah | Kode duplikat | 8 dari 43 baris (18.6%) berupa salinan / sama 9 baris dengan KlaimPorsiController / sama 9 baris dengan JadwalPickupController / baris 13-22 muncul di 2 tempat | **Perbaiki** | Blok kode yang sama muncul lagi (baris 13-22 muncul di 2 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 8 | `app/Http/Controllers/ForumSharing/PostinganSharingController.php:73-145, 190-222` (show, destroy) | P4 Rendah | Method terlalu panjang | show: 52 baris, kompleksitas 10, kedalaman 1 / destroy: 25 baris, kompleksitas 5, kedalaman 2 | **Perbaiki** | Pecah jadi beberapa method kecil sesuai langkahnya (cek akses, validasi, ubah data, notifikasi), atau pindahkan logika perubahan status ke method model. |
| 9 | `app/Http/Controllers/ForumSharing/PostinganSharingController.php:158-177, 73-145` (update, show) | P4 Rendah | Feature envy | update: memakai 7 data milik 2 kelas lain / show: memakai 5 data milik 2 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 10 | `app/Models/PostinganSharing.php:9` | P4 Rendah | Keterikatan antarkelas | PostinganSharing <-> KlaimPorsi / PostinganSharing <-> Komentar | **Abaikan** | Relasi Eloquent dua arah (belongsTo/hasMany) yang memang diminta ERD. |
| 11 | `app/Console/Commands/PeriksaStatusPostingan.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 18 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 12 | `app/Http/Controllers/ForumSharing/KlaimPorsiController.php:113` (klaimMasuk) | P5 Kecil | Rantai pemanggilan | klaimMasuk baris 113: $postingan->klaimPorsi->with->orderByDesc->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 13 | `app/Http/Controllers/ForumSharing/PostinganSharingController.php:91, 113` (show) | P5 Kecil | Rantai pemanggilan | show baris 91: $postingan->klaimPorsi->where->orderByDesc->get / show baris 113: $postingan->klaimPorsi->with->orderByDesc->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |

### Rhein (modul 6)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Models/Artikel.php:20-34` | P3 Sedang | Kode duplikat | 12 dari 58 baris (20.7%) berupa salinan / sama 14 baris dengan PostinganSharing / sama 8 baris dengan Kampanye / baris 20-34 muncul di 3 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 2 | `app/Models/Kampanye.php:19-34` | P3 Sedang | Kode duplikat | 13 dari 55 baris (23.6%) berupa salinan / sama 10 baris dengan LaporanMasalah / sama 8 baris dengan Artikel / sama 8 baris dengan PostinganSharing / baris 19-34 muncul di | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 3 | `app/Http/Controllers/EdukasiDampak/KampanyeController.php:97-107` (validasi) | P4 Rendah | Kode duplikat | 11 dari 80 baris (13.8%) berupa salinan / sama 21 baris dengan ArtikelController / sama 13 baris dengan SimpanPostinganRequest / sama 13 baris dengan SimpanListingRequest | **Perbaiki** | Blok kode yang sama muncul lagi (baris 97-107 muncul di 4 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 4 | `app/Models/LaporanDampak.php:24-63` (hitungDampak) | P4 Rendah | Method terlalu panjang | hitungDampak: 36 baris, kompleksitas 5, kedalaman 2 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 5 | `app/Models/LaporanDampak.php:16` (__construct) | P4 Rendah | Parameter terlalu banyak | __construct(4 parameter) | **Abaikan** | Konstruktor objek data (constructor property promotion); wajar. |
| 6 | `app/Models/LaporanDampak.php:24-63` (hitungDampak) | P4 Rendah | Feature envy | hitungDampak: memakai 5 data milik 1 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 7 | `app/Http/Controllers/EdukasiDampak/ArtikelController.php:22` (index) | P5 Kecil | Rantai pemanggilan | index baris 22: Artikel::with()->when->orderByDesc->get | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 8 | `app/Http/Controllers/EdukasiDampak/DaftarKampanyeController.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 9 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 9 | `app/Http/Controllers/EdukasiDampak/EdukasiController.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 14 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 10 | `app/Http/Controllers/EdukasiDampak/LaporanDampakController.php:9` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 2 method, 29 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 11 | `app/Models/LaporanDampak.php:11` | P5 Kecil | Speculative generality | 4 parameter dianggap tak terpakai / __construct($idPengguna, $totalPorsi, $estimasiBerat, $sumber) | **Abaikan** | False positive: parameter konstruktor dipakai lewat constructor property promotion (`public int $totalPorsi`). |

### Clara (modul 7)

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `app/Models/Notifikasi.php:9-26` | P2 Tinggi | Kode duplikat | 14 dari 25 baris (56.0%) berupa salinan / sama 15 baris dengan Permintaan / baris 9-26 muncul di 2 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 2 | `app/Http/Controllers/ModerasiKualitas/AdminLaporanMasalahController.php:58-160` (tindakLanjuti) | P3 Sedang | Method terlalu panjang | tindakLanjuti: 83 baris, kompleksitas 9, kedalaman 3 | **Perbaiki** | Pecah jadi beberapa method kecil sesuai langkahnya (cek akses, validasi, ubah data, notifikasi), atau pindahkan logika perubahan status ke method model. |
| 3 | `app/Http/Controllers/ModerasiKualitas/UlasanController.php:53-67, 78-92` (create, store) | P3 Sedang | Kode duplikat | 26 dari 77 baris (33.8%) berupa salinan / baris 53-67 muncul di 2 tempat / baris 78-92 muncul di 2 tempat | **Perbaiki** | Blok kode yang sama muncul lagi (baris 53-67 muncul di 2 tempat ; baris 78-92 muncul di 2 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 4 | `app/Services/NotifikasiService.php:28-37, 43-53` (statusPickupBerubah, statusPermintaanBerubah) | P3 Sedang | Kode duplikat | 21 dari 49 baris (42.9%) berupa salinan / baris 43-53 muncul di 2 tempat / baris 28-37 muncul di 2 tempat | **Perbaiki** | Blok kode yang sama muncul lagi (baris 43-53 muncul di 2 tempat ; baris 28-37 muncul di 2 tempat). Ekstrak ke satu method privat atau method model, lalu panggil dari keduanya. |
| 5 | `app/Http/Controllers/ModerasiKualitas/AdminLaporanMasalahController.php:58-160` (tindakLanjuti) | P4 Rendah | Feature envy | tindakLanjuti: memakai 5 data milik 3 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 6 | `app/Http/Controllers/ModerasiKualitas/UlasanController.php:76-112` (store) | P4 Rendah | Method terlalu panjang | store: 30 baris, kompleksitas 3, kedalaman 1 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 7 | `app/Http/Controllers/ModerasiKualitas/UlasanController.php:76-112` (store) | P4 Rendah | Feature envy | store: memakai 5 data milik 1 kelas lain | **Opsional** | Sedikit terlalu banyak mengakses model lain. Pindahkan ke model kalau sempat. |
| 8 | `app/Http/Requests/ModerasiKualitas/SimpanLaporanMasalahRequest.php:82-88, 91-98` (messages, attributes) | P4 Rendah | Kode duplikat | 14 dari 82 baris (17.1%) berupa salinan / sama 17 baris dengan SimpanListingRequest / sama 13 baris dengan SimpanJadwalSurplusRequest / baris 91-98 muncul di 1 tempat / b | **Opsional** | Pesan validasi ditulis ulang di tiap Request. Pindahkan ke `lang/id/<modul>.php` dan pakai `:attribute` (contoh di modul 1: `lang/id/akun_mitra.php`). |
| 9 | `app/Http/Requests/ModerasiKualitas/SimpanLaporanMasalahRequest.php:16-72` (rules) | P4 Rendah | Method terlalu panjang | rules: 48 baris, kompleksitas 3, kedalaman 1 | **Abaikan** | Isinya hanya daftar aturan validasi; panjang karena banyak field. |
| 10 | `app/Models/LaporanMasalah.php:40-55` | P4 Rendah | Kode duplikat | 15 dari 114 baris (13.2%) berupa salinan / sama 16 baris dengan Kampanye / baris 40-55 muncul di 2 tempat | **Abaikan** | Deklarasi standar Eloquent ($table, $primaryKey, $fillable, casts) yang mirip antar model. Bukan logika ganda. |
| 11 | `app/Http/Controllers/ModerasiKualitas/AdminLaporanMasalahController.php:22` (index) | P5 Kecil | Rantai pemanggilan | index baris 22: LaporanMasalah::with()->orderByDesc->orderByDesc->paginate | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |
| 12 | `app/Http/Controllers/ModerasiKualitas/LaporanMasalahController.php:15-45` (store) | P5 Kecil | Method terlalu panjang | store: 25 baris, kompleksitas 5, kedalaman 2 | **Opsional** | Masih wajar (di bawah 45 baris). Rapikan kalau sempat. |
| 13 | `app/Http/Controllers/ModerasiKualitas/NotifikasiController.php:8` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 3 method, 26 baris, dipakai 0 kelas | **Abaikan** | Kelas kecil karena memang konvensi Laravel (middleware, command, provider, controller tipis). Tidak perlu diubah. |
| 14 | `app/Http/Controllers/ModerasiKualitas/UlasanController.php:31, 100` (index, store) | P5 Kecil | Rantai pemanggilan | index baris 31: JadwalPickup::with()->where->whereHas->whereNotIn->orderByDesc->get / store baris 100: $pickup->permintaan->listing->mitra->id_pengguna | **Abaikan** | Rantai fluent bawaan Eloquent/Carbon (mis. `$request->user()->mitra()->first()`). Ini gaya standar Laravel. |

## Bagian D. Code smell di data seeder lokal (dipisah)

Seeder hanya mengisi data contoh untuk pengembangan lokal. Temuannya tidak memengaruhi aplikasi, jadi dilabeli Abaikan kecuali ada logika yang benar-benar perlu dirapikan.

| # | File:baris | Keparahan | Smell | Penyebab singkat | Label | Saran |
|---|---|---|---|---|---|---|
| 1 | `database/seeders/EdukasiDampakSeeder.php:33-40, 47-54, 87-94` (artikel, kampanye) | P3 Sedang | Kode duplikat | 28 dari 101 baris (27.7%) berupa salinan / baris 33-40 muncul di 2 tempat / baris 47-54 muncul di 2 tempat / baris 87-94 muncul di 2 tempat / baris 103-110 muncul di 2 te | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 2 | `database/seeders/ListingDonasiSeeder.php:14-115` (run) | P3 Sedang | Method terlalu panjang | run: 85 baris, kompleksitas 7, kedalaman 2 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 3 | `database/seeders/ModerasiKualitasSeeder.php:52-123, 15-46` (buatLaporanContoh, run) | P3 Sedang | Method terlalu panjang | buatLaporanContoh: 65 baris, kompleksitas 6, kedalaman 1 / run: 25 baris, kompleksitas 2, kedalaman 1 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 4 | `database/seeders/ModerasiKualitasSeeder.php:52-123` (buatLaporanContoh) | P3 Sedang | Feature envy | buatLaporanContoh: memakai 8 data milik 6 kelas lain | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 5 | `database/seeders/PencarianPermintaanSeeder.php:22-85` (run) | P3 Sedang | Feature envy | run: memakai 10 data milik 5 kelas lain | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 6 | `database/seeders/PickupLogistikSeeder.php:25-33, 54-62` (run) | P3 Sedang | Kode duplikat | 14 dari 58 baris (24.1%) berupa salinan / baris 25-33 muncul di 2 tempat / baris 54-62 muncul di 2 tempat | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 7 | `database/seeders/PickupLogistikSeeder.php:14-74` (run) | P3 Sedang | Feature envy | run: memakai 10 data milik 5 kelas lain | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 8 | `database/seeders/AkunMitraSeeder.php:44-100` (run) | P4 Rendah | Method terlalu panjang | run: 46 baris, kompleksitas 10, kedalaman 3 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 9 | `database/seeders/AkunMitraSeeder.php:44-100` (run) | P4 Rendah | Feature envy | run: memakai 5 data milik 3 kelas lain | **Abaikan** | Data contoh lokal; boleh dibiarkan. |
| 10 | `database/seeders/EdukasiDampakSeeder.php:29-75, 77-120` (artikel, kampanye) | P4 Rendah | Method terlalu panjang | artikel: 45 baris, kompleksitas 2, kedalaman 1 / kampanye: 42 baris, kompleksitas 2, kedalaman 1 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 11 | `database/seeders/PencarianPermintaanSeeder.php:22-85` (run) | P4 Rendah | Method terlalu panjang | run: 50 baris, kompleksitas 11, kedalaman 3 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 12 | `database/seeders/PickupLogistikSeeder.php:14-74` (run) | P4 Rendah | Method terlalu panjang | run: 54 baris, kompleksitas 5, kedalaman 1 | **Opsional** | Opsional: pecah jadi beberapa method kecil supaya mudah dibaca. Bukan syarat lolos. |
| 13 | `database/seeders/AkunContohSeeder.php:13` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 27 baris, dipakai 2 kelas | **Abaikan** | Data contoh lokal; boleh dibiarkan. |
| 14 | `database/seeders/DatabaseSeeder.php:12` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 26 baris, dipakai 0 kelas | **Abaikan** | Data contoh lokal; boleh dibiarkan. |
| 15 | `database/seeders/ForumSharingSeeder.php:9` | P5 Kecil | Kelas terlalu kecil | kelas kecil: 1 method, 27 baris, dipakai 0 kelas | **Abaikan** | Data contoh lokal; boleh dibiarkan. |
| 16 | `database/seeders/PeranSeeder.php:13-43` (run) | P5 Kecil | Method terlalu panjang | run: 29 baris, kompleksitas 1, kedalaman 0 | **Abaikan** | Data contoh lokal; boleh dibiarkan. |

## Bagian E. Ringkasan tugas per anggota (label Perbaiki)

Detail file, baris, dan penyebabnya ada di tabel Bagian C.

- **Nug (modul 1 + file bersama):** tidak ada. Sisa 8 temuan berlabel Abaikan: middleware dan provider yang kecil karena konvensi Laravel, model inti yang dipakai banyak kelas, dan relasi Eloquent.
- **Ica (modul 2):** `JadwalSurplusController::mitra()` (baris 126–136) menyalin kode pengambil data mitra. Hapus method itu dan pakai `$request->user()->wajibMitra()`.
- **Nico (modul 3):**
  - `PermintaanMasukController::setujui` terlalu banyak mengubah data `Listing`. Pindahkan pengurangan stok dan perubahan status ke method model.
  - Blok cek status di `setujui` dan `tolak` (baris 45–51 dan 92–98) disalin; ekstrak ke satu method.
  - `PetaSebaranController::data` (59 baris) dan `susunListing` perlu dipecah. Pindahkan penyusunan data listing ke model atau method kecil.
- **Bitha (modul 4):** `JadwalPickupController::batalkan`, `storeKonfirmasi`, dan `setujui` panjang dan banyak mengubah model lain. Buat method di model, misalnya `$jadwal->batalkan()` dan `$jadwal->konfirmasiSerahTerima()`.
- **Intan (modul 5):**
  - `KlaimPorsiController` (`setujui`, `tolak`, `store`) punya blok cek akses yang disalin; ekstrak ke satu method privat.
  - Pindahkan perubahan status klaim ke model `KlaimPorsi`.
  - Blok di `KomentarController::store` juga sama dengan blok tadi.
  - `PostinganSharingController::show` (52 baris) perlu dipecah.
- **Rhein (modul 6):** aturan dan pesan validasi di `KampanyeController::validasi` sama dengan `ArtikelController`. Pindahkan ke Form Request, dan pesannya ke `lang/id`.
- **Clara (modul 7):**
  - `AdminLaporanMasalahController::tindakLanjuti` (83 baris) perlu dipecah.
  - `UlasanController::create` dan `store` punya blok yang sama (baris 53–67 dan 78–92).
  - `NotifikasiService::statusPickupBerubah` dan `statusPermintaanBerubah` hampir sama; satukan jadi satu method umum.
  - Perbaiki juga 4 `UlasanTest` yang gagal.

## Cara menjalankan ulang pengecekan

- **Trivy:** pasang dengan `winget install AquaSecurity.Trivy`, lalu dari folder proyek jalankan:
  ```
  trivy fs --scanners vuln,secret,misconfig .
  ```
- **Code smell:** pakai zip Code Smell Explorer dari asprak. Ganti daftar file di `analyzer/corpus.py` dengan file `.php` di `app/` dan `database/seeders/` FoodLoop, jalankan `python analyzer/build.py <folder-hasil>`, lalu buka `index.html`.
