# BLUEPRINT.md — Arsitektur & Stack Sistem SID Tanjung Baru

Dokumen ini menetapkan arsitektur terpusat, stack teknologi terverifikasi, serta pemetaan modul Web dan Mobile untuk **Sistem Informasi Desa Terintegrasi — Desa Tanjung Baru** (Kec. Bahar Selatan, Kab. Muaro Jambi).

---

## 1. Stack Teknologi Terverifikasi

Seluruh implementasi harus kompatibel penuh dengan lingkungan lokal yang sudah terverifikasi:

| Lapisan | Teknologi & Versi Terverifikasi | Detail Konfigurasi & Catatan |
|---|---|---|
| Local Stack | Laragon (Windows) | Web server lokal, MySQL, dan phpMyAdmin |
| Runtime PHP | **PHP 8.3.37** | Ekstensi aktif: `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`. **Tanpa `imagick`**. |
| PHP Package Manager | **Composer 2.7.7** | Manajemen paket Laravel |
| Frontend Build | **Node.js v22.18.0** + Vite + Tailwind CSS | Kompilasi aset CSS/JS lokal untuk Web Portal |
| Backend Framework | **Laravel 13.46.0** (`^13.17`, PHP 8.3.37) | Monolit terpusat: Web Portal (Blade + Session + CSRF) & REST API (`/api/v1/*` + Sanctum `v4.5.0`) |
| PDF & QR Generator | **DomPDF `v3.1.2`** + **`chillerlan/php-qrcode 6.0.1`** (SVG/GD) | Menghasilkan PDF surat ke `storage/app/private/surat_pdf/` dan QR portabel `SIDTB:{qr_token}` tanpa `imagick` |
| Database | **MySQL** (kelola via **phpMyAdmin**) | Terkunci tepat **14 tabel** (`docs/DATABASE.md`), tanpa tabel ringkasan redundan |
| Mobile Framework | **Flutter 3.50.2** / **Dart 3.14.2** | **1 APK tunggal** dengan **2 adaptive shells** (`masyarakat` & `rt_kadus`) |
| Android Toolchain | **Android SDK 36.0.0** | Target emulator terverifikasi: `Medium_Phone_API_37.0` (mendukung juga perangkat fisik via `scrcpy` + `adb reverse` / LAN) |
| Aset UI Lokal | **Plus Jakarta Sans** & **Lucide Icons** | Dibundel lokal di Web & Mobile untuk jaminan tampilan 100% offline |
| Notifikasi | Tabel `notifikasi` + API Polling + `flutter_local_notifications` | Heads-up notification lokal tanpa ketergantungan wajib Firebase/internet |

---

## 2. Arsitektur Terpusat (Centralized Service-Oriented Monolith)

```text
+-----------------------------------+      +-----------------------------------------+
|   Web Portal Admin (Browser)      |      |   Mobile App Android (1 APK Flutter)    |
|   - Staf Desa (staf_desa)         |      |   - Shell Masyarakat (masyarakat)       |
|   - Kepala Desa (kepala_desa)     |      |   - Shell RT/Kadus (rt_kadus)           |
|   Laravel Blade + Tailwind + Vite |      |   Configurable Local Base URL + Polling |
+-----------------+-----------------+      +--------------------+--------------------+
                  | Session + CSRF                              | HTTPS/HTTP JSON
                  |                                             | Sanctum Bearer Token (/api/v1/*)
                  v                                             v
+------------------------------------------------------------------------------------+
|                          Laravel Backend (backend/)                                |
|  +-----------------------------+         +--------------------------------------+  |
|  | Web Controllers             |         | API Controllers (/api/v1/*)          |  |
|  | (Blade Views & Form Action) |         | (JSON Envelope & Stream Responses)   |  |
|  +--------------+--------------+         +-------------------+------------------+  |
|                 |                                            |                     |
|                 +--------------------+-----------------------+                     |
|                                      v                                             |
|                 +--------------------------------------------+                     |
|                 |  Single Source of Business Logic           |                     |
|                 |  backend/app/Services/                     |                     |
|                 |  - AuthService       - SuratService        |                     |
|                 |  - PengaduanService  - PdfQrService        |                     |
|                 |  - PendudukService   - InformasiService    |                     |
|                 |  - AnggaranService   - NotifikasiService   |                     |
|                 |  - AuditLogService   - DashboardService    |                     |
|                 +---------+------------------------+---------+                     |
+---------------------------|------------------------|-------------------------------+
                            v                        v
             +-----------------------------+  +--------------------------------------+
             | MySQL Database (14 Tabel)   |  | Private File Storage                 |
             | (Tanpa akses langsung dari  |  | backend/storage/app/private/         |
             |  aplikasi Flutter)          |  | - lampiran_surat/  - surat_pdf/      |
             +-----------------------------+  | - pengaduan_bukti/                   |
                                              +--------------------------------------+
```

