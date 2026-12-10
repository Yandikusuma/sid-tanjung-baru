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
| **Wave 4** | Layanan Pengaduan & Disposisi RT/Kadus, Manajemen Pengguna & Verifikasi Akun, Profil Desa, Informasi Publik, APBDes, Rekap Laporan PDF, & Log Aktivitas (Web Portal Admin) | Menunggu (Pending) | — |
| **Wave 5** | REST API `/api/v1/*` (Laravel Sanctum Bearer Token, seluruh endpoint Auth, Informasi Publik, APBDes, Persuratan, Verifikasi QR, Pengaduan Warga, Disposisi RT/Kadus, Notifikasi, & Media Privat) | Menunggu (Pending) | — |
| **Wave 6** | Mobile App Android Flutter (`mobile/`): Theme `Premium Natural x Modern Fresh`, Aset Lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal (`base_url`), Adaptive Dual-Shell (`masyarakat` & `rt_kadus`), & Seluruh Modul Fitur Mobile | Menunggu (Pending) | — |
| **Wave 7** | Mobile Polling Notifikasi + `flutter_local_notifications`, Pengujian Otomatis (Laravel Feature/Unit + Flutter Analyze/Test), & Eksekusi Matriks Black Box (`BB-01`–`BB-10`) | Menunggu (Pending) | — |
| **Wave 8** | Skrip Portable Local Setup (`scripts/`), Finalisasi Panduan Setup `README.md`, Verifikasi Seed Demo, Audit Keamanan & Kebersihan Repo, Kesiapan Demo Sidang | Menunggu (Pending) | — |

---

## Log Aktivitas Wave

### Wave 0 — Selesai (2026-12-10)
- Membuat placeholder direktori kosong agar terlacak Git (`backend/.gitkeep`, `mobile/.gitkeep`, `scripts/.gitkeep`).
- Membuat file root repositori (`.gitignore`, `AGENTS.md`, `README.md`).
- Membuat 10 dokumen spesifikasi permanen di `docs/`.

### Wave 1 — Selesai (2026-12-10)
- Inisialisasi Laravel `v13.46.0` (PHP `8.3.37` Laragon), paket `laravel/sanctum v4.5.0`, `barryvdh/laravel-dompdf v3.1.2`, `chillerlan/php-qrcode 6.0.1`, Tailwind/Vite + `@fontsource/plus-jakarta-sans` + `lucide` lokal.
- Database MySQL 8.4.3 `sid_tanjung_baru` tepat 14 tabel aplikasi, 13 model Eloquent, private storage, dan seeder `[DATA SIMULASI]` idempoten.

### Wave 2 — Selesai (2026-12-10)
- Web Authentication (Session+CSRF+Rate Limiting 5x/menit), RBAC Middleware `EnsureUserHasRole`, `AuditLogService`, `DashboardService`, 12 komponen UI Blade `Premium Natural x Modern Fresh`, Admin App Shell, Login, Profil, 403, dan Live-Data Dashboard Preview.

### Wave 3 — Selesai (2026-12-10)
- **Migrasi Aditif Non-Destruktif**: Menambahkan kolom `estimasi_hari` pada `jenis_surat` (`2026_01_01_000016_add_estimasi_hari_to_jenis_surat_table.php`, tetap tepat 14 tabel).
- **Shared Services (`backend/app/Services/`)**:
  - `NotifikasiService`: `send()` & `notifyRole()`.
  - `PendudukService`: CRUD penduduk (validasi NIK/KK 16 digit, proteksi hapus jika dirujuk surat), `activateCitizenAccount()` (pencocokan NIK/link `penduduk_id` + notifikasi + audit), `deactivateCitizenAccount()` (+ pencabutan token Sanctum).
  - `QrVerificationService`: QR SVG murni `chillerlan/php-qrcode v6` (`QRMarkupSVG::class`, tanpa `imagick`), payload portabel `SIDTB:{qr_token}` + kode cetak `TB-XXXXXX` (lookup fleksibel case-insensitive & tanpa/dengan tanda hubung), `verifyDocument()` dengan masking NIK & nama, dan `findApprovedForFastPrint()`.
  - `SuratService`: CRUD `JenisSurat` dinamis, `verifyByStaff()` (`teruskan` / `perbaikan` wajib `catatan_staf`), `decideByKepalaDesa()` (`setujui` dalam transaksi DB -> nomor surat berurutan, UUID v4 `qr_token`, `kode_cetak` `TB-XXXXXX`, render PDF resmi DomPDF + QR SVG ke `storage/app/private/surat_pdf/`; `tolak` wajib `catatan_kades`), `generateDraftPdfResponse()` (watermark draf pratinjau), `ensureOfficialPdfExists()`, dan `recordFastPrint()`.
- **Template PDF Resmi & Private Streaming**:
  - `resources/views/pdf/surat-resmi.blade.php` (kop resmi Pemerintah Desa Tanjung Baru tanpa logo palsu, watermark draf pratinjau, blok verifikasi QR SVG).
  - Rute terautentikasi `GET /admin/surat/lampiran/{lampiran}` & `GET /admin/surat/{surat}/pdf` dengan `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`.
- **Web Controllers, FormRequests & Views**:
  - `PendudukController` (`/admin/penduduk`, CRUD `staf_desa`, read-only `kepala_desa`, tab verifikasi akun).
  - `JenisSuratController` (`/admin/jenis-surat`, CRUD `staf_desa`, read-only `kepala_desa`).
  - `SuratController` (`/admin/surat`, `/admin/surat/{surat}`, `/admin/surat/cetak-qr`).
  - `PersetujuanSuratController` (`/admin/persetujuan`, khusus `kepala_desa` -> `staf_desa` menerima `403`, pratinjau draf PDF, modal setujui & modal tolak wajib catatan).
  - `VerifikasiPublikController` (`/verifikasi`, publik tanpa login, rate-limited 30/menit, masking NIK & nama).
- **Verifikasi**:
  - `npm run build` lulus (`603ms`, 0 error, 0 CDN eksternal).
  - `php artisan test` lulus penuh **20/20 tests** mencakup Wave 1 (`DatabaseFoundationTest`), Wave 2 (`WebAuthAndRbacTest`), dan Wave 3 (`Wave3AdministrationTest`).

---

## Langkah Berikutnya
- **Wave 4**: Implementasi modul Web Admin lanjutan — Pengaduan Masyarakat & Disposisi RT/Kadus, Manajemen Pengguna (Kepala Desa), Profil Desa, Informasi Publik, Transparansi APBDes, Laporan PDF, dan Log Aktivitas.
