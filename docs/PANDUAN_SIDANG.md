# PANDUAN_SIDANG.md — Panduan Demo Sidang Skripsi & Sinkronisasi Naskah

Dokumen ini disiapkan sebagai pegangan praktis pelaksanaan demo langsung **SID Desa Tanjung Baru** pada sidang Tugas Akhir / Skripsi S1 Teknik Informatika (UNAMA Jambi), mencakup daftar periksa pra-sidang, naskah demo 8–10 menit untuk seluruh 4 peran, rencana kontingensi jaringan, serta catatan sinkronisasi BAB IV & BAB V.

---

## 1. Daftar Periksa Pra-Sidang (15 Menit Sebelum Presentasi)

1. **Aktifkan Layanan Laragon**:
   - Buka **Laragon** -> klik **Start All** -> pastikan MySQL aktif pada port `3306`.
2. **Buat Cadangan Basis Data Aman**:
   - Jalankan `scripts\backup.bat` agar kondisi awal database demo tersimpan di `backups\` (memudahkan pemulihan jika diperlukan).
3. **Jalankan Server Lokal**:
   - Jalankan `scripts\start.bat` -> catat alamat IP LAN yang tampil di terminal (`http://<IP-LAN>:8000`).
4. **Verifikasi Browser Laptop**:
   - Buka tab 1: `http://127.0.0.1:8000/login` (siapkan login Staf Desa & Kepala Desa).
   - Buka tab 2: `http://127.0.0.1:8000/verifikasi` (halaman verifikasi QR dokumen publik).
5. **Verifikasi Koneksi Aplikasi Mobile Android**:
   - Pastikan `dist\SID-Tanjung-Baru-demo.apk` sudah terpasang di HP Android (atau Emulator `Medium_Phone_API_37.0`).
   - Ketuk ikon **Server** di pojok kanan atas halaman Masuk -> pilih alamat server aktif -> ketuk **Tes Koneksi Server** -> pastikan muncul status hijau **Server Terhubung** (`GET /api/v1/health`).
6. **Siapkan 1 Foto Contoh** di galeri HP (untuk demo unggah syarat surat & bukti lapangan pengaduan).

---

## 2. Skenario Demo End-to-End (8–10 Menit — Seluruh 4 Peran)

### Segmen 1 — Web Portal Admin & Dashboard Nyata (±1,5 Menit)
1. Masuk ke `http://127.0.0.1:8000/login` sebagai **Staf Desa** (`staf@tanjungbaru.test` / `Simulasi123!`).
2. Tunjukkan **Dashboard Operasional**: seluruh angka KPI (antrean verifikasi surat, pengaduan aktif, akun menunggu verifikasi, dan persentase serapan APBDes 2026) dihitung langsung dari query MySQL nyata tanpa angka hardcoded.
3. Sorot estetika antarmuka `Premium Natural x Modern Fresh` yang bersih serta 100% aset lokal (`Plus Jakarta Sans` & `Lucide Icons` tanpa CDN).

### Segmen 2 — Aplikasi Mobile Shell Masyarakat (±2 Menit)
1. Di HP/Emulator, tunjukkan halaman **Masuk** beserta tombol **Pengaturan Server Lokal** dan **Verifikasi QR Dokumen** (tanpa login).
2. *(Opsional singkat)* Tunjukkan alur **Daftar Akun Warga** menggunakan NIK sintetis `1505000000000006` atau langsung aktivasi akun `wargabaru@tanjungbaru.test` di menu **Data Penduduk -> Verifikasi Akun Warga** pada Web Staf.
3. Masuk sebagai **Masyarakat aktif** (`warga1@tanjungbaru.test` atau NIK `1505000000000003` / `Simulasi123!`):
   - Tunjukkan **Beranda**: sapaan warga terverifikasi, ringkasan APBDes, pintasan **Profil Resmi Desa Tanjung Baru**, dan **Informasi Publik** terbaru.
   - Buka **Transparansi APBDes**: perlihatkan pemilih tahun anggaran, 4 kartu nominal Rupiah tabular, progress bar `#83A65D` dengan teks kontras `#222A23`, serta rincian per bidang.
   - Buka tab **Layanan** -> pilih salah satu dari 7 jenis surat dinamis (mis. **SKD — Surat Keterangan Domisili**) -> perlihatkan daftar persyaratan -> isi keperluan & unggah foto syarat -> klik **Kirim Pengajuan Surat**.

