# TESTING.md — Strategi Pengujian, Matriks Black Box (BB-01 – BB-10) & Audit Keamanan

Dokumen ini mencatat strategi pengujian otomatis (Unit/Feature/Widget), hasil verifikasi fungsional Black Box (`BB-01`–`BB-10`), audit keamanan Wave 7, serta daftar periksa uji langsung persiapan demo sidang skripsi **SID Tanjung Baru**.

---

## 1. Ringkasan Pengujian Otomatis Terverifikasi (Wave 7 — 2026-12-10)

### A. Backend Laravel (`PHP 8.3.37` / `PHPUnit 12.5.48`)
- Perintah: `php .\vendor\bin\phpunit --testdox` (basis data pengujian terisolasi `sqlite :memory:`).
- Hasil: **42 / 42 tests PASS (911 assertions, 0 failures)** mencakup:
  - `DatabaseFoundationTest` (3 tests): kunci 14 tabel MySQL, idempotensi seeder, relasi model & timestamps.
  - `WebAuthAndRbacTest` (8 tests): autentikasi Web Session + CSRF, rate limiting 5 percobaan, isolasi role Web vs Mobile, RBAC `staf_desa` vs `kepala_desa`, profil & logout.
  - `Wave3AdministrationTest` (7 tests): CRUD Penduduk, verifikasi akun warga, Master Jenis Surat, siklus surat + PDF + QR SVG, private streaming, Cetak Cepat QR, & verifikasi publik.
  - `Wave4OperationsTest` (7 tests): disposisi & tanggapan langsung pengaduan, Informasi Publik & Profil Desa, APBDes, 3 kategori laporan PDF, Manajemen Pengguna, & Log Aktivitas.
  - `Wave5ApiTest` (8 tests): seluruh REST API `/api/v1/*` dengan Sanctum Bearer token, envelope JSON, owner/assigned check, & polling notifikasi.
  - `Wave7EndToEndAndSecurityTest` (7 tests, 177 assertions): integrasi lintas platform Web + Mobile untuk `BB-01`–`BB-10` serta audit penolakan upload berbahaya, isolasi sampul draf, dan error hygiene.
  - `ExampleTest` (Unit & Feature, 2 tests).
- Build Aset Web: `npm run build` (**Vite v8.4.2**, sukses dalam `1.36s`, 0 error, 100% font & ikon lokal).

### B. Aplikasi Mobile Flutter (`Flutter 3.50.2` / `Dart 3.14.2`)
- `flutter analyze`: **No issues found!** (`0 error`, `0 warning`, `0 info`).
- `flutter test --reporter expanded`: **19 / 19 tests PASS** mencakup:
  - `wave6a_foundation_test.dart` (6 tests): normalisasi & persistensi URL `ServerConfigService`, mapping `AppStatusBadge`, layout `LoginScreen` pada `360×640`, serta routing `CitizenShell` & `RtKadusShell`.
  - `wave6b_modules_test.dart` (7 tests): rewrite URL media lokal, parsing 5 model API Resource Wave 5, `SuratQrFastPrintScreen` tanpa overflow di `360×640`, `ApbdesScreen` Rupiah & kontras `#222A23` di atas `#83A65D`, validasi `RtFollowUpScreen`, serta polling inkremental `NotificationProvider`.
  - `wave7_ui_audit_test.dart` (6 tests): stress-test responsivitas layar ringkas `360×640` dengan `TextScaler.linear(1.2)` pada `CitizenHomeTab`, `SuratDetailScreen`, `PengaduanDetailScreen`, `RtDisposisiTab`, `NotificationsScreen`, dan simulasi state offline/error + tombol `Coba Lagi`.
- Build Debug APK Android: `flutter build apk --debug` (**sukses**, `mobile/build/app/outputs/flutter-apk/app-debug.apk`).

---

## 2. Matriks Black Box Testing (`BB-01` s.d. `BB-10`) & Pemetaan Use Case (`UC-01`–`UC-21`)

