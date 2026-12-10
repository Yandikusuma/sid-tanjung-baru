# PROGRESS.md — Pelacakan Implementasi 8 Wave

Dokumen ini melacak progres implementasi **SID Tanjung Baru** dari Wave 0 hingga Wave 8. Setiap agent wajib membaca dokumen ini sebelum memulai tugas dan memperbaruinya setelah menyelesaikan sebuah Wave.

---

## Ringkasan Status Wave

| Wave | Ruang Lingkup Utama | Status | Tanggal Selesai |
|---|---|---|---|
| **Wave 0** | Inisialisasi Workspace, Struktur Direktori (`.gitkeep`), `.gitignore`, `AGENTS.md`, `README.md`, dan 10 Dokumen Spesifikasi Permanen (`docs/*.md`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 1** | Backend Foundation: Setup Laravel `v13.46.0` di `backend/`, Paket Sanctum/DomPDF/QR SVG & Vite/Tailwind/Plus Jakarta Sans/Lucide lokal, Database MySQL `sid_tanjung_baru` (tepat 14 tabel), 13 Model Eloquent, Private Storage, Seeder `[DATA SIMULASI]` Idempoten, & Smoke Test PHPUnit | **Selesai (Completed)** | 2026-12-10 |
| **Wave 2** | Web Authentication (Session + CSRF + Rate Limiting), RBAC Middleware (`staf_desa` vs `kepala_desa`), `AuditLogService`, `DashboardService`, Sistem Desain `Premium Natural x Modern Fresh` (12 Komponen UI Blade + Offline Assets), Admin App Shell, Halaman Login/Profil/403, & Live-Data Dashboard Preview | **Selesai (Completed)** | 2026-12-10 |
| **Wave 3** | Layanan Persuratan End-to-End & Master Data Web (Master Penduduk, 7 Jenis Surat Dinamis, Verifikasi Staf & Perbaikan, Persetujuan Kades + Auto Nomor Surat / `qr_token` UUID v4 / `kode_cetak` 6-char / DomPDF + QR SVG/GD, Fast-Print QR Loket Desa, & Verifikasi Publik) | Menunggu (Pending) | — |
| **Wave 4** | Layanan Pengaduan & Disposisi RT/Kadus, Manajemen Pengguna & Verifikasi Akun, Profil Desa, Informasi Publik, APBDes, Rekap Laporan PDF, Log Aktivitas, Notifikasi, & Seluruh REST API `/api/v1/*` | Menunggu (Pending) | — |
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
- **Database MySQL & 14 Migrasi Terurut**:
  - Database MySQL 8.4.3 `sid_tanjung_baru` (`utf8mb4_unicode_ci`) tepat 14 tabel aplikasi (+ `migrations`).
- **Private Storage, 13 Model Eloquent & Seeder Idempoten `[DATA SIMULASI]`**:
  - `JenisSuratSeeder` (7 jenis surat), `ProfilDesaSeeder`, `DemoDataSeeder`, `DatabaseSeeder`, dan `DatabaseFoundationTest`.

### Wave 2 — Selesai (2026-12-10)
- **Penyelarasan Skema & Shared Services**:
  - Memverifikasi `notifikasi` dan `Notifikasi.php` (konsisten tanpa `updated_at`).
  - Menambahkan migrasi aditif `2026_01_01_000015_add_last_login_at_to_users_table.php` pada `users` (jumlah tabel tetap tepat 14) serta pembaruan `User.php` & `docs/DATABASE.md`.
  - Membuat `AuditLogService` (`backend/app/Services/AuditLogService.php`) stateless dan reusable untuk Web & API, serta `DashboardService` (`backend/app/Services/DashboardService.php`) untuk metrik KPI & badge sidebar nyata dari database.
- **Autentikasi Web, Profil (`UC-02`, `UC-03`) & RBAC**:
  - Membuat FormRequest berbahasa Indonesia (`LoginRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest`) dan `backend/lang/id/validation.php`.
  - Mengimplementasikan `Web\AuthController` (`/login`, `/logout`, throttle 5x/menit, verifikasi bcrypt & `status_akun === 'aktif'`, pembatasan role Web hanya `staf_desa`/`kepala_desa`, penolakan sopan bagi `masyarakat`/`rt_kadus`, regenerasi sesi, pembaruan `last_login_at`, audit log).
  - Mengimplementasikan `Web\ProfileController` (`/admin/profil` ubah nama/no_hp & kata sandi) dan `Web\DashboardController` (`/admin/dashboard`) serta `ModulePlaceholderController` untuk rute terjadwal Wave 3/4.
  - Mendaftarkan middleware RBAC `EnsureUserHasRole` (alias `role`) di `bootstrap/app.php` dan mengunci rute khusus `kepala_desa` (`/admin/persetujuan`, `/admin/pengguna`, `/admin/log-aktivitas`) dengan halaman `resources/views/errors/403.blade.php`.
- **Sistem Desain `Premium Natural x Modern Fresh` & App Shell**:
  - Menetapkan seluruh token warna, badge semantik, `tabular-nums`, dan transisi `180ms ease-out` di `resources/css/app.css` + interaksi offline Lucide/drawer/dropdown/modal/toast di `resources/js/app.js`.
  - Membuat 12 komponen Blade reusable di `resources/views/components/ui/` (`button`, `input`, `select`, `textarea`, `badge`, `card`, `table`, `modal-confirm`, `toast`, `empty-state`, `skeleton`, `error-banner`).
  - Membuat `layouts/admin.blade.php` (sidebar `#263D2D` 256px + bar aktif 3px `#AE8546`, topbar 60px), `auth/login.blade.php` (split 2 kolom), `admin/dashboard.blade.php` (4 KPI nyata + grid asimetris 8:4 tanpa hero banner), `admin/profil.blade.php`, `admin/module-placeholder.blade.php`, dan `errors/403.blade.php`.
- **Verifikasi**:
  - `npm run build` lulus (`505ms`) tanpa error dan nol tautan CDN eksternal.
  - `php artisan test` lulus **13/13 tests (236 assertions)** termasuk `DatabaseFoundationTest` dan `WebAuthAndRbacTest`.

---

## Langkah Berikutnya
- **Wave 3**: Implementasi CRUD Master Penduduk, Master 7 Jenis Surat Dinamis, Layanan Persuratan End-to-End (Verifikasi Staf, Permintaan Perbaikan, Persetujuan Kades + Auto Nomor Surat, `qr_token` UUID v4, `kode_cetak` 6-char, DomPDF + QR SVG/GD), Cetak Cepat QR Loket Desa, dan Verifikasi Keaslian Publik.
