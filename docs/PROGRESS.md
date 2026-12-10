# PROGRESS.md — Pelacakan Implementasi 8 Wave

Dokumen ini melacak progres implementasi **SID Tanjung Baru** dari Wave 0 hingga Wave 8. Setiap agent wajib membaca dokumen ini sebelum memulai tugas dan memperbaruinya setelah menyelesaikan sebuah Wave.

---

## Ringkasan Status Wave

| Wave | Ruang Lingkup Utama | Status | Tanggal Selesai |
|---|---|---|---|
| **Wave 0** | Inisialisasi Workspace, Struktur Direktori (`.gitkeep`), `.gitignore`, `AGENTS.md`, `README.md`, dan 10 Dokumen Spesifikasi Permanen (`docs/*.md`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 1** | Backend Foundation: Setup Laravel `v13.46.0` di `backend/`, Paket Sanctum/DomPDF/QR SVG & Vite/Tailwind/Plus Jakarta Sans/Lucide lokal, Database MySQL `sid_tanjung_baru` (tepat 14 tabel), 13 Model Eloquent, Private Storage, Seeder `[DATA SIMULASI]` Idempoten, & Smoke Test PHPUnit | **Selesai (Completed)** | 2026-12-10 |
| **Wave 2** | Core Services, Auth Web/RBAC Middleware/Policies, & Web Portal Admin Bagian 1: Layout `Premium Natural x Modern Fresh`, Master Penduduk, Verifikasi Akun, Profil Desa, Informasi Publik, & APBDes | Menunggu (Pending) | — |
| **Wave 3** | Layanan Persuratan End-to-End (Web + Services): 7 Jenis Surat Dinamis, Verifikasi Staf & Perbaikan, Persetujuan Kades (Auto Nomor Surat, `qr_token` UUID v4, `kode_cetak` 6-char, DomPDF + QR SVG/GD), Fast-Print QR Loket Desa, & Verifikasi Publik | Menunggu (Pending) | — |
| **Wave 4** | Layanan Pengaduan & Disposisi RT/Kadus, Notifikasi, Dashboard Eksekutif Real-Time, Rekap Laporan, Log Aktivitas, & Seluruh REST API `/api/v1/*` | Menunggu (Pending) | — |
| **Wave 5** | Mobile App Foundation (Flutter di `mobile/`): Theme `Premium Natural x Modern Fresh`, Aset Lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal (`base_url`), Auth & Secure Storage, Adaptive Dual-Shell (`masyarakat` & `rt_kadus`) | Menunggu (Pending) | — |
| **Wave 6** | Mobile Feature Modules: Pengajuan & Perbaikan Surat, Kartu QR & Unduh PDF, Pengaduan Warga, Disposisi & Tindak Lanjut RT/Kadus (+ Foto Bukti), Informasi Publik & APBDes | Menunggu (Pending) | — |
| **Wave 7** | Mobile Polling Notifikasi + `flutter_local_notifications`, Pengujian Otomatis (Laravel Feature/Unit + Flutter Analyze/Test), & Eksekusi Matriks Black Box (`BB-01`–`BB-10`) | Menunggu (Pending) | — |
| **Wave 8** | Skrip Portable Local Setup (`scripts/`), Finalisasi Panduan Setup `README.md`, Verifikasi Seed Demo, Audit Keamanan & Kebersihan Repo, Kesiapan Demo Sidang | Menunggu (Pending) | — |

---

## Log Aktivitas Wave

### Wave 0 — Selesai (2026-12-10)
- Membuat placeholder direktori kosong agar terlacak Git (`backend/.gitkeep`, `mobile/.gitkeep`, `scripts/.gitkeep`).
- Membuat file root repositori (`.gitignore`, `AGENTS.md`, `README.md`).
- Membuat 10 dokumen spesifikasi permanen di `docs/`.

### Wave 1 — Selesai (2026-12-10)
- **Inisialisasi Laravel & Paket Terkunci (`backend/composer.json` & `backend/composer.lock`)**:
  - `laravel/framework`: `v13.46.0` (constraint `^13.17`, PHP `8.3.37` Laragon)
  - `laravel/sanctum`: `v4.5.0` (constraint `^4.5`)
  - `barryvdh/laravel-dompdf`: `v3.1.2` (constraint `^3.1`)
  - `chillerlan/php-qrcode`: `6.0.1` (constraint `^6.0`, terverifikasi render SVG tanpa `imagick`)
- **Frontend Build Offline-Safe (`backend/package.json` & `backend/vite.config.js`)**:
  - Tailwind CSS `^4.0.0`, Vite `^8.0.0`, `@fontsource/plus-jakarta-sans` (400/500/600/700 lokal), dan `lucide` (`stroke-width: 1.75`).
  - Menghapus Bunny Fonts bawaan Laravel dari `vite.config.js`; `npm run build` lulus dalam `503ms` 100% lokal.
- **Database MySQL & 14 Migrasi Terurut**:
  - Membuat database MySQL 8.4.3 `sid_tanjung_baru` (`utf8mb4_unicode_ci`).
  - Mengonfigurasi `backend/.env` (terabaikan Git) & `backend/.env.example` bersih dengan `APP_NAME="SID Desa Tanjung Baru"`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`.
  - Menghapus migrasi bawaan Laravel (`cache`, `jobs`, `password_reset_tokens`, `sessions`) dan membuat 14 migrasi terurut (`2026_01_01_000001` s.d. `2026_01_01_000014`).
- **Private Storage**:
  - Membuat `backend/storage/app/private/lampiran_surat/.gitkeep`, `surat_pdf/.gitkeep`, dan `pengaduan_bukti/.gitkeep` dengan aturan `.gitignore` khusus agar `.gitkeep` terlacak sementara unggahan terabaikan.
- **13 Model Eloquent (`backend/app/Models/`)**:
  - `Penduduk`, `User` (`HasApiTokens`, `Notifiable`), `JenisSurat`, `PengajuanSurat`, `LampiranSurat`, `RiwayatStatusSurat` (`UPDATED_AT = null`), `Pengaduan`, `TanggapanPengaduan`, `ProfilDesa` (`CREATED_AT = null`), `InformasiPublik`, `AnggaranDesa`, `Notifikasi` (`UPDATED_AT = null`), `LogAktivitas` (`UPDATED_AT = null`).
- **Seeder Idempoten `[DATA SIMULASI]` (`backend/database/seeders/`)**:
  - `JenisSuratSeeder` (7 jenis surat: `SKD`, `SKU`, `SKTM`, `SKBM`, `SPKK`, `SKL`, `SKM`), `ProfilDesaSeeder`, `DemoDataSeeder`, dan `DatabaseSeeder`.
  - Kredensial demo lokal didokumentasikan di `docs/TESTING.md`.
- **Verifikasi**:
  - `php artisan migrate`, `php artisan db:seed` (2x idempoten), verifikasi query MySQL tepat 14 tabel aplikasi (+ `migrations`), dan `php artisan test` lulus 5/5 test (64 assertions) termasuk `DatabaseFoundationTest`.

---

## Langkah Berikutnya
- **Wave 2**: Implementasi Core Services (`backend/app/Services/`), Auth Web (Session+CSRF), RBAC Middleware & Laravel Policies, Layout Web Portal Admin (`Premium Natural x Modern Fresh`), Master Penduduk, Verifikasi Akun, Profil Desa, Informasi Publik, dan APBDes.
