# CLAUDE.md — FoodLoop

File ini dibaca otomatis oleh Claude Code. Kalau kamu Claude biasa (chat) dan file ini di-upload pengguna, anggap ini aturan proyek yang wajib diikuti. Baca sampai habis sebelum nulis kode.

## Proyek
FoodLoop = web redistribusi surplus makanan (Tubes PPL, Telkom University, kelompok A-A, SI4808).
Baca dulu, urut: `docs/KONTEKS_PROYEK.md` (tim, 21 PBI, tabel, istilah dan status baku) lalu `PANDUAN_TIM.md` (aturan Git).
Sumber kebenaran: **proposal** (`docs/Proposal PPL_V01_Kelompok A-A Baru.pdf`, ERD kolom + tipe data di Bab 4.3) dan **mockup Figma** (`docs/mockup/mockup_README.md`).
Kalau ragu, ikuti proposal. Jangan mengarang fitur, tabel, atau kolom di luar proposal. Kriteria selesai tiap PBI ada di kartu Jira (FOOD-xx).

## Stack (jangan diganti)
- Laravel (PHP) + MySQL, arsitektur MVC monolith
- Tampilan: **Blade + Bootstrap 5 via CDN**. Tidak pakai Tailwind, tidak pakai React/Vue.
- JavaScript seperlunya (vanilla). Jangan tambah package Composer/NPM tanpa tanya dulu ke Nug.
- Package yang sudah disetujui kalau dibutuhkan: Leaflet + OpenStreetMap (peta, PBI-09), barryvdh/laravel-dompdf (PDF, PBI-18).
- Foto/berkas: storage lokal Laravel (`php artisan storage:link`).

## Penamaan (ikut ERD proposal Bab 4.3)
- Tabel dan kolom: bahasa Indonesia, snake_case, persis seperti ERD. Contoh: `pengguna`, `id_pengguna`, `kata_sandi`, `status_akun`.
- Tabel `pengguna` (bukan `users`). Primary key `id_pengguna`. Kolom password = `kata_sandi`.
- Teks di layar: bahasa Indonesia.

## Struktur modul (SATU anggota = SATU modul)
| Modul | Pemilik | PBI |
|---|---|---|
| 1 Akun & Mitra | Nug | 01, 02, 03 |
| 2 Listing Donasi | Ica | 04, 05, 06 |
| 3 Pencarian & Permintaan | Nico | 07, 08, 09 |
| 4 Pickup & Logistik | Bitha | 10, 11, 12 |
| 5 Forum Sharing | Intan | 13, 14, 15 |
| 6 Edukasi & Dampak | Rhein | 16, 17, 18 |
| 7 Moderasi & Kualitas | Clara | 19, 20, 21 |

Tiap modul punya file sendiri, jadi tidak tabrakan:
- Route: `routes/modul/<nama_modul>.php`
- Controller: `app/Http/Controllers/<Modul>/...`
- View: `resources/views/<modul>/...`
- Seeder: `database/seeders/<Modul>Seeder.php`

Nama file route dan seeder tiap modul (sudah disiapkan, tinggal diisi; jangan bikin nama lain):
| Modul | Route | Seeder |
|---|---|---|
| 1 | `routes/modul/akun_mitra.php` | `AkunMitraSeeder` |
| 2 | `routes/modul/listing_donasi.php` | `ListingDonasiSeeder` |
| 3 | `routes/modul/pencarian_permintaan.php` | `PencarianPermintaanSeeder` |
| 4 | `routes/modul/pickup_logistik.php` | `PickupLogistikSeeder` |
| 5 | `routes/modul/forum_sharing.php` | `ForumSharingSeeder` |
| 6 | `routes/modul/edukasi_dampak.php` | `EdukasiDampakSeeder` |
| 7 | `routes/modul/moderasi_kualitas.php` | `ModerasiKualitasSeeder` |

Semua file di `routes/modul/` dimuat otomatis oleh `routes/web.php`, dan semua seeder di atas dipanggil otomatis oleh `DatabaseSeeder`. Jadi tidak perlu mengedit `routes/web.php` atau `DatabaseSeeder`. (File modul 5 datang dari branch Intan.)

- Migration: awalan tanggal per modul, modul 1 = `2026_11_01_*`, modul 2 = `2026_11_02_*`, dst. (supaya urutan FK aman). `peran` dan `pengguna` = `2026_10_30_*`.

