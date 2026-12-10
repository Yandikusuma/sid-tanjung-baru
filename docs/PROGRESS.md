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
| **Wave 5** | Centralized REST API `/api/v1/*` (Laravel Sanctum Bearer Token, Envelope JSON & Exception Handling, Rate Limiting, Perluasan Shared Services, 7 API Resources, 8 FormRequests, 8 Controllers mencakup Auth, Informasi Publik, APBDes, Surat + Perbaikan + PDF, Verifikasi QR, Pengaduan, Disposisi RT/Kadus, Notifikasi Polling, & Media Privat) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 6** | Mobile App Android Flutter (`mobile/`): Theme `Premium Natural x Modern Fresh`, Aset Lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal (`base_url`), Adaptive Dual-Shell (`masyarakat` & `rt_kadus`), & Seluruh Modul Fitur Mobile | Menunggu (Pending) | — |
| **Wave 7** | Mobile Polling Notifikasi + `flutter_local_notifications`, Pengujian Otomatis (Laravel Feature/Unit + Flutter Analyze/Test), & Eksekusi Matriks Black Box (`BB-01`–`BB-10`) | Menunggu (Pending) | — |
| **Wave 8** | Skrip Portable Local Setup (`scripts/`), Finalisasi Panduan Setup `README.md`, Verifikasi Seed Demo, Audit Keamanan & Kebersihan Repo, Kesiapan Demo Sidang | Menunggu (Pending) | — |

---

## Log Aktivitas Wave

### Wave 0 – Wave 4 — Selesai (2026-12-10)
- **Wave 0**: Inisialisasi workspace, `.gitignore`, `AGENTS.md`, `README.md`, dan 10 dokumen permanen di `docs/`.
- **Wave 1**: Laravel `v13.46.0` (PHP `8.3.37`), Sanctum `v4.5.0`, DomPDF `v3.1.2`, `chillerlan/php-qrcode 6.0.1`, Vite/Tailwind + `@fontsource/plus-jakarta-sans` + `lucide` lokal, tepat 14 tabel MySQL `sid_tanjung_baru`, 13 model Eloquent, private storage, dan seeder `[DATA SIMULASI]`.
- **Wave 2**: Web Auth (Session+CSRF+Throttle), RBAC `EnsureUserHasRole`, `AuditLogService`, `DashboardService`, 12 komponen UI Blade `Premium Natural x Modern Fresh`, Admin App Shell, Login, Profil, 403, dan Dashboard Preview.
- **Wave 3**: `NotifikasiService`, `PendudukService`, `QrVerificationService` (QR SVG `SIDTB:{qr_token}` + `TB-XXXXXX`), `SuratService`, PDF resmi & draf pratinjau, private streaming, Penduduk, Master Jenis Surat, Pengajuan Surat, Cetak Cepat QR, Persetujuan Kades, dan `/verifikasi`.
- **Wave 4**: `PengaduanService`, `InformasiPublikService`, `AnggaranService`, `UserManagementService`, `LaporanPdfService`, 3 template laporan PDF A4, seluruh modul Web Admin tuntas tanpa placeholder tersisa.

### Wave 5 — Selesai (2026-12-10)
- **Routing API, Envelope JSON & Exception Handling**:
  - Mendaftarkan `backend/routes/api.php` pada `bootstrap/app.php` dengan standardized JSON exception renderer untuk `401`/`403`/`404`/`422`/`429`/`500` (tanpa HTML login redirect untuk `/api/*`).
  - Memperbarui middleware `EnsureUserHasRole` agar mengembalikan JSON `401`/`403` bersih untuk `/api/*` serta mencabut token Sanctum jika akun tidak aktif.
  - Mengonfigurasi rate limiter bernama (`api-auth` 5/min, `api-verify` 30/min, `api-general` 60/min) di `AppServiceProvider` dan trait `ApiResponse`.
- **Perluasan Shared Services (`backend/app/Services/`)**:
  - `SuratService`: `submitByCitizen()` & `submitRepairByCitizen()` (simpan lampiran privat JPG/PNG/PDF maks 5 MB, `REQ-{YYYY}-{seq4}`, riwayat status, notifikasi `staf_desa`, audit).
  - `PengaduanService`: `submitByCitizen()` (`ADU-{YYYY}-{seq4}`, foto bukti privat opsional) & `followUpByRtKadus()` (cek penugasan ketat, wajib foto bukti saat `selesai`, notifikasi warga & staf, audit).
  - `NotifikasiService`: `listForUser()` (dukungan incremental polling `?after_id=`), `markAsRead()` (owner check 403), dan `markAllAsRead()`.
- **7 API Resources, 8 FormRequests & 8 Controllers (`/api/v1/*`)**:
  - `HealthController`, `AuthApiController`, `VerifikasiApiController`, `InformasiPublikApiController`, `AnggaranApiController`, `SuratApiController`, `PengaduanApiController`, dan `NotifikasiApiController`.
  - Seluruh media privat surat & pengaduan dilindungi pengecekan kepemilikan/penugasan ketat; informasi publik & APBDes menyaring ketat hanya data berstatus `terbit`.
- **Dokumentasi & Verifikasi**:
  - Menyinkronkan `docs/API_CONTRACT.md` dengan seluruh endpoint Wave 5.
  - Menulis `backend/tests/Feature/Wave5ApiTest.php` dan menjalankan seluruh rangkaian PHPUnit Wave 1–5 (**35/35 tests PASS**).

---

## Langkah Berikutnya
- **Wave 6**: Inisialisasi & pengembangan Aplikasi Mobile Android Flutter di `mobile/` (Theme `Premium Natural x Modern Fresh`, bundel lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal dengan tes `/api/v1/health`, Auth Sanctum + `flutter_secure_storage`, Adaptive Dual-Shell `masyarakat` & `rt_kadus`, serta seluruh modul fitur mobile).