### Prinsip Arsitektur Kunci
1. **Single Source of Business Logic**: Seluruh validasi status, penomoran surat, pembuatan `qr_token` & `kode_cetak`, render PDF, disposisi, notifikasi, dan pencatatan `log_aktivitas` berada di `backend/app/Services/`. Web Controller dan API Controller hanya bertindak sebagai adapter input/output.
2. **Pemisahan Keamanan Storage**: Lampiran KTP/KK, PDF surat terbit, dan foto pengaduan/bukti disimpan di `backend/storage/app/private/` dan hanya dapat diakses melalui endpoint terautentikasi dengan pemeriksaan kepemilikan/role.
3. **Portabilitas QR & Demo Lokal**: QR Code menanamkan string portabel `SIDTB:{qr_token}` (UUID v4) + kode manual 6 karakter (`kode_cetak`), tidak pernah meng-hardcode IP lokal sementara.

---

## 3. Modul Web Portal Admin (`staf_desa` & `kepala_desa`)

Web Portal menggunakan desain `Premium Natural x Modern Fresh` dengan navigasi sidebar bersih yang menyesuaikan hak akses role:

### A. Modul Staf Desa (`staf_desa`)
1. **Dashboard Operasional**: Ringkasan antrean verifikasi akun, surat menunggu verifikasi, pengaduan baru/berjalan, serta aktivitas terbaru (seluruh angka dari query DB nyata).
2. **Data Master Penduduk**: CRUD data penduduk (NIK, No. KK, biodata, RT/RW/Dusun, status penduduk) dengan pencarian dan filter wilayah.
3. **Verifikasi & Manajemen Akun**: Verifikasi registrasi akun warga (`menunggu` -> `aktif` <-> `nonaktif`), pencocokan NIK dengan master penduduk, serta manajemen akun `rt_kadus` (termasuk penetapan `wilayah_rt` & `wilayah_dusun`).
4. **Manajemen Jenis Surat Dinamis**: Konfigurasi 7 jenis surat awal (`SKD`, `SKU`, `SKTM`, `SKBM`, `SPKK`, `SKL`, `SKM`) beserta format nomor, skema form, dan daftar syarat lampiran.
5. **Verifikasi Pengajuan Surat**: Pemeriksaan berkas & lampiran privat; aksi `Minta Perbaikan` (wajib `catatan_staf`) atau `Teruskan ke Kepala Desa` (`menunggu_persetujuan`).
6. **Cetak Cepat Kantor Desa (Fast-Print QR)**: Pencarian cepat menggunakan pemindai QR `SIDTB:{qr_token}` atau input `kode_cetak` 6 karakter untuk melihat pratinjau dan mencetak surat warga yang sudah `disetujui` langsung di loket desa.
7. **Pengelolaan & Disposisi Pengaduan**: Tinjau pengaduan warga, disposisikan ke `rt_kadus` sesuai wilayah (`didisposisikan`), atau tangani langsung oleh staf (`diproses` / `selesai` / `ditolak`).
8. **Profil Desa & Informasi Publik**: Pengelolaan identitas desa, visi/misi, jam layanan, berita, pengumuman, dan agenda desa.
9. **Transparansi APBDes**: CRUD rincian pendapatan, belanja, dan pembiayaan desa per tahun anggaran beserta nilai realisasi.
10. **Rekap Laporan & Log Aktivitas**: Filter laporan persuratan/pengaduan per periode dan audit jejak aktivitas sistem.