| ID | Modul / Skenario Pengujian | Cakupan Use Case | Aktor & Platform | Referensi Uji Otomatis | Hasil Aktual Terverifikasi | Status |
|---|---|---|---|---|---|---|
| `BB-01` | Registrasi Warga & Aktivasi Akun | `UC-01`, `UC-12` | `masyarakat` (Mobile), `staf_desa` (Web) | `Wave7EndToEndAndSecurityTest::test_bb01_...` | Pendaftaran via `POST /api/v1/auth/register` membuat akun `menunggu` (injeksi `role`/`status_akun` diabaikan), login sebelum aktif ditolak `403`; setelah aktivasi Staf di Web, login via NIK 16 digit sukses `200`, notifikasi aktivasi & `log_aktivitas` (`akun.diaktifkan`) tercatat. | **Lulus (Otomatis)** |
| `BB-02` | Autentikasi Multi-Role, Profil, Logout & RBAC 4 Peran | `UC-02`, `UC-03`, `UC-17`, `UC-19`, `UC-21` | Semua 4 Role (Web & Mobile) | `Wave7EndToEndAndSecurityTest::test_bb02_...`, `WebAuthAndRbacTest`, `wave6a_foundation_test.dart` | Login Email & NIK aktif bekerja di Mobile (`masyarakat`/`rt_kadus`); `staf_desa`/`kepala_desa` ditolak `403` di Mobile; warga & RT/Kadus ditolak di Web; Staf mendapat `403` di rute khusus Kades (`/admin/persetujuan` `UC-20` & `/admin/log-aktivitas` `UC-17`) serta ditolak `403` saat mencoba mengubah/menonaktifkan akun `kepala_desa` di `/admin/pengguna`; Kades mendapat `403` di mutasi `UC-12`/`UC-13`/`UC-15`/`UC-16`; logout (`UC-21`) & penonaktifan akun mencabut token Sanctum (`401`). | **Lulus (Otomatis)** |
| `BB-03` | Informasi Publik & Transparansi APBDes | `UC-04`, `UC-05`, `UC-15`, `UC-16` | `staf_desa` (Web), `masyarakat` (Mobile) | `Wave7EndToEndAndSecurityTest::test_bb03_...`, `wave6b_modules_test.dart` | Artikel & pos APBDes `draft` dikecualikan dari daftar API, slug `draft` mengembalikan `404`, sampul `draft` ditolak `404` untuk publik (hanya bisa dipratinjau admin), sampul `terbit` tampil `200`, dan persentase realisasi APBDes akurat (`75%` pada uji TA 2027). | **Lulus (Otomatis)** |
| `BB-04` | Pengajuan Surat, Verifikasi Staf, Perbaikan & Kirim Ulang | `UC-06`, `UC-07`, `UC-13`, `UC-14` | `masyarakat` (Mobile), `staf_desa` (Web) | `Wave7EndToEndAndSecurityTest::test_bb04_bb05_bb06_...` | Lampiran tersimpan di private storage; pengembalian perbaikan tanpa `catatan_staf` gagal validasi; pengembalian dengan catatan berpindah ke `perlu_perbaikan`; perbaikan oleh warga lain ditolak `403`; perbaikan pemilik mengembalikan status ke `menunggu_verifikasi` lalu diteruskan Staf ke `menunggu_persetujuan`. | **Lulus (Otomatis)** |
| `BB-05` | Pratinjau Draf, Persetujuan Kades, Unduh PDF & Cetak Cepat QR | `UC-07`, `UC-14`, `UC-20` | `kepala_desa` & `staf_desa` (Web), `masyarakat` (Mobile) | `Wave7EndToEndAndSecurityTest::test_bb04_bb05_bb06_...`, `wave6b_modules_test.dart` | Draf PDF Kades menghasilkan `application/pdf`; persetujuan Kades (`UC-20`) otomatis menerbitkan `nomor_surat`, `qr_token` UUID v4, `kode_cetak` (`TB-XXXXXX`), payload portabel `SIDTB:{qr_token}` (tanpa IP lokal), dan PDF privat dapat diunduh pemilik (warga lain `403`); loket Cetak Cepat (`UC-14`) menemukan surat via QR maupun `kode_cetak` dan menaikkan `dicetak_count`. | **Lulus (Otomatis)** |
| `BB-06` | Verifikasi Keaslian Dokumen Publik QR | `UC-09` | Publik (Web `/verifikasi` & API `/api/v1/verifikasi-dokumen/{kode}`) | `Wave7EndToEndAndSecurityTest::test_bb04_bb05_bb06_...` | Verifikasi via `SIDTB:{qr_token}` dan `kode_cetak` mengembalikan status sah dengan `nik_masked` (`1505********0003`) & nama disamarkan (raw NIK 16 digit dipastikan tidak bocor); kode palsu (`TB-ZZZZZZ`) mengembalikan `valid: false`. | **Lulus (Otomatis)** |
| `BB-07` | Pengaduan Warga, Disposisi Perangkat Desa & Tindak Lanjut RT/Kadus | `UC-08`, `UC-11`, `UC-18` | `masyarakat` (Mobile), `staf_desa` & `kepala_desa` (Web), `rt_kadus` (Mobile) | `Wave7EndToEndAndSecurityTest::test_bb07_bb08_...`, `Wave4OperationsTest`, `wave6b_modules_test.dart` | Pengaduan + foto awal tersimpan privat; baik Staf Desa maupun Kepala Desa (`UC-18`) dapat mendisposisikan ke `kadus1`; `kadus2` ditolak `403`; `selesai` tanpa foto bukti ditolak `422`; penyelesaian dengan foto bukti dapat dilihat pelapor & Web Admin sementara warga lain ditolak `403`. | **Lulus (Otomatis)** |
| `BB-08` | Penanganan Langsung Pengaduan oleh Staf Desa & Kepala Desa | `UC-08`, `UC-18` | `staf_desa` & `kepala_desa` (Web), `masyarakat` (Mobile) | `Wave7EndToEndAndSecurityTest::test_bb07_bb08_...`, `Wave4OperationsTest` | Baik Staf Desa maupun Kepala Desa dapat menanggapi & menyelesaikan pengaduan langsung tanpa disposisi (`UC-18`); status akhir tersimpan akurat disertai catatan tanggapan resmi dan notifikasi kepada pelapor. | **Lulus (Otomatis)** |
| `BB-09` | Notifikasi Lokal & Incremental Polling (`?after_id=`) | `UC-10` | `masyarakat` & `rt_kadus` (Mobile) | `Wave7EndToEndAndSecurityTest::test_bb09_bb10_...`, `wave6b_modules_test.dart` | Polling `?after_id=` hanya mengembalikan notifikasi yang lebih baru; seeding awal pada `NotificationProvider` tidak memicu spam banner historis dan hanya menampilkan heads-up untuk notifikasi baru; tandai dibaca lintas pengguna ditolak `403`. | **Lulus (Otomatis)** |
| `BB-10` | Kelola Pengguna Petugas, Laporan Rekapitulasi PDF 3 Kategori & Audit Trail | `UC-17`, `UC-19` | `staf_desa` & `kepala_desa` (Web) | `Wave7EndToEndAndSecurityTest::test_bb09_bb10_...`, `Wave4OperationsTest` | Baik Staf Desa maupun Kepala Desa dapat mengelola akun petugas `staf_desa`/`rt_kadus` (akun `kepala_desa` terlindungi `403`) dan mengekspor PDF valid (`application/pdf`) untuk kategori `surat`, `pengaduan`, dan `anggaran`; Kepala Desa memantau rekam jejak lengkap di `/admin/log-aktivitas` (termasuk aktivitas `laporan.*` dan `pengguna.*`). | **Lulus (Otomatis)** |

