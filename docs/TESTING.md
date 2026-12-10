# TESTING.md — Strategi Pengujian & Matriks Black Box (BB-01 – BB-10)

Dokumen ini menetapkan cakupan pengujian otomatis (Unit/Feature) dan pengujian fungsional Black Box yang akan menjadi bukti verifikasi kualitas aplikasi dan lampiran pengujian skripsi.

---

## 1. Target Pengujian Otomatis (Unit & Feature Tests)

### A. Backend Laravel (`php artisan test`)
1. **Auth & RBAC Feature Tests**:
   - Registrasi warga cocok NIK (`status_akun = menunggu`) & penolakan NIK tidak terdaftar.
   - Penolakan login akun `menunggu` / `nonaktif` serta isolasi role Web vs Mobile.
   - Pembatasan akses endpoint sesuai 4 role & pencabutan token saat akun dinonaktifkan.
2. **State Machine Unit & Feature Tests**:
   - `users.status_akun`: validasi seluruh jalur `menunggu` -> `aktif` <-> `nonaktif`.
   - `pengajuan_surat.status`: penolakan transisi ilegal, kewajiban `catatan_staf` saat `perlu_perbaikan`, kewajiban `catatan_kades` saat `ditolak`, serta verifikasi penerbitan otomatis `nomor_surat`, `qr_token` (UUID v4), `kode_cetak` (6 karakter), dan berkas PDF saat `disetujui`.
   - `pengaduan.status`: jalur disposisi (`baru` -> `didisposisikan` -> `diproses` -> `selesai` wajib foto bukti) dan jalur langsung staf (`diproses`/`selesai`/`ditolak`).
3. **Security & Private Storage Tests**:
   - Owner check pada `GET /api/v1/surat/{id}`, `GET /api/v1/surat/{id}/pdf`, `GET /api/v1/pengaduan/{id}`, dan media privat (warga lain harus menerima `403`).
   - Assigned check pada `POST /api/v1/rt/pengaduan/{id}/tindak-lanjut` (`rt_kadus` lain harus menerima `403`).
   - Validasi MIME & batas ukuran 5 MB pada unggahan berkas.
   - Verifikasi masking NIK pada `GET /api/v1/verifikasi-dokumen/{kode}` baik via `SIDTB:{qr_token}` maupun `kode_cetak`.
4. **PDF & QR Portability Unit Tests**:
   - Memastikan QR Code dirender via SVG/GD tanpa `imagick` dan payload tepat `SIDTB:{qr_token}` tanpa mengandung alamat IP lokal.

### B. Aplikasi Mobile Flutter (`flutter analyze` & `flutter test`)
1. Analisis statis nol error (`flutter analyze`).
2. Unit test parser respons envelope JSON, formatter masking/tanggal, konfigurasi `base_url` lokal, dan logika polling deteksi notifikasi baru.
3. Widget test pemilihan adaptive shell (`masyarakat` vs `rt_kadus`) serta rendering 4 status UI wajib (Loading, Empty, Error, Success).

---

## 2. Matriks Black Box Testing (`BB-01` s.d. `BB-10`)

Seluruh skenario di bawah akan dieksekusi end-to-end pada Wave 7 menggunakan lingkungan lokal Laragon + Android Emulator (`Medium_Phone_API_37.0`) / perangkat fisik.