### Segmen 3 — Siklus Persuratan Lintas Platform, PDF & Cetak Cepat QR (±2,5 Menit)
1. **Web Staf Desa**: buka **Pengajuan Surat** -> buka surat yang baru diajukan -> tunjukkan pratinjau lampiran privat -> uji alur **Minta Perbaikan** (dengan `catatan_staf`) -> di HP Warga tunjukkan kartu peringatan kuning & unggah ulang perbaikan -> di Web Staf klik **Teruskan ke Kepala Desa**.
2. **Web Kepala Desa**: keluar dari Staf, masuk sebagai **Kepala Desa** (`kades@tanjungbaru.test` / `Simulasi123!`) -> buka menu **Persetujuan Surat** (menu eksklusif Kades; Staf akan ditolak `403`).
3. Klik **Pratinjau Draf PDF** (ber-watermark draf) -> lalu klik **Setujui & Terbitkan Surat** -> sistem otomatis menerbitkan `nomor_surat`, `qr_token` UUID v4 portabel (`SIDTB:{qr_token}` tanpa IP lokal), `kode_cetak` 6 karakter (`TB-XXXXXX`), dan berkas PDF resmi di `storage/app/private/surat_pdf/`.
4. **HP Warga**: perlihatkan banner notifikasi lokal heads-up (±8 detik) -> buka detail surat:
   - Tekan **Unduh Dokumen PDF Resmi** untuk membuka surat PDF langsung di HP.
   - Tekan **Tampilkan QR Cetak Kantor Desa** untuk menampilkan QR besar & kode cetak `TB-XXXXXX`.
5. **Loket Cetak Cepat & Verifikasi Publik**:
   - Di Web **Cetak Cepat QR** (`/admin/surat/cetak-qr`), ketik kode `TB-XXXXXX` -> surat resmi langsung ditemukan siap cetak (`dicetak_count` bertambah).
   - Di Web `/verifikasi` (atau menu **Verifikasi QR Dokumen** di HP tanpa login), pindai QR / ketik `TB-XXXXXX` -> tampil status **Dokumen Sah & Terdaftar** dengan **NIK & nama pemohon termasking** (`1505********0003`).

### Segmen 4 — Pengaduan Masyarakat, Disposisi & Shell RT/Kepala Dusun (±2 Menit)
1. **HP Warga (`warga1`)**: buka **Layanan -> Buat Pengaduan Baru** -> pilih kategori, isi judul/lokasi/uraian, lampirkan foto kondisi awal -> **Kirim Pengaduan**.
2. **Web Staf Desa**: buka **Pengaduan Masyarakat** -> buka tiket baru -> pilih tab **Disposisikan ke RT/Kepala Dusun** -> pilih **Hendra Wijaya (Dusun I)** (`kadus1`) + isi instruksi -> **Disposisikan**.
3. **HP RT / Kepala Dusun**: keluar dari akun warga, masuk sebagai `kadus1@tanjungbaru.test` / `Simulasi123!` -> tunjukkan aplikasi otomatis beralih ke **Adaptive Shell RT/Kepala Dusun** (4 tab: `Disposisi`, `Riwayat`, `Notif`, `Akun`) dengan header **Dusun I** (disposisi Dusun II terisolasi ketat).
4. Buka tugas yang masuk -> lihat foto awal warga & instruksi staf -> klik **Beri Tanggapan & Bukti Lapangan** -> pilih status **Selesai**, isi laporan hasil lapangan, unggah **Foto Bukti Penyelesaian** (wajib saat `Selesai`) -> kirim.
5. Kembali ke **Web Admin** -> refresh detail pengaduan -> tunjukkan perbandingan **Foto Kondisi Awal (Sebelum)** dan **Foto Bukti Penyelesaian Lapangan (Sesudah)** yang disajikan aman dari private storage.

### Segmen 5 — Laporan PDF Eksekutif & Audit Trail (±1 Menit)
1. Sebagai **Kepala Desa**, buka **Laporan PDF** -> tunjukkan 3 kategori laporan (`Pelayanan Surat`, `Pengaduan Masyarakat`, `Realisasi APBDes`) dan pratinjau salah satu PDF A4 resmi.
2. Buka **Log Aktivitas** (`/admin/log-aktivitas`) -> tunjukkan seluruh rekam jejak aksi selama demo (login, verifikasi, persetujuan surat, cetak cepat, disposisi, tindak lanjut RT/Kadus, dan ekspor laporan).

---

## 3. Rencana Kontingensi Jaringan Saat Sidang

Jika Wi-Fi ruang sidang bermasalah atau memblokir komunikasi antar-perangkat (*client isolation*), segera beralih menggunakan urutan berikut:

