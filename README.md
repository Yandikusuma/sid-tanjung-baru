# Sistem Informasi Desa Terintegrasi — Desa Tanjung Baru

Repositori pengembangan **Sistem Informasi Desa Terintegrasi (SID Tanjung Baru)** untuk **Desa Tanjung Baru, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi**, disusun dalam rangka Tugas Akhir / Skripsi S1 Teknik Informatika — **Universitas Dinamika Bangsa (UNAMA) Jambi**.

---

## Ringkasan Proyek

SID Tanjung Baru menyatukan layanan administrasi dan transparansi pemerintahan desa ke dalam satu arsitektur terpusat berbasis Laravel & MySQL dengan dua antarmuka utama:

1. **Web Portal Admin (Laravel Blade + Tailwind CSS + Vite)**
   - **Staf Desa (`staf_desa`)**: Pengelolaan data penduduk, verifikasi akun warga, verifikasi pengajuan surat, cetak cepat surat via QR/kode cetak 6 karakter, pengelolaan & disposisi pengaduan, profil desa, informasi publik, jenis surat dinamis, dan APBDes.
   - **Kepala Desa (`kepala_desa`)**: Dashboard eksekutif real-time, persetujuan akhir/penolakan surat (otomatis menerbitkan nomor surat, QR verifikasi portabel, kode cetak, dan PDF), pemantauan pengaduan & APBDes, rekap laporan, serta audit log aktivitas.
2. **Aplikasi Mobile Android (Flutter — 1 APK, 2 Adaptive Shells)**
   - **Masyarakat (`masyarakat`)**: Pengajuan 7 jenis surat desa, perbaikan berkas, pelacakan status, tampilan QR & kode cetak 6 karakter, unduh PDF surat terbit, pengajuan pengaduan, informasi publik, transparansi APBDes, dan notifikasi lokal.
   - **RT / Kepala Dusun (`rt_kadus`)**: Penerimaan disposisi pengaduan wilayah, pembaruan progres tindak lanjut lapangan beserta unggah foto bukti penyelesaian, akses informasi publik, dan notifikasi lokal.

---

## Kebutuhan Lingkungan Terverifikasi

Lingkungan pengembangan lokal yang telah diverifikasi pada mesin target:

| Komponen | Versi / Spesifikasi Terverifikasi | Catatan |
|---|---|---|
| Local Server | Laragon (Windows) | Web server & manajemen layanan lokal |
| PHP | **8.3.37** | Ekstensi aktif: `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (tanpa `imagick`) |
| Composer | **2.7.7** | Manajemen dependensi Laravel |
| Database | MySQL / MariaDB (via Laragon + phpMyAdmin) | Terkunci tepat 14 tabel (`docs/DATABASE.md`) |
| Node.js | **v22.18.0** | Build aset Vite + Tailwind CSS |
| Flutter / Dart | **Flutter 3.50.2** / **Dart 3.14.2** | 1 APK dengan 2 adaptive shells |
| Android SDK | **API 36 (36.0.0)** | Target emulator: `Medium_Phone_API_37.0` |

---

## Struktur Repositori

```text
sid-tanjung-baru/
├── AGENTS.md           # Aturan permanen arsitektur, desain, keamanan & alur kerja agent
├── README.md           # Ringkasan proyek dan panduan pengaturan repositori
├── .gitignore          # Aturan pengecualian file Laravel, Flutter, OS/IDE, & dump DB
├── backend/            # Proyek Laravel (Web Portal Admin + REST API /api/v1/*) [Wave 1+]
├── mobile/             # Proyek Flutter Android (Shell Masyarakat & RT/Kadus) [Wave 5+]
├── scripts/            # Skrip utilitas & setup portabel lokal [Wave 8]
└── docs/               # Dokumentasi spesifikasi permanen (Single Source of Truth)
    ├── BLUEPRINT.md        # Arsitektur terpusat, stack terverifikasi & modul Web/Mobile
    ├── REQUIREMENTS.md     # 20 Use Cases (UC-01..UC-20), 7 jenis surat & state machine
    ├── DESIGN_SYSTEM.md    # Token warna, tipografi, ikon, komponen & daftar larangan
    ├── DATABASE.md         # Spesifikasi lengkap 14 tabel MySQL & relasi FK
    ├── API_CONTRACT.md     # Envelope JSON & seluruh endpoint REST API /api/v1/*
    ├── USER_FLOW.md        # Alur end-to-end persuratan, pengaduan, publikasi & koneksi lokal
    ├── SECURITY.md         # Autentikasi, RBAC, private storage, masking NIK & audit
    ├── TESTING.md          # Target Unit/Feature test & matriks Black Box (BB-01..BB-10)
    ├── DECISIONS.md        # Catatan keputusan arsitektur & akademik (Phase 01–06)
    └── PROGRESS.md         # Pelacakan progres implementasi Wave 0 sampai Wave 8
```

---

## Panduan Portable Local Setup

> **Status**: Bagian ini adalah placeholder untuk fase inisialisasi (**Wave 0**). Panduan instalasi lengkap langkah demi langkah, konfigurasi `.env.example`, impor database, skrip satu perintah di folder `scripts/`, konfigurasi `adb reverse` + `scrcpy`, dan kredensial akun `[DATA SIMULASI]` akan difinalisasi pada **Wave 8**.

Ringkasan jalur akses lokal yang direncanakan:
- **Backend Laravel (Web & API)**: `http://127.0.0.1:8000` (atau virtual host Laragon)
- **Android Emulator**: `http://10.0.2.2:8000`
- **HP Android Fisik (`scrcpy` + `adb reverse tcp:8000 tcp:8000`)**: `http://127.0.0.1:8000`
- **Jaringan LAN Lokal**: `http://<IP-LAN-HOST>:8000` (dapat dikonfigurasi di layar Pengaturan Server aplikasi mobile)
