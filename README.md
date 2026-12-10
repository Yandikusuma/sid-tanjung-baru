# Sistem Informasi Desa Terintegrasi — Desa Tanjung Baru (`SID Tanjung Baru`)

Repositori resmi pengembangan **Sistem Informasi Desa Terintegrasi (SID Tanjung Baru)** untuk **Desa Tanjung Baru, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi**, disusun dalam rangka Tugas Akhir / Skripsi S1 Teknik Informatika — **Universitas Dinamika Bangsa (UNAMA) Jambi**.

---

## Ringkasan Sistem

SID Tanjung Baru menyatukan layanan administrasi persuratan, pengaduan masyarakat & disposisi lapangan RT/Kepala Dusun, informasi publik, serta transparansi APBDes dalam **satu backend terpusat (Laravel + MySQL 14 tabel)** dengan dua antarmuka utama:

1. **Web Portal Admin (Laravel Blade + Tailwind CSS + Vite — Lokal 100% Offline)**
   - **Staf Desa (`staf_desa`)**: Dashboard operasional, CRUD data penduduk & verifikasi akun warga, master 7 jenis surat dinamis, verifikasi & permintaan perbaikan surat, **Loket Cetak Cepat QR** (`SIDTB:{qr_token}` / kode 6 karakter `TB-XXXXXX`), pengelolaan & disposisi pengaduan ke RT/Kepala Dusun, profil desa, informasi publik, transparansi APBDes, dan ekspor laporan PDF.
   - **Kepala Desa (`kepala_desa`)**: Dashboard eksekutif real-time, pratinjau draf PDF & persetujuan/penolakan akhir surat (otomatis menerbitkan nomor surat, QR portabel, kode cetak, dan berkas PDF privat), pemantauan pengaduan/penduduk/APBDes, manajemen akun petugas (`staf_desa` & `rt_kadus`), ekspor laporan PDF, serta audit trail (`log_aktivitas`).
2. **Aplikasi Mobile Android (Flutter — 1 APK Tunggal, 2 Adaptive Shells)**
   - **Shell Masyarakat (`masyarakat`)**: Beranda, Profil Desa & Informasi Publik, Transparansi APBDes, pengajuan 7 jenis surat + unggah syarat (Kamera/Galeri/PDF maks. 5 MB), perbaikan berkas, unduh PDF resmi, tampilan **Kartu QR Cetak Cepat Kantor Desa**, pengaduan masyarakat + bukti foto, verifikasi QR dokumen publik, serta notifikasi heads-up lokal (polling tanpa Firebase).
   - **Shell RT / Kepala Dusun (`rt_kadus`)**: Daftar disposisi tugas lapangan khusus wilayahnya, riwayat tugas selesai, pembaruan status (`Sedang Diproses` / `Selesai` wajib foto bukti lapangan), pusat notifikasi disposisi, serta verifikasi QR dokumen di lapangan.

---

## Stack Teknologi Terverifikasi