---

## 3. Ringkasan Audit Keamanan & Polish UI/UX (Wave 7)

### A. Kontrol Keamanan Terverifikasi
1. **Isolasi Private Storage & Media**: Seluruh lampiran surat, PDF surat resmi, foto awal pengaduan, dan foto bukti tindak lanjut tersimpan di `backend/storage/app/private/`. Direktori `backend/public/` terverifikasi hanya berisi aset Vite build (`app.css`, `app.js`, font `.woff/.woff2`) tanpa symlink maupun berkas sensitif.
2. **Validasi Upload Ketat**: File berbahaya (`.php`, `.exe`, `.html`) dan berkas > 5 MB ditolak (`422` pada API / error sesi pada Web) melalui validasi `mimes` + `mimetypes` + `max:5120`.
3. **Proteksi IDOR & RBAC**: Seluruh endpoint sumber daya privat (detail/perbaikan/PDF/lampiran surat, detail/foto pengaduan, disposisi RT/Kadus, tandai baca notifikasi) mengembalikan `403` untuk pengguna tak berwenang.
4. **Kebersihan Data & Error Hygiene**: `password`/`remember_token` tidak pernah terekspos pada respons JSON; injeksi mass-assignment `role`/`status_akun` pada registrasi diabaikan; NIK pada verifikasi QR publik selalu termasking; endpoint `/api/*` saat `APP_DEBUG=false` selalu mengembalikan JSON standar tanpa HTML maupun stack trace.
5. **Rate Limiting & Secret Hygiene**: Rate limiter aktif pada login Web (5/menit), `api-auth` (5/menit), `api-verify` (30/menit), `api-general` (60/menit), serta `/verifikasi` (30/menit). Tidak ada `.env`, keystore, dump `.sql`, `.apk`, maupun berkas privat yang tercatat di Git.

