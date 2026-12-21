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
| **Wave 6A** | Fondasi Aplikasi Mobile Android Flutter (`mobile/`): Setup Flutter `3.50.2` / Dart `3.14.2`, Bundel Lokal `Plus Jakarta Sans` & `Lucide Icons`, Sistem Desain `Premium Natural x Modern Fresh`, Pengaturan Server Lokal (`base_url` + tes `/api/v1/health`), `ApiClient` Sanctum + `flutter_secure_storage`, Auth/Registrasi/Profil (`UC-01`–`UC-03`), Verifikasi QR Publik (`UC-09`), & Adaptive 2-Role Shells (`CitizenShell` & `RtKadusShell`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 6B** | Modul Fitur Lengkap Aplikasi Mobile Android (`mobile/`): Media Terautentikasi & Pengunduh PDF Privat, Local Heads-Up Notifications + Polling `?after_id=` (`UC-10`), Informasi Publik & Profil Desa (`UC-04`), Transparansi APBDes (`UC-05`), Pengajuan Surat + Upload Syarat + Perbaikan + PDF & Kartu QR Cetak Cepat (`UC-06`, `UC-07`), Pengaduan Masyarakat (`UC-08`), & Disposisi + Tindak Lanjut Lapangan RT/Kepala Dusun (`UC-11`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 7** | Pengujian Integrasi End-to-End (`BB-01`–`BB-10`), Audit Keamanan & Hardening (Draft Cover Isolation, Upload MIME/5MB, IDOR, Error Hygiene), Polish UI/UX Responsif Web + Mobile (`360×640 @ 1.2x`), & Pembaruan `docs/TESTING.md` | **Selesai (Completed)** | 2026-12-10 |
| **Wave 8** | Release APK Build Verification (`dist/SID-Tanjung-Baru-demo.apk`), 7 Skrip Portable Local Setup (`scripts/` + `_detect-env.bat`), Pembaruan `.gitignore`, Finalisasi `README.md`, Panduan Demo Sidang (`docs/PANDUAN_SIDANG.md`), & Audit Kebersihan Pre-Merge | **Selesai (Completed)** | 2026-12-10 |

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

### Wave 6A — Selesai (2026-12-10)
- **Inisialisasi Proyek & Konfigurasi Android (`mobile/`)**:
  - Menghapus `mobile/.gitkeep` dan menginisialisasi proyek Android Flutter `3.50.2` / Dart `3.14.2` (`applicationId = "id.desa.tanjungbaru.sid"`, label `"SID Tanjung Baru"`).
  - Memasang paket utama (`dio 5.11.1`, `provider 6.1.5+1`, `flutter_secure_storage 11.2.0`, `shared_preferences 2.5.6`, `mobile_scanner 7.5.0`, `qr_flutter 4.1.0`, `flutter_local_notifications 23.0.4`, `file_picker 13.6.1`, `image_picker 1.2.4`, `path_provider 2.1.6`, `open_filex 5.0.0`, `intl 0.20.3`, `lucide_icons_flutter 4.0.5`) serta membundel font statis lokal `PlusJakartaSans-{Regular,Medium,SemiBold,Bold}.ttf` di `mobile/assets/fonts/`.
  - Menyetel `AndroidManifest.xml` (izin `INTERNET`, `CAMERA`, `POST_NOTIFICATIONS`, serta `usesCleartextTraffic="true"` untuk server lokal/LAN) dan `build.gradle.kts` (`compileSdk = 37`, `minSdk = maxOf(flutter.minSdkVersion, 23)` [resolves 24], `targetSdk = 36`, core library desugaring `desugar_jdk_libs:2.1.4`).
- **Sistem Desain & Lapisan Jaringan (`mobile/lib/core/`)**:
  - Menerapkan seluruh token warna `Premium Natural x Modern Fresh` (`app_colors.dart`, `app_theme.dart`) menggunakan `package:material_ui/material_ui.dart` tanpa CDN eksternal, gradien, glassmorphism, neon, emoji, maupun teks putih di atas `#83A65D`.
  - Membangun 6 modul widget reusable (`AppButton`, `AppTextField`, `AppCard` + `SidMonogram`, `AppStatusBadge`, `AppLoadingSkeleton`/`AppEmptyState`/`AppErrorState`/`AppToast`, `AppConfirmDialog`).
  - Membangun `ServerConfigService` (default `http://10.0.2.2:8000`, preset USB `scrcpy`/`adb reverse` `http://127.0.0.1:8000`, custom LAN IP + normalisasi URL) dan `ApiClient` (Sanctum Bearer via `flutter_secure_storage`, parsing envelope `/api/v1/*`, error mapping Bahasa Indonesia, auto-logout `401`, serta `testHealth()` ke `GET /api/v1/health`).
- **Autentikasi, Profil, Verifikasi QR & Adaptive 2-Role Shells (`mobile/lib/features/`)**:
  - `AuthProvider`, `UserModel`, `SplashScreen`, `LoginScreen` (`UC-02` email/NIK + tombol `ServerSettingsSheet` + akses `QrVerifyScreen`), `RegisterScreen` (`UC-01` dengan pesan tunggu verifikasi Staf Desa), `AccountScreen` (`UC-03` edit profil, ubah kata sandi, pengaturan server, dan konfirmasi keluar), serta `QrVerifyScreen` (`UC-09` pemindai kamera `mobile_scanner` berbingkai `#83A65D` + flash + input kode manual `TB-XXXXXX` / `SIDTB:{uuid}`).
  - Routing adaptif `SidRootRouter` memisahkan `CitizenShell` (4 tab: `Beranda`, `Layanan`, `Aktivitas`, `Akun`) untuk `masyarakat` dan `RtKadusShell` (4 tab: `Disposisi`, `Riwayat`, `Notif`, `Akun` + header wilayah dusun) untuk `rt_kadus`.
- **Verifikasi**:
  - `flutter analyze`: **No issues found!**
  - `flutter test` (`mobile/test/wave6a_foundation_test.dart`): **6/6 tests PASS** (URL normalization & persistence, badge mapping, LoginScreen compact 360×640 overflow check, dan routing 2-role shells).
  - `flutter build apk --debug`: **Sukses** (`mobile/build/app/outputs/flutter-apk/app-debug.apk`).

### Wave 6B — Selesai (2026-12-10)
- **Helper Media Privat, Pengunduh PDF & Notifikasi Lokal (`mobile/lib/core/`)**:
  - `ServerConfigService.resolveMediaUrl()` / `rewriteMediaUrl()` menulis ulang URL `127.0.0.1` / `localhost` / relatif agar selalu mengikuti `baseUrl` aktif (Android Emulator `10.0.2.2`, `scrcpy`, maupun IP LAN).
  - `ApiClient.getBytes()` & `postMultipart()`, `AuthNetworkImage` (skeleton hangat `#EFECE3`, cache memori terukur, fallback error dengan retry, serta pratinjau zoom layar penuh), `FileDownloadService` (unduh PDF resmi & lampiran privat lalu buka via `open_filex`), `AppFormatters` (Rupiah, tanggal Bahasa Indonesia, ukuran berkas, kode cetak berjarak), dan `FilePickHelper` (Kamera/Galeri/PDF dengan guard lokal maks. 5 MB).
  - `NotificationProvider` & `FlutterLocalNotificationGateway` (`UC-10`): inisialisasi channel `sid_status_updates` (`Importance.max`, `Priority.high`), izin Android 13+, polling inkremental `?after_id=` setiap 8 detik yang mengikuti lifecycle app (`WidgetsBindingObserver`), seeding cursor awal tanpa spam notifikasi historis, serta navigasi langsung ke detail saat banner/item diketuk.
- **Modul Lengkap Masyarakat (`mobile/lib/features/citizen/` & `CitizenShell`)**:
  - `CitizenHomeTab` (sapaan & status akun, lonceng unread `#D98B48`, 4 aksi cepat, kartu layanan aktif terbaru dari API riil, ringkasan APBDes dengan bar `#83A65D` teks `#222A23`, pintasan Profil Desa, & 3 informasi publik terbaru).
  - `ProfilDesaScreen`, `InformasiPublikListScreen` & `InformasiPublikDetailScreen` (`UC-04`), serta `ApbdesScreen` (`UC-05` pemilih tahun, 4 kartu ringkasan Rupiah tabular, rincian per bidang yang dapat dibuka).
  - `CitizenServicesTab`, `SuratFormScreen` (`UC-06` checklist syarat dinamis & unggah berkas JPG/PNG/PDF maks. 5 MB), `PengaduanFormScreen` (`UC-08` kategori, lokasi, pratinjau foto), `CitizenActivityTab` (segmented switch Surat/Pengaduan + filter status), `SuratDetailScreen` (`UC-07` timeline status, perbaikan berkas `perlu_perbaikan`, unduh PDF resmi & lampiran privat), `SuratQrFastPrintScreen` (wadah QR putih murni `SIDTB:{qr_token}` + kode cetak berjarak), dan `PengaduanDetailScreen` (foto awal & foto bukti penyelesaian lapangan).
- **Modul Lengkap RT / Kepala Dusun & Pusat Notifikasi (`mobile/lib/features/rt_kadus/`, `notifications/`, & `RtKadusShell`)**:
  - `RtDisposisiTab` (Tab `Disposisi` dengan KPI riil `Tugas Aktif` / `Selesai` + filter status, serta Tab `Riwayat` arsip tiket selesai).
  - `RtPengaduanDetailScreen` (instruksi disposisi Staf Desa, foto awal warga, riwayat tanggapan) & `RtFollowUpScreen` (`UC-11` pilihan `Sedang Diproses`/`Selesai`, catatan wajib, foto bukti wajib saat `Selesai`, dialog konfirmasi).
  - `NotificationsScreen` (digunakan mandiri dari lonceng Warga dan tersemat pada tab `Notif` RT/Kadus dengan badge unread `#D98B48` dan aksi `Tandai Semua Dibaca`).
- **Verifikasi**:
  - `flutter analyze`: **No issues found!**
  - `flutter test --reporter expanded` (`wave6a_foundation_test.dart` + `wave6b_modules_test.dart`): **13/13 tests PASS**.
  - `flutter build apk --debug`: **Sukses** (`mobile/build/app/outputs/flutter-apk/app-debug.apk`, 41,5 detik).
  - `backend/` 100% tidak tersentuh; zero placeholder Wave 6B tersisa; zero tautan CDN eksternal.

### Wave 7 — Selesai (2026-12-10)
- **Pengujian End-to-End & Keamanan Backend (`backend/tests/Feature/Wave7EndToEndAndSecurityTest.php`)**:
  - Memverifikasi seluruh skenario lintas platform Web Admin + Mobile REST API untuk **`BB-01` s.d. `BB-10`** (registrasi & aktivasi akun, isolasi auth & RBAC 4 peran + pencabutan token, isolasi draf Informasi Publik & akurasi APBDes, siklus penuh surat + perbaikan + persetujuan Kades + PDF privat + Cetak Cepat QR + verifikasi publik termasking, pengaduan + disposisi + tindak lanjut RT/Kadus + penanganan langsung staf, polling notifikasi `?after_id=`, serta laporan PDF 3 kategori & audit trail).
  - Menambahkan uji penolakan berkas berbahaya (`.php`, `.exe`, `.html`, > 5 MB) pada Web & API serta error hygiene JSON saat `APP_DEBUG=false`.
- **Hardening Keamanan & Polish UI/UX**:
  - `InformasiPublikController::streamCover`: menutup akses publik ke gambar sampul artikel `draft`/`arsip` (`404` untuk publik/warga, hanya boleh dipratinjau `staf_desa`/`kepala_desa`).
  - `AppStatusBadge`: membungkus label dengan `Flexible` + `TextOverflow.ellipsis` agar bebas overflow pada skala font `1.2x`.
  - `SuratDetailScreen`: mengganti pembungkus `ListTile` lampiran menjadi `Material` agar sesuai aturan `material_ui` Flutter `3.50.2`.
  - `NotificationsScreen`: mengubah baris header menjadi `Wrap` untuk layar ringkas `360×640` skala `1.2x`.
- **Audit UI Mobile (`mobile/test/wave7_ui_audit_test.dart`)**:
  - Menambahkan 6 widget test responsivitas layar `360×640` (`TextScaler.linear(1.2)`) dan skenario offline/error + `Coba Lagi`.
- **Hasil Verifikasi Penuh & Dokumentasi**:
  - Backend PHPUnit (Wave 1–7): **42/42 tests PASS (891 assertions)**.
  - Backend Vite Build (`npm run build`): **Sukses** (`1.36s`, 0 error).
  - Mobile `flutter analyze`: **No issues found!**.
  - Mobile `flutter test` (Wave 6A + 6B + 7): **19/19 tests PASS**.
  - Mobile `flutter build apk --debug`: **Sukses** (`17.8s`).
  - Memperbarui matriks `BB-01`–`BB-10`, hasil audit keamanan, dan daftar periksa demo sidang di `docs/TESTING.md`.

### Wave 8 — Selesai (2026-12-10)
- **`.gitignore` & Isolasi Output Portabel**:
  - Menambahkan `dist/` dan `backups/` ke `.gitignore` root bersama `*.apk`, `*.aab`, `*.sql`, `*.jks`, dan `*.keystore` agar artefak APK demo dan cadangan SQL tidak pernah terlacak Git.
- **Skrip Portable Local Setup & Demo Sidang (`scripts/`)**:
  - Menghapus `scripts/.gitkeep` dan membangun helper `scripts/_detect-env.bat` (auto-deteksi Laragon PHP 8.3+, Laragon MySQL/mysqldump, Composer, Node/npm, Flutter, JBR `JAVA_HOME`, dan Android SDK `adb`) beserta 7 skrip Windows `.bat` (CRLF + pesan Bahasa Indonesia + penanganan error):
    1. `scripts/setup.bat` (instalasi awal 1-klik di laptop baru tanpa butuh Flutter SDK)
    2. `scripts/start.bat` (cek MySQL 3306, tampilkan IP LAN aktif & seluruh URL akses, jalankan `artisan serve --host=0.0.0.0 --port=8000`)
    3. `scripts/stop.bat` (hentikan proses port `8000` secara aman tanpa mengganggu Laragon)
    4. `scripts/update.bat` (`git pull`, `composer install`, `npm run build`, migrasi non-destruktif, `optimize:clear`)
    5. `scripts/backup.bat` (ekspor cadangan SQL bertanggal ke `backups\` via `mysqldump.exe`)
    6. `scripts/connect-usb.bat` (cek perangkat USB ADB & jalankan `adb reverse tcp:8000 tcp:8000`)
    7. `scripts/build-apk.bat` (`flutter pub get`, `analyze`, `test`, `build apk --release`, salin ke `dist\SID-Tanjung-Baru-demo.apk`)
- **Dokumentasi Akhir & Panduan Sidang**:
  - Memfinalisasi `README.md` dengan stack terverifikasi, panduan Quick-Start, panduan Portable Setup laptop kedua (tanpa Flutter SDK), daftar skrip `scripts/`, dan tabel akun `[DATA SIMULASI]`.
  - Membuat `docs/PANDUAN_SIDANG.md` berisi daftar periksa pra-sidang, naskah demo 8–10 menit untuk seluruh 4 peran, rencana kontingensi jaringan (Plan A Hotspot LAN / Plan B USB `adb reverse` + `scrcpy` / Plan C Emulator), serta catatan sinkronisasi BAB IV & BAB V skripsi.
- **Verifikasi Akhir Pre-Merge**:
  - `scripts\backup.bat`: sukses menghasilkan cadangan SQL `48.539 byte` di `backups\`.
  - `scripts\build-apk.bat`: `flutter analyze` **0 issues**, `flutter test` **19/19 PASS**, dan `flutter build apk --release` **sukses** (`dist/SID-Tanjung-Baru-demo.apk`, `72.998.120 byte` / `69,6 MB`).
  - Backend: `php .\vendor\bin\phpunit --testdox` **42/42 tests PASS (891 assertions)** & `npm run build` **sukses** (`827ms`).
  - Audit Git: 0 file `.env`, `.apk`, `.sql`, `dist/`, `backups/`, atau berkas private storage yang terlacak.

### UI Craftsmanship Upgrade — Web Portal Admin (2026-12-10)
- **Motion & Surface System (`backend/resources/css/app.css`, `backend/resources/js/app.js`)**: menambahkan utilitas animasi GPU-accelerated (`anim-fade-up`, `anim-contour-drift`, `anim-pulse-dot`, `anim-bar-grow`, `btn-luxury-primary` sheen solid tanpa CSS gradient, `card-elevated-luxury`, `card-interactive-luxury`, serta `initCountUps()` KPI berbasis `tabular-nums` dan dukungan `prefers-reduced-motion`).
- **Halaman Login Institusi (`backend/resources/views/auth/login.blade.php`, `backend/resources/views/components/ui/input.blade.php`)**: kontur topografi SVG offline, monogram `SID` berbingkai aksen emas `#AE8546`, pill status aktif, 3 kartu fitur emerald inset, kartu login beraksen garis atas `3px`, input berikon Lucide, dan CTA primer bersheen.
- **App Shell & Dashboard Eksekutif (`backend/resources/views/layouts/admin.blade.php`, `backend/app/Services/DashboardService.php`, `backend/resources/views/admin/dashboard.blade.php`)**: perbaikan pemotongan label `Pengaduan Warga`, hapus duplikasi teks peran di topbar + avatar inisial & tanggal lokal `Asia/Jakarta`, strip fokus operasional ringkas, 4 kartu KPI interaktif dengan `data-countup`, ringkasan status surat & breakdown realisasi APBDes per bidang dari query MySQL nyata, serta penghapusan sisa teks placeholder Wave 3 pada kartu Cetak Cepat QR.
- **Verifikasi**: `npm run build` sukses (`1.22s`, Vite `v8.4.2`), audit anti-slop/CDN/ikon Lucide **CLEAN (26/26 ikon valid)**, dan PHPUnit penuh **42/42 tests PASS (891 assertions)**.

### Sinkronisasi RBAC Web & Penomoran Use Case (`UC-01` s.d. `UC-21`) (2026-12-11)
- **Penyelarasan RBAC `UC-18` (Mengelola & Disposisi Pengaduan)**: `routes/web.php`, `PengaduanService`, `PengaduanController`, dan `admin/pengaduan/show.blade.php` kini mengizinkan **baik `staf_desa` maupun `kepala_desa`** untuk melakukan disposisi ke `rt_kadus` maupun menanggapi langsung pengaduan.
- **Penyelarasan RBAC `UC-19` (Kelola Pengguna & Cetak Laporan)**: `routes/web.php`, sidebar `layouts/admin.blade.php`, `PenggunaController`, `ManageUserRequest`, `UserManagementService`, dan `admin/pengguna/index.blade.php` kini mengizinkan **baik `staf_desa` maupun `kepala_desa`** mengelola akun `staf_desa` & `rt_kadus`, dengan proteksi `403` ketat sehingga akun `kepala_desa` tidak dapat dibuat, diubah, atau dinonaktifkan (serta proteksi *self-deactivation*). `/admin/persetujuan` (`UC-20`) dan `/admin/log-aktivitas` (`UC-17`) tetap khusus `kepala_desa`.
- **Sinkronisasi Dokumentasi 21 Use Cases**: `docs/REQUIREMENTS.md` dan `docs/TESTING.md` telah disinkronkan penuh ke penomoran final `UC-01`–`UC-21` beserta pemetaan ke `BB-01`–`BB-10`.
- **Verifikasi**: `npm run build` sukses (`1.01s`, Vite `v8.4.2`) dan PHPUnit penuh **42/42 tests PASS (911 assertions)**.

### Mobile App Visual Overhaul & Rebranding ("Desa Tanjung Baru") (2026-12-16)
- **Rebranding & Ikon Launcher Kustom (`mobile/android/app/src/main/`)**: `android:label` diperbarui menjadi `"Desa Tanjung Baru"`, mengganti ikon bawaan Flutter dengan Android Adaptive Icon (`#263D2D` + vektor monogram `"TB"` berbingkai emas `#AE8546` aman di dalam zona 66dp) serta 5 PNG *fallback* anti-aliased (`mdpi`–`xxxhdpi`), disertai monogram `"TB"` di `SidMonogram` (`app_card.dart`).
- **Utility & Motion (`mobile/lib/core/`)**: menambahkan `cleanDisplayText()` & `initials()` (`formatters.dart`), animasi mikro bebas bocor timer (`FadeSlideIn`, `AnimatedProgressBar`, `ContourPatternPainter` di `app_motion.dart`), serta elevasi kertas hangat `AppCard` + dukungan bilah aksen sisi kiri `4px`.
- **Redesign Layar Utama & Audit `SafeArea` (`mobile/lib/features/`)**:
  - `SplashScreen` & `LoginScreen`: header gelap `#263D2D` bertekstur kontur vektor dengan tombol pengaturan server tunggal, kartu login elevated beraksen `3px`, dan pill ringkas `Verifikasi Keaslian Surat (Tanpa Login)`.
  - `CitizenShell`, `CitizenHomeTab`, `ProfilDesaScreen`, `CitizenServicesTab`, `RtKadusShell`, & `RtDisposisiTab`: hero terpadu `#263D2D` tanpa AppBar redundan di tab utama, 4-kolom *Quick Action Dock* melayang, kartu APBDes 2-kolom anti-potong, Misi bernomor (`01`–`03`) + grid kompas 2×2 Batas Wilayah, banner fitur Pengaduan dark-emerald, serta `SafeArea(top: false, bottom: true)` + padding bawah aman di seluruh layar gulir.
- **Verifikasi**: `flutter analyze` **0 issues**, `flutter test` **20/20 PASS** (termasuk stress-test `360×640 @ 1.2x`), dan `scripts\build-apk.bat --no-pause` menghasilkan `dist\SID-Tanjung-Baru-demo.apk` (`73.118.364 byte` / `69,7 MB`). `backend/` tidak diubah.

### Penyelarasan Skema Tabel `penduduk` -> `masyarakat` & FK `penduduk_id` -> `masyarakat_id` (2026-12-16)
- **Migrasi Non-Destruktif (`backend/database/migrations/2026_01_01_000018_rename_penduduk_table_to_masyarakat.php`)**: mengganti nama tabel `penduduk` menjadi `masyarakat` serta kolom foreign key `penduduk_id` menjadi `masyarakat_id` pada tabel `users` (`ON DELETE SET NULL`, `UNIQUE`) dan `pengajuan_surat` (`ON DELETE RESTRICT`), kompatibel pada MySQL 8.4 maupun SQLite `:memory:`. Jumlah tabel aplikasi tetap terkunci tepat **14 tabel** dengan seluruh data awal utuh (`masyarakat`: 6, `users`: 7, `pengajuan_surat`: 3).
- **Refactor Backend (`backend/`)**: menambahkan model `App\Models\Masyarakat` (dengan alias kompatibilitas `Penduduk extends Masyarakat`), memperbarui `User`, `PengajuanSurat`, `PendudukRequest`, `UserResource`, `PengajuanSuratResource`, 6 Services, 5 Controllers (Web & API), `DemoDataSeeder`, 9 Blade/PDF views, dan 4 berkas pengujian PHPUnit.
- **Penyelarasan Mobile (`mobile/`)**: memperbarui `UserModel` (`MasyarakatSummaryModel`, `masyarakat_id`, `masyarakat`), `PengajuanSuratModel` (`masyarakat_id`, `masyarakatNama`, `masyarakatNik`), `CitizenHomeTab`, dan `PengaduanFormScreen`.
- **Sinkronisasi Dokumentasi (`docs/`)**: menyelaraskan `DATABASE.md`, `API_CONTRACT.md`, `TESTING.md`, `PANDUAN_SIDANG.md`, `REQUIREMENTS.md`, `USER_FLOW.md`, dan `PROGRESS.md`.
- **Verifikasi**: `php artisan migrate` (MySQL `sid_tanjung_baru`, Batch 5 Ran), `php .\vendor\bin\phpunit --testdox` **42/42 tests PASS (911 assertions)**, `npm run build` **0 error (`1.05s`)**, `flutter analyze` **0 issues**, dan `flutter test` **20/20 PASS**.
- **Sinkronisasi Branch `develop` & Penambahan Uji `/admin/penduduk` (2026-12-16)**: menyelaraskan `develop` (sebelumnya tertinggal di `62eb651` sebelum refactor `masyarakat`, sehingga memicu `SQLSTATE[42S02]` pada `Penduduk::count()` terhadap MySQL `sid_tanjung_baru`) melalui fast-forward ke `main` (`0217724`), mengganti sisa eager-load `'penduduk'` → `'masyarakat'` di `SuratService.php:654`, menambahkan uji fitur pencarian/filter/paginasi & validasi form `/admin/penduduk` pada `Wave3AdministrationTest`, membersihkan cache (`optimize:clear`), memverifikasi `Penduduk::count() === Masyarakat::count() === 6` pada MySQL `sid_tanjung_baru`, dan memverifikasi **43/43 tests PASS (956 assertions)**.
- **Penguatan Login Mobile & Input Keyboard Android (2026-12-17)**: memperketat normalisasi input pada `LoginApiRequest`, `AuthApiController::login` (`TRIM(LOWER(email))`, sanitasi spasi sisipan/NBSP/zero-width, fallback lookup `masyarakat.nik`, dan toleransi spasi tepi pada `password` akibat auto-space keyboard/clipboard Android), `AppServiceProvider` (`api-auth`), `AppTextField` (nonaktifkan `autocorrect`/`enableSuggestions` dan gunakan `TextInputType.visiblePassword` pada input sandi/email), serta `AuthProvider.login()`. Diverifikasi via `optimize:clear`, PHPUnit **44/44 tests PASS (979 assertions)**, `flutter analyze` **0 issues**, dan `flutter test` **20/20 PASS**.
- **Penyelarasan e-KTP Data Penduduk & Diagram 27 Use Cases (`UC-01`–`UC-27`) (2026-12-20)**:
  - Menambahkan migrasi aditif non-destruktif `2026_01_01_000019_add_ektp_fields_to_masyarakat_table.php` (`kel_desa` default `'Tanjung Baru'`, `kewarganegaraan` default `'WNI'`) dan `2026_01_01_000020_add_quick_print_audit_columns_to_pengajuan_surat_table.php` (`dicetak_pada`, `dicetak_oleh`, `jumlah_cetak`).
  - Menyelaraskan form tambah/ubah (`/admin/penduduk/tambah`, `/admin/penduduk/{id}/ubah`), halaman detail (`/admin/penduduk/{id}`), template PDF `surat-resmi.blade.php`, dan `DemoDataSeeder` ke urutan e-KTP Indonesia (tanpa mengganti nama kolom DB `nama_lengkap`).
  - Melengkapi akses read-only Kepala Desa untuk **UC-21** (`/admin/penduduk`, `/admin/penduduk/{id}`), **UC-22** (`/admin/jenis-surat`), **UC-23** (`/admin/surat/hasil-verifikasi`), **UC-24** (`/admin/surat/hasil-cetak-qr`), dan **UC-25** (`/admin/informasi-publik`, `/admin/informasi-publik/{id}`, `?tab=profil`), serta memperjelas alur **UC-14** → **UC-27** untuk Staf Desa.
  - Diverifikasi melalui `optimize:clear`, `npm run build` (`0 error`), dan PHPUnit penuh **48/48 tests PASS (1.084 assertions)**.

---

## Status Akhir Proyek
- **Seluruh 8 Wave (Wave 0 s.d. Wave 8) SELESAI** dan terverifikasi siap merge dari branch `develop` ke `main` serta siap untuk demo sidang skripsi.