| Komponen | Versi Terverifikasi | Catatan |
|---|---|---|
| Local Stack | Laragon (Windows) | Web server, MySQL, phpMyAdmin |
| PHP | **8.3.37** | Ekstensi aktif: `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (**tanpa `imagick`**) |
| Backend Framework | **Laravel 13.46.0** | Web Session + CSRF & REST API `/api/v1/*` (**Sanctum v4.5.0**) |
| PDF & QR Code | **DomPDF v3.1.2** + **`chillerlan/php-qrcode 6.0.1`** | SVG QR portabel `SIDTB:{qr_token}` + `TB-XXXXXX` tanpa IP lokal & tanpa `imagick` |
| Database | **MySQL 8.4.3** | Terkunci tepat **14 tabel** (`docs/DATABASE.md`), tanpa tabel ringkasan redundan |
| Frontend Build | **Node.js v22.18.0** + **Vite v8.4.2** + Tailwind CSS | Font `Plus Jakarta Sans` & `Lucide Icons` dibundel lokal |
| Composer | **2.7.7** | Manajemen paket backend |
| Mobile Framework | **Flutter 3.50.2** / **Dart 3.14.2** | `package:material_ui/material_ui.dart`, 1 APK 2 adaptive shells |
| Android Toolchain | **compileSdk 37** / **targetSdk 36** / **minSdk 24** | NDK `28.2.13676358`, emulator terverifikasi `Medium_Phone_API_37.0` |

---

## Struktur Repositori

```text
sid-tanjung-baru/
├── AGENTS.md                 # Aturan permanen arsitektur, desain, keamanan & alur kerja
├── README.md                 # Panduan proyek & Portable Local Setup
├── .gitignore                # Pengecualian .env, vendor, build, dist/, backups/, *.apk, *.sql
├── backend/                  # Proyek Laravel 13 (Web Portal Admin + REST API /api/v1/*)
├── mobile/                   # Proyek Flutter Android (Shell Masyarakat & RT/Kadus)
├── scripts/                  # Skrip Windows portabel untuk instalasi, demo & pemeliharaan
│   ├── _detect-env.bat       # Helper auto-deteksi PHP 8.3 Laragon, MySQL, ADB & Flutter
│   ├── setup.bat             # Instalasi awal 1-klik di laptop baru (tanpa butuh Flutter SDK)
│   ├── start.bat             # Menjalankan server lokal (0.0.0.0:8000) & menampilkan IP LAN
│   ├── stop.bat              # Menghentikan server lokal port 8000 secara aman
│   ├── update.bat            # Pull Git, composer/vite build & migrasi non-destruktif
│   ├── backup.bat            # Ekspor cadangan SQL ke backups\ (otomatis diabaikan Git)
│   ├── connect-usb.bat       # Penerusan port USB adb reverse tcp:8000 untuk HP fisik
│   └── build-apk.bat         # Build APK rilis/demo ke dist\SID-Tanjung-Baru-demo.apk
└── docs/                     # Dokumentasi spesifikasi permanen (Single Source of Truth)
    ├── BLUEPRINT.md          # Arsitektur terpusat & stack teknologi
    ├── REQUIREMENTS.md       # 20 Use Cases (UC-01..UC-20), 7 jenis surat & state machine
    ├── DESIGN_SYSTEM.md      # Sistem desain "Premium Natural x Modern Fresh"
    ├── DATABASE.md           # Spesifikasi lengkap 14 tabel MySQL & relasi FK
    ├── API_CONTRACT.md       # Kontrak REST API /api/v1/* & envelope JSON
    ├── USER_FLOW.md          # Alur end-to-end persuratan, pengaduan & konektivitas lokal
    ├── SECURITY.md           # Standar autentikasi, RBAC, private storage & masking NIK
    ├── TESTING.md            # Hasil pengujian otomatis, matriks BB-01..BB-10 & audit keamanan
    ├── PANDUAN_SIDANG.md     # Skenario demo sidang 8–10 menit, kontingensi jaringan & sinkronisasi naskah
    ├── DECISIONS.md          # Catatan keputusan arsitektur & akademik
    └── PROGRESS.md           # Pelacakan pencapaian Wave 0 s.d. Wave 8
```

---

## Panduan Cepat Menjalankan Secara Lokal (Quick-Start)

### 1. Instalasi Pertama Kali
1. Pastikan **Laragon** sudah berjalan (klik **Start All** agar MySQL aktif di port `3306`).
2. Jalankan **`scripts\setup.bat`** (klik ganda atau lewat Command Prompt/PowerShell):
   - Memeriksa PHP 8.3+, Composer, Node.js, dan koneksi MySQL.
   - Menyalin `backend\.env.example` menjadi `backend\.env` (bila belum ada).
   - Memasang dependensi `composer install`, membuat `APP_KEY` (bila kosong), dan membangun aset lokal `npm install && npm run build`.
   - Membuat basis data `sid_tanjung_baru` secara otomatis (non-destruktif), lalu menjalankan `php artisan migrate --force` dan `php artisan db:seed --force` (idempoten).

### 2. Menjalankan Server Harian / Demo
Jalankan **`scripts\start.bat`**:
- Memverifikasi MySQL aktif dan otomatis mencetak seluruh alamat akses siap pakai (termasuk IP LAN aktif laptop):
  - **Web Portal Admin**: `http://127.0.0.1:8000`
  - **Verifikasi QR Publik (Web)**: `http://127.0.0.1:8000/verifikasi`
  - **Mobile Android Emulator**: `http://10.0.2.2:8000`
  - **Mobile HP Fisik via USB (`adb reverse`)**: `http://127.0.0.1:8000`
  - **Mobile HP Fisik via Wi-Fi / Hotspot**: `http://<IP-LAN-LAPTOP>:8000`
- Untuk menghentikan server dengan aman tanpa mematikan Laragon, tekan `Ctrl+C` atau jalankan **`scripts\stop.bat`**.

---

## Panduan Portable Setup di Laptop Kedua (Mis. Laptop Sidang)

> **Catatan Penting**: Laptop demo/sidang **TIDAK memerlukan Flutter SDK maupun Android Studio** selama berkas APK hasil build (`dist\SID-Tanjung-Baru-demo.apk`) sudah dipasang di ponsel Android.

Kebutuhan minimal di laptop kedua:
- **Laragon** (dengan PHP 8.3+ dan MySQL)
- **Composer**, **Node.js (v20/v22 LTS)**, dan **Git**

Langkah cepat:
1. Clone repositori ke `C:\laragon\www\sid-tanjung-baru` (atau folder mana saja).
2. Buka Laragon -> klik **Start All**.
3. Jalankan **`scripts\setup.bat`** (cukup sekali saat pertama kali).
4. Jalankan **`scripts\start.bat`**.
5. Pasang **`dist\SID-Tanjung-Baru-demo.apk`** (dibangun dari laptop pengembang via `scripts\build-apk.bat`) di HP Android.
6. Hubungkan HP ke jaringan yang sama dengan laptop (atau lewat kabel USB menggunakan **`scripts\connect-usb.bat`**), buka aplikasi mobile -> ketuk ikon **Server** di pojok kanan atas halaman Masuk -> pilih preset atau masukkan `http://<IP-LAN>:8000` -> ketuk **Tes Koneksi Server** -> **Simpan Alamat Server**.

---

## Ringkasan Skrip Utilitas (`scripts/`)

| Skrip | Fungsi |
|---|---|
| `scripts\setup.bat` | Instalasi awal satu kali: `.env`, database `sid_tanjung_baru`, `composer`, `npm build`, migrasi & seeder `[DATA SIMULASI]`. |
| `scripts\start.bat` | Cek MySQL, tampilkan IP LAN + seluruh URL akses, dan jalankan `php artisan serve --host=0.0.0.0 --port=8000`. |
| `scripts\stop.bat` | Hentikan proses Laravel yang berjalan di port `8000` secara aman tanpa mengganggu layanan Laragon lainnya. |
| `scripts\update.bat` | Ambil pembaruan Git (`git pull`), perbarui dependensi, build aset Vite, migrasi non-destruktif, dan bersihkan cache. |
| `scripts\backup.bat` | Ekspor cadangan SQL bertanggal ke `backups\sid_tanjung_baru_YYYYMMDD_HHMMSS.sql` (diabaikan Git). |
| `scripts\connect-usb.bat` | Cek perangkat USB ADB dan jalankan `adb reverse tcp:8000 tcp:8000` untuk mode demo kabel USB / `scrcpy`. |
| `scripts\build-apk.bat` | Jalankan `flutter pub get`, `analyze`, `test`, build APK release, dan salin ke `dist\SID-Tanjung-Baru-demo.apk` (diabaikan Git). |

---

## Akun Demo Lokal (`[DATA SIMULASI]`)

Seluruh data seeder bersifat sintetis untuk pengujian & demo sidang (bukan data kependudukan asli). Kata sandi seluruh akun simulasi: **`Simulasi123!`**

| Role | Email Login | NIK Sintetis | Platform & Catatan | Status |
|---|---|---|---|---|
| `kepala_desa` | `kades@tanjungbaru.test` | — | Web Portal Admin (Persetujuan Surat, Petugas, Audit Log) | `aktif` |
| `staf_desa` | `staf@tanjungbaru.test` | — | Web Portal Admin (Operasional, Cetak Cepat QR, Disposisi) | `aktif` |
| `rt_kadus` | `kadus1@tanjungbaru.test` | `1505000000000001` | Mobile Shell RT/Kadus (Dusun I / RT 001) | `aktif` |
| `rt_kadus` | `kadus2@tanjungbaru.test` | `1505000000000002` | Mobile Shell RT/Kadus (Dusun II / RT 003) | `aktif` |
| `masyarakat` | `warga1@tanjungbaru.test` | `1505000000000003` | Mobile Shell Masyarakat (Dusun I / RT 001) | `aktif` |
| `masyarakat` | `warga2@tanjungbaru.test` | `1505000000000004` | Mobile Shell Masyarakat (Dusun II / RT 003) | `aktif` |
| `masyarakat` | `wargabaru@tanjungbaru.test` | `1505000000000005` | Uji aktivasi akun `menunggu` oleh Staf Desa | `menunggu` |

*NIK sintetis tambahan pada tabel `penduduk` yang belum memiliki akun (khusus uji registrasi baru): `1505000000000006` (`Dewi Lestari [DATA SIMULASI]`).*

---

## Verifikasi Kualitas & Panduan Sidang

- **Backend PHPUnit (Wave 1–7)**: **42/42 tests PASS (891 assertions)**, termasuk integrasi penuh **`BB-01`–`BB-10`** dan audit keamanan upload/IDOR/masking NIK.
- **Mobile Flutter**: `flutter analyze` (**No issues found!**), `flutter test` (**19/19 tests PASS**), dan build APK release terverifikasi.
- Lihat **[docs/TESTING.md](docs/TESTING.md)** untuk detail matriks pengujian Black Box dan audit keamanan.
- Lihat **[docs/PANDUAN_SIDANG.md](docs/PANDUAN_SIDANG.md)** untuk skrip demo sidang 8–10 menit, rencana kontingensi jaringan (Plan A/B/C), serta catatan sinkronisasi BAB IV & BAB V skripsi.