### B. Temuan Audit Wave 7 yang Langsung Diperbaiki
1. **[Keamanan — Backend] Proteksi Sampul Artikel Draft (`InformasiPublikController::streamCover`)**: Rute `/media/informasi/{informasi}` kini memeriksa status `terbit`; gambar sampul artikel berstatus `draft`/`arsip` mengembalikan `404` untuk publik/warga dan hanya dapat dipratinjau oleh `staf_desa`/`kepala_desa` dengan header `Cache-Control: private, no-store`.
2. **[UI Polish — Mobile] Anti-Overflow Badge (`AppStatusBadge`)**: Teks label di dalam `AppStatusBadge` kini dibungkus `Flexible` dengan `TextOverflow.ellipsis` sehingga label panjang (*Menunggu Verifikasi*, *Akun Terverifikasi*) bebas `RenderFlex` overflow pada layar `360×640` dengan skala font aksesibilitas `1.2x`.
3. **[UI Polish — Mobile] Ink Splash `ListTile` (`SuratDetailScreen`)**: Pembungkus lampiran diubah dari `Container` berwarna ke `Material` agar efek sentuh terlihat bersih dan mematuhi aturan `material_ui` Flutter `3.50.2`.
4. **[UI Polish — Mobile] Header Responsif (`NotificationsScreen`)**: Baris judul + tombol *"Tandai Semua Dibaca"* diubah menjadi `Wrap` agar tidak menyempit pada layar kecil berskala font `1.2x`.

---

## 4. Daftar Periksa Uji Langsung Emulator / Perangkat Fisik (Persiapan Sidang)

Gunakan daftar singkat ini saat gladi demo sidang dengan Laragon + Android Emulator (`Medium_Phone_API_37.0`) atau ponsel fisik (`scrcpy` + `adb reverse tcp:8000 tcp:8000`):

- [ ] Jalankan MySQL Laragon & `php artisan serve --host=0.0.0.0 --port=8000` di `backend/`.
- [ ] Buka aplikasi Android -> ketuk ikon Server di pojok kanan atas Login -> pilih preset (`10.0.2.2:8000` atau `127.0.0.1:8000`) -> tekan **Tes Koneksi Server** hingga tampil hijau (`Server Terhubung`).
- [ ] Uji cepat alur **Warga -> Staf -> Kades -> PDF & QR Cetak Cepat** menggunakan `warga1@tanjungbaru.test`, `staf@tanjungbaru.test`, dan `kades@tanjungbaru.test`.
- [ ] Uji cepat alur **Pengaduan -> Disposisi Staf -> Tindak Lanjut & Foto Bukti Kadus I** menggunakan `warga1@tanjungbaru.test`, `staf@tanjungbaru.test`, dan `kadus1@tanjungbaru.test`, serta pastikan banner notifikasi lokal heads-up muncul otomatis dalam ±8 detik.
- [ ] Uji **Verifikasi QR Dokumen** dari layar Login tanpa login dengan memindai QR surat atau mengetik kode cetak `TB-XXXXXX`.

---

## 5. Akun Demo Lokal (`[DATA SIMULASI]`)

> **Peringatan**: Seluruh akun dan NIK di bawah ini adalah **data sintetis khusus pengujian lokal & demo sidang skripsi (`[DATA SIMULASI]`)** dari `DemoDataSeeder`, bukan kredensial produksi maupun data kependudukan asli.

Kata sandi demo lokal untuk seluruh akun simulasi: `Simulasi123!`

| Role | Email Login | NIK Sintetis | Wilayah / Catatan | Status Akun |
|---|---|---|---|---|
| `kepala_desa` | `kades@tanjungbaru.test` | — | Kepala Desa (Web Portal Admin) | `aktif` |
| `staf_desa` | `staf@tanjungbaru.test` | — | Staf / Operator Desa (Web Portal Admin) | `aktif` |
| `rt_kadus` | `kadus1@tanjungbaru.test` | `1505000000000001` | Dusun I / RT 001 (Mobile Shell RT/Kadus) | `aktif` |
| `rt_kadus` | `kadus2@tanjungbaru.test` | `1505000000000002` | Dusun II / RT 003 (Mobile Shell RT/Kadus) | `aktif` |
| `masyarakat` | `warga1@tanjungbaru.test` | `1505000000000003` | Dusun I / RT 001 (Mobile Shell Masyarakat) | `aktif` |
| `masyarakat` | `warga2@tanjungbaru.test` | `1505000000000004` | Dusun II / RT 003 (Mobile Shell Masyarakat) | `aktif` |
| `masyarakat` | `wargabaru@tanjungbaru.test` | `1505000000000005` | Dusun I / RT 002 (Uji verifikasi akun `menunggu`) | `menunggu` |

*NIK sintetis tambahan pada master `masyarakat` yang belum memiliki akun (untuk uji registrasi baru `UC-01` / `BB-01`): `1505000000000006` (`Dewi Lestari [DATA SIMULASI]`, Dusun II / RT 004).*