### B. Modul Kepala Desa (`kepala_desa`)
1. **Dashboard Eksekutif**: Ringkasan kinerja layanan surat, antrean persetujuan surat, progres penyelesaian pengaduan per status, dan ringkasan serapan APBDes dari query DB nyata.
2. **Persetujuan Akhir Surat**: Meninjau pengajuan berstatus `menunggu_persetujuan` beserta berkas & riwayat verifikasi staf; aksi:
   - **Setujui (`disetujui`)**: Memicu penerbitan otomatis `nomor_surat`, `qr_token` (UUID v4), `kode_cetak` (6 karakter), dan render file PDF ke private storage.
   - **Tolak (`ditolak`)**: Wajib mengisi `catatan_kades`.
3. **Pemantauan Pengaduan & Disposisi**: Memantau status tindak lanjut staf dan RT/Kepala Dusun beserta foto bukti penyelesaian.
4. **Pemantauan APBDes & Profil Desa**: Tinjauan transparansi anggaran dan profil instansi.
5. **Rekap Laporan Eksekutif & Log Aktivitas**: Laporan pelayanan berkala siap cetak dan pemantauan `log_aktivitas`.

---

## 4. Modul Aplikasi Mobile Android (1 APK, 2 Adaptive Shells)

Satu berkas APK Flutter melayani dua role mobile. Setelah login melalui `/api/v1/auth/login`, aplikasi memeriksa `user.role` dan merender shell navigasi yang sesuai:

### A. Shell Masyarakat (`masyarakat`)
- **Beranda**: Ringkasan status surat & pengaduan terakhir milik pengguna, akses cepat layanan, serta berita/pengumuman terbaru desa.
- **Layanan Surat**: Katalog 7 jenis surat, formulir pengajuan dinamis, unggah lampiran KTP/KK/pendukung, daftar riwayat pengajuan, halaman perbaikan berkas saat `perlu_perbaikan`, detail surat `disetujui` dengan tampilan **QR `SIDTB:{qr_token}` + `kode_cetak` 6 karakter**, serta tombol **Unduh PDF**.
- **Pengaduan**: Formulir lapor pengaduan/aspirasi dengan foto bukti awal, daftar status pengaduan, serta lini masa tanggapan staf & RT/Kadus lengkap dengan foto bukti penyelesaian.
- **Informasi & APBDes**: Profil Desa Tanjung Baru, daftar & detail berita/pengumuman/agenda, serta halaman transparansi APBDes per tahun anggaran.
- **Notifikasi & Profil**: Pusat notifikasi (polling + heads-up lokal), edit profil, ubah kata sandi, dan pengaturan alamat server lokal.

### B. Shell RT / Kepala Dusun (`rt_kadus`)
- **Beranda Wilayah**: Ringkasan jumlah disposisi baru, sedang diproses, dan selesai pada wilayah tugasnya.
- **Daftar Disposisi Pengaduan**: Hanya menampilkan pengaduan yang ditugaskan kepadanya (`ditugaskan_ke = user.id`) beserta detail lokasi, deskripsi, catatan disposisi staf, dan foto awal warga.
- **Tindak Lanjut Lapangan**: Pembaruan status disposisi (`didisposisikan` -> `diproses` -> `selesai`), catatan progres lapangan, serta unggah **foto bukti penyelesaian** dari kamera/galeri.
- **Informasi Publik & APBDes**: Akses baca profil desa, pengumuman, berita, dan APBDes.
- **Notifikasi & Profil**: Notifikasi disposisi baru (polling + heads-up lokal), ubah profil/kata sandi, dan pengaturan alamat server lokal.
