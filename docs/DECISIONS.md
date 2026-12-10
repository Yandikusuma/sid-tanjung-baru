# DECISIONS.md — Log Keputusan Arsitektur, Akademik, Desain & Portabilitas

Dokumen ini merangkum seluruh keputusan terkunci dari **Phase 01 hingga Phase 06** yang tidak boleh diubah secara sepihak selama implementasi Wave 1 sampai Wave 8.

---

## Phase 01 — Ruang Lingkup Akademik, Instansi & 4 Role Sistem
- **Keputusan 1.1 (Konteks Skripsi)**: Sistem dibangun untuk **Desa Tanjung Baru, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi** sebagai proyek Skripsi S1 Teknik Informatika **UNAMA Jambi**.
- **Keputusan 1.2 (Terkunci 4 Role)**: Sistem hanya memiliki 4 role: `masyarakat` (mobile), `rt_kadus` (mobile), `staf_desa` (web), dan `kepala_desa` (web). Tidak ada role tambahan agar batasan RBAC tegas dan sesuai struktur pemerintahan desa.
- **Keputusan 1.3 (1 APK, 2 Adaptive Shells)**: Aplikasi mobile dikemas sebagai satu APK Flutter yang secara otomatis merender Shell Masyarakat atau Shell RT/Kepala Dusun berdasarkan `user.role` saat login.

---

## Phase 02 — Arsitektur Terpusat, Stack Terverifikasi & 14 Tabel Database
- **Keputusan 2.1 (Centralized Laravel Backend)**: Seluruh logika bisnis diletakkan pada `backend/app/Services/` dan dibagikan oleh Web Controllers (Blade + Session + CSRF) serta API Controllers (`/api/v1/*` + Sanctum Bearer Token).
- **Keputusan 2.2 (Stack Laragon & Flutter Terverifikasi)**: Memanfaatkan lingkungan yang telah terpasang: Laragon PHP **8.3.37** (`gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`), Composer **2.7.7**, Node **v22.18.0**, MySQL/phpMyAdmin, Flutter **3.50.2** / Dart **3.14.2**, Android SDK **36.0.0**, Emulator `Medium_Phone_API_37.0`.
- **Keputusan 2.3 (Kunci 14 Tabel MySQL)**: Skema database terkunci tepat pada 14 tabel (`docs/DATABASE.md`). Tidak ada tabel ringkasan/rekap redundan; driver session/cache/queue memakai `file`/`sync` agar skema MySQL tetap bersih. Aplikasi Flutter dilarang terhubung langsung ke MySQL.

---

## Phase 03 — State Machine Ketat, 7 Jenis Surat & Alur Disposisi
- **Keputusan 3.1 (7 Jenis Surat Dinamis Awal)**: `SKD`, `SKU`, `SKTM`, `SKBM`, `SPKK`, `SKL`, `SKM` disimpan secara dinamis pada tabel `jenis_surat` dengan skema form & syarat lampiran JSON agar mudah dikembangkan di masa depan.
- **Keputusan 3.2 (State Machine Terkunci)**:
  - Akun: `menunggu` -> `aktif` <-> `nonaktif`.
  - Surat: `menunggu_verifikasi` -> `perlu_perbaikan` (wajib `catatan_staf`) -> `menunggu_verifikasi` ATAU `menunggu_persetujuan` -> `disetujui` (otomatis menerbitkan `nomor_surat`, `qr_token` UUID v4, `kode_cetak` 6 karakter, & PDF privat) / `ditolak` (wajib `catatan_kades`).
  - Pengaduan: `baru` -> `didisposisikan` (`ditugaskan_ke` `rt_kadus`) -> `diproses` -> `selesai` (wajib foto bukti) ATAU penanganan langsung staf -> `diproses`/`selesai`/`ditolak`.
- **Keputusan 3.3 (20 Use Cases)**: Seluruh kebutuhan fungsional dikunci dalam `UC-01` hingga `UC-20` dan dipetakan ke matriks pengujian Black Box `BB-01` hingga `BB-10`.

---

## Phase 04 — Sistem Desain "Premium Natural x Modern Fresh"
- **Keputusan 4.1 (Identitas Visual Konsisten)**: Menggunakan palet hangat-alami (`#263D2D`, `#1D3023`, `#657B51`, `#83A65D`, `#AE8546`, `#D98B48`, `#938572`, `#F6F3EB`, `#FFFDF7`, `#EFECE3`, `#DED9CB`, `#222A23`, `#6D7065`) dan badge semantik lembut.
- **Keputusan 4.2 (Kontras & Aksesibilitas)**: Teks di atas `#83A65D` (Fresh) **wajib** `#222A23` (dilarang warna putih).
- **Keputusan 4.3 (Anti-Klise & Anti-AI Generik)**: Dilarang menggunakan gradien berlebihan, glassmorphism, neon, emoji sebagai ikon, ilustrasi literal sawit/daun, logo desa palsu, maupun angka statistik dashboard palsu. Wajib 4 status UI (Loading, Empty, Error, Success).

---

## Phase 05 — Portabilitas Demo Lokal & Kesiapan 100% Offline
- **Keputusan 5.1 (QR Portabel & Cetak Cepat)**: Payload QR dikunci pada format `SIDTB:{qr_token}` (UUID v4) didampingi `kode_cetak` 6 karakter untuk fitur Cetak Cepat loket desa. Alamat IP lokal tidak pernah di-hardcode di dalam QR Code.
- **Keputusan 5.2 (Tanpa `imagick`)**: Render QR untuk PDF (DomPDF) dan Web wajib menggunakan **SVG** atau **PHP GD** agar 100% berjalan di Laragon PHP 8.3 standar Windows.
- **Keputusan 5.3 (Aset & Notifikasi Offline)**: Font `Plus Jakarta Sans` dan `Lucide Icons` dibundel lokal (tanpa CDN). Notifikasi mobile memakai tabel `notifikasi` + periodic API polling + `flutter_local_notifications` sehingga tidak bergantung pada Firebase/internet saat sidang.
- **Keputusan 5.4 (Configurable Server URL)**: Aplikasi mobile menyediakan pengaturan `base_url` dinamis (`10.0.2.2:8000` untuk emulator, `127.0.0.1:8000` untuk `scrcpy` + `adb reverse`, atau IP LAN).

---

## Phase 06 — Keamanan Storage Privat, Masking & Data Simulasi
- **Keputusan 6.1 (Private File Storage)**: Seluruh lampiran KTP/KK, PDF surat, foto pengaduan, dan foto bukti lapangan disimpan di `backend/storage/app/private/` dengan streaming terautentikasi berbasis Policy/Role dan batas upload maksimal 5 MB.
- **Keputusan 6.2 (Masking Verifikasi Publik)**: Verifikasi keaslian QR publik hanya menampilkan status sah, metadata surat, dan nama/NIK termasking (`1505********0001`).
- **Keputusan 6.3 (Data Simulasi & Keselamatan DB)**: Seluruh data seed demo dilabeli `[DATA SIMULASI]`, dilarang memasukkan NIK asli atau rahasia ke Git, dan dilarang menjalankan perintah DB destruktif tanpa persetujuan eksplisit.
