# PROGRESS.md — Pelacakan Implementasi 8 Wave

Dokumen ini melacak progres implementasi **SID Tanjung Baru** dari Wave 0 hingga Wave 8. Setiap agent wajib membaca dokumen ini sebelum memulai tugas dan memperbaruinya setelah menyelesaikan sebuah Wave.

---

## Ringkasan Status Wave

| Wave | Ruang Lingkup Utama | Status | Tanggal Selesai |
|---|---|---|---|
| **Wave 0** | Inisialisasi Workspace, Struktur Direktori (`.gitkeep`), `.gitignore`, `AGENTS.md`, `README.md`, dan 10 Dokumen Spesifikasi Permanen (`docs/*.md`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 1** | Backend Foundation: Setup Laravel `v13.46.0` di `backend/`, Paket Sanctum/DomPDF/QR SVG & Vite/Tailwind/Plus Jakarta Sans/Lucide lokal, Database MySQL `sid_tanjung_baru` (tepat 14 tabel), 13 Model Eloquent, Private Storage, Seeder `[DATA SIMULASI]` Idempoten, & Smoke Test PHPUnit | **Selesai (Completed)** | 2026-12-10 |
| **Wave 2** | Web Authentication (Session + CSRF + Rate Limiting), RBAC Middleware (`staf_desa` vs `kepala_desa`), `AuditLogService`, `DashboardService`, Sistem Desain `Premium Natural x Modern Fresh` (12 Komponen UI Blade + Offline Assets), Admin App Shell, Halaman Login/Profil/403, & Live-Data Dashboard Preview | **Selesai (Completed)** | 2026-12-10 |
| **Wave 3** | Layanan Persuratan End-to-End & Master Data Web: Shared Services (`NotifikasiService`, `PendudukService`, `QrVerificationService`, `SuratService`), Data Penduduk & Verifikasi Akun (`UC-13`), Master Jenis Surat (`UC-14`), Pengajuan Surat & Cetak Cepat QR (`UC-15`), Persetujuan Kepala Desa + DomPDF + QR SVG (`UC-16`), Private File Streaming, & Verifikasi Dokumen Publik (`/verifikasi`, `UC-09`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 4** | Penyelesaian Seluruh Modul Web Admin: Pengaduan & Disposisi RT/Kadus (`UC-17`), Informasi Publik & Profil Resmi Desa (`UC-18`), Transparansi APBDes (`UC-19`), Pusat Laporan PDF 3 Kategori, Manajemen Pengguna & Log Aktivitas Khusus Kepala Desa (`UC-20`), Pembersihan Placeholder & Wiring Penuh Dashboard (`UC-12`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 5** | REST API `/api/v1/*` (Laravel Sanctum Bearer Token, seluruh endpoint Auth, Informasi Publik, APBDes, Persuratan, Verifikasi QR, Pengaduan Warga, Disposisi RT/Kadus, Notifikasi, & Media Privat) | Menunggu (Pending) | — |
| **Wave 6** | Mobile App Android Flutter (`mobile/`): Theme `Premium Natural x Modern Fresh`, Aset Lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal (`base_url`), Adaptive Dual-Shell (`masyarakat` & `rt_kadus`), & Seluruh Modul Fitur Mobile | Menunggu (Pending) | — |
| **Wave 7** | Mobile Polling Notifikasi + `flutter_local_notifications`, Pengujian Otomatis (Laravel Feature/Unit + Flutter Analyze/Test), & Eksekusi Matriks Black Box (`BB-01`–`BB-10`) | Menunggu (Pending) | — |
| **Wave 8** | Skrip Portable Local Setup (`scripts/`), Finalisasi Panduan Setup `README.md`, Verifikasi Seed Demo, Audit Keamanan & Kebersihan Repo, Kesiapan Demo Sidang | Menunggu (Pending) | — |

---

## Log Aktivitas Wave

### Wave 0 — Selesai (2026-12-10)
- Placeholder direktori kosong (`.gitkeep`), `.gitignore`, `AGENTS.md`, `README.md`, dan 10 dokumen spesifikasi permanen di `docs/`.

### Wave 1 — Selesai (2026-12-10)
- Laravel `v13.46.0` (PHP `8.3.37` Laragon), Sanctum `v4.5.0`, DomPDF `v3.1.2`, `chillerlan/php-qrcode 6.0.1`, Vite/Tailwind + `@fontsource/plus-jakarta-sans` + `lucide` lokal, database MySQL tepat 14 tabel, 13 model Eloquent, private storage, dan seeder `[DATA SIMULASI]`.

### Wave 2 — Selesai (2026-12-10)
- Web Auth (Session+CSRF+Rate Limiting 5x/menit), RBAC `EnsureUserHasRole`, `AuditLogService`, `DashboardService`, 12 komponen UI Blade `Premium Natural x Modern Fresh`, Admin App Shell, Login, Profil, 403, dan Dashboard Preview.

### Wave 3 — Selesai (2026-12-10)
- `NotifikasiService`, `PendudukService`, `QrVerificationService` (SVG QR `SIDTB:{qr_token}` + `TB-XXXXXX`, masking NIK/nama), `SuratService`, template PDF resmi, streaming berkas privat, serta modul Web Penduduk, Master Jenis Surat, Pengajuan Surat, Cetak Cepat QR, Persetujuan Kepala Desa, dan Verifikasi Publik (`/verifikasi`).

### Wave 4 — Selesai (2026-12-10)
- **Migrasi Aditif Non-Destruktif**: Menambahkan `status_publikasi` (`draft`/`terbit`) pada `anggaran_desa` (`2026_01_01_000017_add_status_publikasi_to_anggaran_desa_table.php`, tepat 14 tabel tetap terjaga).
- **5 Shared Business Services (`backend/app/Services/`)**:
  - `PengaduanService`: `disposeToRtKadus()` (validasi `rt_kadus` aktif, notifikasi ke petugas & warga, audit) & `respondDirectly()` (status `diproses`/`selesai`/`ditolak`, foto bukti privat `pengaduan_bukti/` maks 5 MB JPG/PNG).
  - `InformasiPublikService`: `updateProfilDesa()` & CRUD `informasi_publik` (auto-slug unik, `published_at` otomatis saat `terbit`, gambar sampul dilayani melalui `/media/informasi/{informasi}` tanpa ketergantungan symlink Windows).
  - `AnggaranService`: CRUD `anggaran_desa` (validasi non-negatif) & `getAnnualSummary()` (hitung total pendapatan, pagu/realisasi belanja, persentase serapan aman divide-by-zero, dan rincian per bidang).
  - `UserManagementService`: Khusus `kepala_desa` untuk CRUD & toggle status akun `staf_desa` dan `rt_kadus` (mencabut token Sanctum saat nonaktif, melarang memodifikasi/menonaktifkan akun Kepala Desa sendiri).
  - `LaporanPdfService`: Ekspor PDF resmi A4 via DomPDF (preview & download) untuk 3 kategori (`surat`, `pengaduan`, `anggaran`) + pencatatan `AuditLogService`.
- **Media Streaming & Pembersihan Placeholder**:
  - Rute foto privat terautentikasi (`GET /admin/pengaduan/{pengaduan}/foto-bukti` & `GET /admin/pengaduan/tanggapan/{tanggapan}/foto`) dan media publik sampul (`GET /media/informasi/{informasi}`).
  - Menghapus `ModulePlaceholderController.php` dan `module-placeholder.blade.php`; seluruh menu Web Portal Admin kini 100% live dengan batas RBAC ketat.
- **Verifikasi**:
  - `npm run build` lulus (`500ms`), audit statis `AUDIT_CLEAN_ZERO_CDN_ZERO_SLOP`.
  - `php artisan test` lulus penuh **27/27 tests** mencakup Wave 1–4 (`DatabaseFoundationTest`, `WebAuthAndRbacTest`, `Wave3AdministrationTest`, `Wave4OperationsTest`, `ExampleTest`).

---

## Langkah Berikutnya
- **Wave 5**: Implementasi REST API `/api/v1/*` menggunakan Laravel Sanctum Bearer Token dengan memanggil seluruh shared Services di `backend/app/Services/` (Auth, Informasi Publik, APBDes, Persuratan, Verifikasi QR, Pengaduan Warga, Disposisi RT/Kadus, Notifikasi Polling, & Media Privat).