| ID | Modul / Skenario Pengujian | Aktor & Platform | Input / Langkah Uji Utama | Hasil yang Diharapkan | Status |
|---|---|---|---|---|---|
| `BB-01` | Registrasi Warga & Aktivasi Akun | `masyarakat` (Mobile), `staf_desa` (Web) | Daftar dengan NIK valid dari master `penduduk`, coba login sebelum aktif, lalu aktifkan oleh Staf Desa dan login ulang. | Login ditolak saat `menunggu`; setelah diaktifkan (`aktif`), login berhasil masuk Shell Masyarakat dan tercatat di `log_aktivitas`. | Menunggu Implementasi |
| `BB-02` | Login Multi-Role & Isolasi Akses | Semua 4 Role (Web & Mobile) | Uji login tiap role pada Web & Mobile, serta coba akses URL/API milik role atau pengguna lain. | Web hanya menerima `staf_desa`/`kepala_desa`; Mobile mengarahkan otomatis ke Shell Masyarakat atau Shell RT/Kadus; akses lintas role/pemilik ditolak (`403`). | Menunggu Implementasi |
| `BB-03` | Pengajuan Surat & Validasi Lampiran | `masyarakat` (Mobile) | Ajukan 1 dari 7 jenis surat dengan isian dinamis + lampiran KTP/KK valid, serta uji file > 5 MB / ekstensi terlarang (`.exe`). | File tak valid ditolak (`422`); pengajuan valid tersimpan di private storage dengan status `menunggu_verifikasi`. | Menunggu Implementasi |
| `BB-04` | Verifikasi Staf, Permintaan Perbaikan & Kirim Ulang | `staf_desa` (Web), `masyarakat` (Mobile) | Staf meminta perbaikan tanpa catatan (harus gagal), lalu kirim dengan `catatan_staf`; warga memperbaiki & kirim ulang; staf meneruskan ke Kades. | Status berpindah akurat `menunggu_verifikasi` -> `perlu_perbaikan` -> `menunggu_verifikasi` -> `menunggu_persetujuan`, lengkap di `riwayat_status_surat` & `notifikasi`. | Menunggu Implementasi |
| `BB-05` | Persetujuan & Penolakan Akhir Kepala Desa | `kepala_desa` (Web), `masyarakat` (Mobile) | Kades menyetujui 1 surat dan menolak 1 surat lain dengan `catatan_kades`; warga mengunduh PDF surat disetujui. | Surat disetujui otomatis memiliki `nomor_surat`, `qr_token` UUID v4, `kode_cetak` 6 karakter, & PDF privat dapat diunduh; surat ditolak berstatus final `ditolak`. | Menunggu Implementasi |
| `BB-06` | Cetak Cepat Kantor Desa (Fast-Print QR) & Verifikasi Publik | `staf_desa` (Web), Publik (API/Web) | Scan QR `SIDTB:{qr_token}` dan ketik manual `kode_cetak` 6 karakter di loket cetak cepat; akses endpoint verifikasi publik. | Staf dapat mencetak ulang PDF surat secara instan (`dicetak_count` bertambah); verifikasi publik menampilkan validitas surat dengan NIK termasking. | Menunggu Implementasi |
| `BB-07` | Pengaduan Warga, Disposisi Staf & Tindak Lanjut RT/Kadus | `masyarakat` (Mobile), `staf_desa` (Web), `rt_kadus` (Mobile) | Warga melapor pengaduan + foto; staf mendisposisikan ke `rt_kadus`; RT/Kadus memperbarui `diproses` -> `selesai` dengan unggah foto bukti penyelesaian. | Disposisi muncul hanya di RT/Kadus terkait; foto bukti tersimpan di private storage dan tampil di lini masa pengaduan warga serta Web Portal. | Menunggu Implementasi |
| `BB-08` | Penanganan Langsung Pengaduan oleh Staf Desa | `staf_desa` (Web), `masyarakat` (Mobile) | Staf memproses dan menyelesaikan (atau menolak dengan catatan) pengaduan langsung tanpa disposisi ke RT/Kadus. | Status berpindah sesuai state machine, tanggapan staf & notifikasi diterima warga, dan status akhir terkunci. | Menunggu Implementasi |
| `BB-09` | Publikasi Profil Desa, Informasi Publik & APBDes | `staf_desa` (Web), `masyarakat` & `rt_kadus` (Mobile) | Staf menerbitkan pengumuman baru dan menambahkan pos APBDes tahun berjalan; cek tampilannya di Mobile & Dashboard Web. | Informasi terbit & rincian/persentase serapan APBDes tampil akurat tanpa angka hardcoded. | Menunggu Implementasi |
| `BB-10` | Notifikasi Polling Lokal & Konfigurasi Server Offline | `masyarakat` / `rt_kadus` (Mobile), `staf_desa` (Web) | Ubah `base_url` (Emulator `10.0.2.2:8000` / `adb reverse` `127.0.0.1:8000`), picu perubahan status surat/disposisi tanpa internet. | Polling mengambil notifikasi baru, memicu heads-up `flutter_local_notifications`, badge terupdate, dan tandai dibaca berfungsi normal 100% offline. | Menunggu Implementasi |

---

## 3. Akun Demo Lokal (`[DATA SIMULASI]`)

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

*NIK sintetis tambahan pada master `penduduk` yang belum memiliki akun (untuk uji registrasi baru `UC-01` / `BB-01`): `1505000000000006` (`Dewi Lestari [DATA SIMULASI]`, Dusun II / RT 004).*