## Aturan keras
1. Hanya sentuh file modul milik pengguna Claude Code ini. File bersama (layout, `routes/web.php`, `DatabaseSeeder`, model `Pengguna`, middleware) milik Nug. Butuh perubahan di situ → bilang ke manusia, jangan edit sendiri.
2. Migration yang sudah di-merge ke `main` JANGAN diedit. Mau ubah tabel → bikin migration baru.
3. Jangan commit `.env`, `vendor/`, `node_modules/`.
4. Jangan push ke `main`, jangan force push.
5. Jangan hapus atau ubah data seeder modul lain.

## Tampilan (ikuti Figma)
Mockup berupa wireframe abu-abu (belum ada warna brand). Tiru **struktur dan isi**-nya, bukan menambah dekorasi.
- Layout dashboard: sidebar kiri 240px (logo + menu sesuai peran), topbar (kolom pencarian, tombol Notif, avatar + dropdown Profil saya / Keluar), konten di kanan dengan latar abu muda.
- Halaman login: dua kolom, kiri slogan, kanan kartu form. Halaman daftar: satu kartu form di tengah.
- Komponen: kartu statistik, panel putih dengan border tipis, tabel/daftar dengan tombol aksi kecil, form label di atas input.
- Warna: netral abu + putih dulu. Warna aksen dipasang nanti lewat satu file CSS (`public/css/foodloop.css`), jangan hardcode warna di tiap view.
- Pakai komponen Bootstrap 5 standar (card, table, form-control, btn). Pakai layout bersama `layouts/app.blade.php` (dibuat Nug), jangan bikin layout sendiri.
- Teks dan isi contoh di Figma (mis. "Warung Bu Sari") hanya contoh, data asli dari database.

## Cara kerja yang diminta
- Mulai dengan **rencana singkat** (file apa yang dibuat/diubah), tunggu manusia setuju, baru nulis kode.
- Kerjakan satu PBI sekali jalan. Kriteria selesai ada di kartu Jira (FOOD-xx) dan DoD proposal 5.5.
- Setelah selesai: jalankan `php artisan migrate:fresh --seed` dan cek halaman di browser, lalu ringkas apa yang dibuat.
- Commit kecil dengan pesan jelas, contoh: `PBI-04: form buat listing donasi`.

## Menjalankan proyek
```
composer install
cp .env.example .env        # lalu isi DB_DATABASE, DB_USERNAME, DB_PASSWORD (MySQL XAMPP)
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

### Akun contoh (khusus pengembangan lokal)
Dibuat oleh `AkunContohSeeder` saat `php artisan migrate:fresh --seed`, hanya jika `APP_ENV=local`. Jangan dipakai di server.

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@foodloop.test` | `password` |
| Mitra/Donatur | `mitra@foodloop.test` | `password` |
| Penerima | `penerima@foodloop.test` | `password` |
| Relawan | `relawan@foodloop.test` | `password` |

### Catatan auth
- Model login = `App\Models\Pengguna` (tabel `pengguna`, PK `id_pengguna`, sandi di kolom `kata_sandi` dan di-hash otomatis). Peran = `App\Models\Peran`.
- `auth()->id()` mengembalikan `id_pengguna`. Cek peran: `auth()->user()->punyaPeran(Peran::ADMIN)`.
- Akun berstatus Ditangguhkan otomatis dikeluarkan (middleware `PastikanAkunAktif`).
- Timezone aplikasi dan koneksi MySQL = `Asia/Jakarta` (WIB).
- Halaman masuk: `/masuk` (route `login`), keluar: `POST /keluar` (route `logout`), dashboard: `/dashboard` (route `dashboard`).
- Halaman wajib login: `->middleware('auth')`. Batasi peran: `->middleware(['auth', 'peran:Admin'])`, `'peran:Mitra/Donatur'`, atau beberapa sekaligus `'peran:Penerima,Relawan'`.

### Catatan layout
- View modul: `@extends('layouts.app')` lalu `@section('content')`. Opsional: `@section('title', '...')`, `@push('scripts')`.
- Pesan sukses/gagal: taruh `@include('partials.pesan')` di view, lalu dari controller `->with('sukses', '...')` atau `->with('galat', '...')`.
- Kelas CSS siap pakai di `public/css/foodloop.css`: `fl-panel` (kotak putih), `fl-statistik`, `fl-kosong`, `btn-utama` (tombol utama).
- Menu sidebar diatur di `app/Support/MenuSidebar.php` (milik Nug). Menu otomatis aktif begitu route dengan nama yang tercantum di sana terdaftar. Pakai nama route itu, atau kabari Nug kalau mau nama lain.