| Rencana | Topologi Koneksi | Langkah Cepat | Alamat di Aplikasi Mobile |
|---|---|---|---|
| **Plan A (Utama)** | **Hotspot HP Sendiri + IP LAN** | Aktifkan Hotspot HP pribadi -> sambungkan laptop ke Hotspot tersebut -> jalankan `scripts\start.bat` -> salin IP LAN yang tampil. | `http://<IP-LAN-LAPTOP>:8000` |
| **Plan B (Anti-Gagal Wi-Fi)** | **Kabel USB + `adb reverse` + `scrcpy`** | Sambungkan HP Android via kabel USB (USB Debugging aktif) -> jalankan `scripts\connect-usb.bat` -> tampilkan layar HP di proyektor via `scrcpy`. Bebas 100% dari gangguan Wi-Fi! | Preset **USB scrcpy / adb reverse** (`http://127.0.0.1:8000`) |
| **Plan C (Tanpa HP Fisik)** | **Android Emulator Lokal** | Jalankan Emulator `Medium_Phone_API_37.0` dari Android Studio/CLI berdampingan dengan browser laptop. | Preset **Emulator Android** (`http://10.0.2.2:8000`) |

---

## 4. Contekan Cepat Akun Demo (`[DATA SIMULASI]`)

Kata sandi seluruh akun: **`Simulasi123!`**
- **Staf Desa (Web)**: `staf@tanjungbaru.test`
- **Kepala Desa (Web)**: `kades@tanjungbaru.test`
- **Warga Aktif (Mobile)**: `warga1@tanjungbaru.test` atau NIK `1505000000000003`
- **Warga Menunggu Verifikasi**: `wargabaru@tanjungbaru.test` (NIK `1505000000000005`)
- **NIK Belum Punya Akun (Uji Daftar)**: `1505000000000006`
- **Kepala Dusun I (Mobile RT/Kadus)**: `kadus1@tanjungbaru.test` atau NIK `1505000000000001`
- **Kepala Dusun II (Mobile RT/Kadus)**: `kadus2@tanjungbaru.test` atau NIK `1505000000000002`

---

## 5. Catatan Sinkronisasi Naskah Skripsi (BAB IV & BAB V)

Pastikan detail implementasi berikut selaras dengan teks dan tabel pada naskah BAB IV (Perancangan & Implementasi) serta BAB V (Pengujian):

1. **Kunci Skema Basis Data (Tepat 14 Tabel MySQL)**:
   - Seluruh 14 tabel tetap terkunci sesuai perancangan (`masyarakat`, `users`, `jenis_surat`, `pengajuan_surat`, `lampiran_surat`, `riwayat_status_surat`, `pengaduan`, `tanggapan_pengaduan`, `profil_desa`, `informasi_publik`, `anggaran_desa`, `notifikasi`, `log_aktivitas`, `personal_access_tokens`) tanpa tabel ringkasan/cache redundan.
2. **Penyelarasan Minor Kolom Implementasi**:
   - `users.last_login_at` ditambahkan untuk merekam waktu autentikasi terakhir pengguna Web & Mobile.
   - `jenis_surat.estimasi_hari` ditambahkan untuk menampilkan estimasi lama penyelesaian (dalam hari kerja) pada katalog surat mobile dan web.
   - Tabel `notifikasi` hanya menggunakan kolom `created_at` dan `dibaca_at` (tanpa kolom `updated_at`), selaras dengan sifat log notifikasi.
   - Kolom `anggaran_desa.status_publikasi` menggunakan nilai enumerasi `draft` dan `terbit` (konsisten dengan `informasi_publik.status`).
3. **Portabilitas QR & Offline-First**:
   - Payload QR Code berformat portabel `SIDTB:{qr_token}` (UUID v4) + kode cetak 6 karakter `TB-XXXXXX` (dirender sebagai SVG menggunakan `chillerlan/php-qrcode 6.0.1` tanpa ketergantungan ekstensi `imagick` maupun alamat IP lokal sementara).
   - Notifikasi mobile menggunakan polling inkremental `GET /api/v1/notifikasi?after_id=` setiap 8 detik dan `flutter_local_notifications` sehingga berjalan 100% lokal tanpa ketergantungan Firebase Cloud Messaging (FCM).
4. **Ringkasan Angka Pengujian Terverifikasi untuk BAB V**:
   - **Backend Laravel (PHP 8.3.37 / PHPUnit 12.5.48)**: **42 pengujian lulus (891 assertions, 0 gagal)** mencakup Unit, Feature, RBAC, REST API, keamanan upload/IDOR, serta seluruh skenario **`BB-01` s.d. `BB-10`**.
   - **Web Frontend Build (Vite v8.4.2)**: 0 error, seluruh font `Plus Jakarta Sans` dan ikon `Lucide` dibundel lokal.
   - **Aplikasi Mobile Flutter (`Flutter 3.50.2` / `Dart 3.14.2`)**: `flutter analyze` **0 issues**, `flutter test` **19/19 tests PASS** (termasuk uji responsivitas layar ringkas `360×640` skala font `1.2x`), dan kompilasi **APK Release** sukses (`dist/SID-Tanjung-Baru-demo.apk`).
