# REQUIREMENTS.md — Kebutuhan Fungsional, Jenis Surat & State Machine

Dokumen ini mengunci 21 Use Cases (`UC-01`–`UC-21`), 7 jenis surat dinamis awal, serta aturan transisi status (state machine) resmi pada **SID Tanjung Baru** sesuai diagram Use Case final.

---

## 1. Daftar Use Case (`UC-01` s.d. `UC-21`)

### A. Aplikasi Mobile Android & Verifikasi Publik (`UC-01` s.d. `UC-11`)

| Kode | Nama Use Case | Aktor Utama | Platform | Deskripsi Singkat & Kriteria Penerimaan |
|---|---|---|---|---|
| `UC-01` | Registrasi Akun Warga | `masyarakat` | Mobile | Warga mendaftar dengan NIK (16 digit), nama, email, no. HP, dan kata sandi. Sistem mencocokkan NIK pada tabel `masyarakat`; akun dibuat dengan `status_akun = menunggu`. |
| `UC-02` | Login & Autentikasi Role | Semua 4 Role | Web & Mobile | Login email/NIK + kata sandi. Hanya akun berstatus `aktif` yang diizinkan masuk. Web menggunakan Session+CSRF (`staf_desa`, `kepala_desa`); Mobile menggunakan Sanctum Bearer Token dan mengarahkan otomatis ke shell `masyarakat` atau `rt_kadus`. |
| `UC-03` | Kelola Profil & Ubah Kata Sandi | Semua 4 Role | Web & Mobile | Pengguna memperbarui nama tampilan/no. HP serta mengganti kata sandi dengan verifikasi kata sandi lama. |
| `UC-04` | Melihat Profil Desa & Informasi Publik | `masyarakat`, `rt_kadus` | Mobile | Warga dan RT/Kepala Dusun membaca Profil Resmi Desa Tanjung Baru serta artikel berita, pengumuman, dan agenda kegiatan berstatus `terbit`. |
| `UC-05` | Melihat Transparansi Anggaran Desa (APBDes) | `masyarakat`, `rt_kadus` | Mobile | Warga dan RT/Kepala Dusun melihat ringkasan pendapatan, pagu belanja, realisasi, persentase serapan, dan rincian pos APBDes berstatus `terbit` per tahun anggaran. |
| `UC-06` | Mengajukan Surat Administrasi Online | `masyarakat` | Mobile | Warga memilih jenis surat aktif, mengisi keperluan/formulir dinamis, dan mengunggah lampiran persyaratan (KTP/KK/pendukung, maks 5 MB JPG/PNG/PDF) ke private storage. Status awal: `menunggu_verifikasi`. |
| `UC-07` | Memantau Status, Perbaikan Berkas, QR Cetak & Unduh PDF Surat | `masyarakat` | Mobile | Warga memantau lini masa status surat, mengirim ulang perbaikan saat status `perlu_perbaikan`, membuka kartu QR `SIDTB:{qr_token}` + `kode_cetak` 6 karakter, dan mengunduh PDF surat resmi saat `disetujui`. |
| `UC-08` | Mengirim & Memantau Pengaduan Masyarakat | `masyarakat` | Mobile | Warga mengirim pengaduan (kategori, judul, deskripsi, lokasi, RT/Dusun, foto awal opsional maks 5 MB JPG/PNG) dengan status awal `baru` serta memantau riwayat tanggapan dan foto bukti penyelesaian. |
| `UC-09` | Verifikasi Keaslian Dokumen QR Code | `masyarakat`, `rt_kadus`, Publik | Mobile & Web Publik | Siapa pun dapat memindai QR `SIDTB:{qr_token}` atau memasukkan `kode_cetak` melalui halaman `/verifikasi` maupun API `/api/v1/verifikasi-dokumen/{kode}` untuk mengecek keabsahan surat dengan NIK dan nama termasking. |
| `UC-10` | Menerima & Membaca Notifikasi Lokal | `masyarakat`, `rt_kadus` | Mobile | Setiap perubahan status akun, surat, pengaduan, atau disposisi dicatat di tabel `notifikasi`. Aplikasi mobile melakukan polling inkremental (`?after_id=`), menampilkan heads-up lokal via `flutter_local_notifications`, dan mendukung tandai dibaca. |
| `UC-11` | Menerima Disposisi & Tindak Lanjut Lapangan | `rt_kadus` | Mobile | RT/Kepala Dusun melihat daftar disposisi khusus miliknya, mengubah status `didisposisikan` -> `diproses` -> `selesai`, menulis laporan lapangan, dan wajib mengunggah **foto bukti penyelesaian** saat menyelesaikan pengaduan. |

### B. Web Portal Admin Perangkat Desa (`UC-12` s.d. `UC-21`)

| Kode | Nama Use Case | Aktor Utama | Platform | Deskripsi Singkat & Kriteria Penerimaan |
|---|---|---|---|---|
| `UC-12` | Mengelola Data Penduduk & Verifikasi Akun Warga | `staf_desa` (CRUD & Aktivasi), `kepala_desa` (Lihat) | Web | CRUD data master penduduk (NIK unik, No. KK, biodata, RT/RW/Dusun), serta verifikasi aktivasi akun warga (`menunggu` -> `aktif`) dan penonaktifan/aktivasi ulang (`aktif` <-> `nonaktif`). |
| `UC-13` | Mengelola Master Jenis Surat Dinamis | `staf_desa` (CRUD), `kepala_desa` (Lihat) | Web | Mengelola konfigurasi 7 jenis surat awal dan penambahan jenis surat baru: kode, nama, format nomor, persyaratan, estimasi hari, dan status aktif. |
| `UC-14` | Verifikasi Pengajuan Surat & Cetak Cepat QR | `staf_desa` (Verifikasi & Cetak Cepat), `kepala_desa` (Lihat & Cetak) | Web | Staf memeriksa kelengkapan pengajuan surat (`perlu_perbaikan` dengan `catatan_staf` wajib, atau teruskan ke `menunggu_persetujuan`) serta melayani cetak cepat loket melalui pemindaian QR `SIDTB:{qr_token}` atau `kode_cetak` 6 karakter (menambah `dicetak_count`). |
| `UC-15` | Mengelola Profil Desa & Informasi Publik | `staf_desa` (CRUD), `kepala_desa` (Lihat) | Web | Staf mengelola profil resmi Desa Tanjung Baru serta CRUD artikel berita, pengumuman, dan agenda kegiatan (`draft`/`terbit`/`arsip`); Kepala Desa memantau dalam mode lihat saja. |
| `UC-16` | Mengelola Transparansi Anggaran Desa (APBDes) | `staf_desa` (CRUD), `kepala_desa` (Lihat) | Web | Staf mengelola pos pendapatan dan belanja desa beserta pagu anggaran, realisasi, dan status publikasi per tahun anggaran; Kepala Desa memantau ringkasan dan rincian serapan. |
| `UC-17` | Melihat Dashboard Perangkat Desa & Log Aktivitas Audit | `staf_desa` (Dashboard), `kepala_desa` (Dashboard & Log Aktivitas) | Web | Dashboard operasional real-time (KPI surat, pengaduan, akun menunggu, serapan APBDes per bidang dari query DB nyata). Khusus `kepala_desa` dapat memantau jejak audit lengkap pada `log_aktivitas` (`/admin/log-aktivitas`). |
| `UC-18` | Mengelola & Disposisi Pengaduan | `staf_desa`, `kepala_desa` | Web | Baik Staf Desa maupun Kepala Desa dapat meninjau pengaduan warga, mendisposisikan ke akun `rt_kadus` aktif (`didisposisikan`), atau menangani langsung (`diproses` / `selesai` / `ditolak`) disertai tanggapan dan foto bukti opsional. |
| `UC-19` | Kelola Pengguna & Cetak Laporan | `staf_desa`, `kepala_desa` | Web | Kedua peran mengelola akun petugas (`staf_desa` dan `rt_kadus`) pada `/admin/pengguna` — dengan proteksi ketat bahwa akun `kepala_desa` tidak dapat dibuat, diubah, atau dinonaktifkan — serta mencetak/mengunduh Laporan Rekapitulasi PDF 3 kategori (`surat`, `pengaduan`, `anggaran`). |
| `UC-20` | Menyetujui Surat & Generate QR | `kepala_desa` | Web | Khusus Kepala Desa meninjau pratinjau draf PDF dan memutus pengajuan `menunggu_persetujuan`: (a) `disetujui` — otomatis menerbitkan `nomor_surat`, `qr_token` (UUID v4), `kode_cetak` 6 karakter, dan file PDF di private storage; (b) `ditolak` — **wajib** mengisi `catatan_kades`. |
| `UC-21` | Logout | Semua 4 Role | Web & Mobile | Mengakhiri sesi autentikasi secara aman: mencabut sesi & regenerasi token CSRF pada Web Admin atau menghapus Sanctum personal access token aktif pada Mobile API, disertai pencatatan pada `log_aktivitas`. |

---

## 2. Daftar 7 Jenis Surat Dinamis Awal (`jenis_surat`)

Seed awal menyertakan 7 jenis surat resmi yang lazim diterbitkan Kantor Desa Tanjung Baru:

| No | Kode | Nama Jenis Surat | Contoh Format Nomor | Field Dinamis Utama (`skema_form`) | Syarat Lampiran Wajib (`syarat_lampiran`) |
|---|---|---|---|---|---|
| 1 | `SKD` | Surat Keterangan Domisili | `470/{urutan}/SKD/TB/{bulan_romawi}/{tahun}` | Alamat domisili, lama tinggal, RT/Dusun, keperluan | Foto/Scan KTP, Foto/Scan KK |
| 2 | `SKU` | Surat Keterangan Usaha | `503/{urutan}/SKU/TB/{bulan_romawi}/{tahun}` | Nama usaha, jenis/bidang usaha, alamat usaha, tahun mulai usaha | Foto/Scan KTP, Foto/Scan KK, Foto Lokasi/Tempat Usaha |
| 3 | `SKTM` | Surat Keterangan Tidak Mampu | `401/{urutan}/SKTM/TB/{bulan_romawi}/{tahun}` | Pekerjaan kepala keluarga, perkiraan penghasilan, jumlah tanggungan, tujuan pengajuan (beasiswa/kesehatan/sosial) | Foto/Scan KTP, Foto/Scan KK, Surat Pengantar RT |
| 4 | `SKBM` | Surat Keterangan Belum Menikah | `474.2/{urutan}/SKBM/TB/{bulan_romawi}/{tahun}` | Status saat ini, nama orang tua, keperluan administrasi | Foto/Scan KTP, Foto/Scan KK, Surat Pernyataan Belum Menikah |
| 5 | `SPKK` | Surat Pengantar Kartu Keluarga | `474.1/{urutan}/SPKK/TB/{bulan_romawi}/{tahun}` | Jenis permohonan KK (baru/perubahan/hilang/pecah KK), nomor KK lama (opsional), daftar anggota berubah | Foto/Scan KTP Pemohon, Foto/Scan KK Lama / Buku Nikah |
| 6 | `SKL` | Surat Keterangan Kelahiran | `474.1/{urutan}/SKL/TB/{bulan_romawi}/{tahun}` | Nama bayi, jenis kelamin, tempat/tanggal/jam lahir, anak ke-, nama ayah & ibu | Foto/Scan KTP Orang Tua, Foto/Scan KK, Surat Keterangan Lahir Bidan/RS |
| 7 | `SKM` | Surat Keterangan Kematian | `474.3/{urutan}/SKM/TB/{bulan_romawi}/{tahun}` | Nama almarhum/almarhumah, NIK almarhum, tanggal/tempat/sebab kematian, hubungan pelapor | Foto/Scan KTP Pelapor, Foto/Scan KTP/KK Almarhum, Surat Keterangan RT/Medis |

---

## 3. State Machine Ketat (Strict State Machines)

Seluruh transisi status **WAJIB** divalidasi di `backend/app/Services/`. Transisi di luar diagram berikut harus ditolak dengan HTTP `422 Unprocessable Entity` (API) atau pesan validasi tegas (Web).

### A. Status Akun Pengguna (`users.status_akun`)

```text
[Registrasi Warga]
        |
        v
    menunggu ----(Verifikasi Staf Desa)----> aktif <====(Nonaktifkan / Aktifkan Kembali)====> nonaktif
```

Aturan:
- Registrasi mandiri `masyarakat` selalu dimulai di `menunggu` (tidak bisa login sampai diaktifkan).
- Hanya `staf_desa` yang dapat memverifikasi aktivasi akun warga (`menunggu` -> `aktif`) dan mengubah status akun warga (`aktif` <-> `nonaktif`) melalui `UC-12`.
- Baik `staf_desa` maupun `kepala_desa` dapat membuat, mengubah, dan mengaktifkan/menonaktifkan akun petugas (`staf_desa` dan `rt_kadus`) melalui `UC-19`, namun akun ber-role `kepala_desa` dilindungi secara ketat (tidak dapat dibuat, diubah, atau dinonaktifkan melalui modul Manajemen Pengguna) dan pengguna tidak dapat menonaktifkan akunnya sendiri.
- Saat akun diubah ke `nonaktif`, seluruh personal access token Sanctum miliknya harus dicabut (revoked).
- Status tidak dapat dikembalikan dari `aktif`/`nonaktif` ke `menunggu`.

---

### B. Status Pengajuan Surat (`pengajuan_surat.status`)

```text
[Warga Ajukan Surat]
         |
         v
menunggu_verifikasi <------(Warga Perbaiki & Kirim Ulang)------+
   |            |                                              |
   |            +----(Staf Minta Perbaikan; wajib catatan_staf)---> perlu_perbaikan
   |
   +----(Staf Teruskan Setelah Berkas Lengkap)
   v
menunggu_persetujuan
   |            |
   |            +----(Kades Tolak; wajib catatan_kades)-----------> ditolak [FINAL]
   |
   +----(Kades Setujui; auto-generate nomor_surat, qr_token UUID v4,
         kode_cetak 6-char, dan file PDF di private storage)
   v
disetujui [FINAL]
```

Aturan:
- Transisi `menunggu_verifikasi` -> `perlu_perbaikan` **wajib** mengisi `catatan_staf` (minimal 5 karakter) dan hanya oleh `staf_desa`.
- Transisi `perlu_perbaikan` -> `menunggu_verifikasi` hanya oleh pemilik surat (`masyarakat`).
- Transisi `menunggu_verifikasi` -> `menunggu_persetujuan` hanya oleh `staf_desa`.
- Transisi `menunggu_persetujuan` -> `disetujui` hanya oleh `kepala_desa`; dilakukan dalam transaksi DB yang otomatis menghasilkan `nomor_surat` unik, `qr_token` (UUID v4), `kode_cetak` (6 karakter alfanumerik kapital unik), dan render PDF privat.
- Transisi `menunggu_persetujuan` -> `ditolak` hanya oleh `kepala_desa` dan **wajib** mengisi `catatan_kades`.
- `disetujui` dan `ditolak` bersifat **final** (tidak dapat diubah lagi).
- Setiap perubahan status wajib menambah baris baru ke `riwayat_status_surat` dan `notifikasi`.

---

### C. Status Pengaduan Warga (`pengaduan.status`)

```text
[Warga Kirim Pengaduan]
          |
          v
         baru
       /   |   \
      /    |    \
     /     |     +----(Staf Tangani Langsung: Tolak; wajib catatan)----------> ditolak [FINAL]
    /      |
   /       +----(Staf Tangani Langsung: Proses/Selesaikan)-------------------> diproses ---> selesai [FINAL]
  /                                                                               ^            ^
 /                                                                                |            |
+----(Staf Disposisi ke rt_kadus; wajib ditugaskan_ke)                            |            |
v                                                                                 |            |
didisposisikan ----(RT/Kadus Mulai Tindak Lanjut Lapangan)------------------------+            |
               ----(RT/Kadus Selesaikan Langsung + Wajib Foto Bukti)---------------------------+
```

Aturan:
- Jalur Disposisi RT/Kadus (`UC-18` & `UC-11`):
  1. `baru` -> `didisposisikan`: dilakukan oleh `staf_desa` atau `kepala_desa`, **wajib** menentukan `ditugaskan_ke` (user ber-role `rt_kadus` aktif) dan `catatan_disposisi`.
  2. `didisposisikan` -> `diproses`: dilakukan `rt_kadus` yang ditugaskan (atau `staf_desa`/`kepala_desa`), menambahkan catatan pada `tanggapan_pengaduan`.
  3. `diproses` (atau `didisposisikan`) -> `selesai`: dilakukan `rt_kadus` yang ditugaskan (wajib melampirkan **foto bukti penyelesaian** pada `tanggapan_pengaduan.foto_penyelesaian_path` dan pesan penyelesaian) atau `staf_desa`/`kepala_desa`.
- Jalur Penanganan Langsung Perangkat Desa (`UC-18`, tanpa disposisi):
  1. `baru` -> `diproses` -> `selesai` (atau `baru` -> `selesai` dengan tanggapan resmi `staf_desa` atau `kepala_desa`).
  2. `baru` (atau `diproses`) -> `ditolak`: dilakukan `staf_desa` atau `kepala_desa` dengan **wajib** mengisi `catatan_penolakan`.
- `selesai` dan `ditolak` bersifat **final**.
- Setiap perubahan status wajib mencatat baris di `tanggapan_pengaduan`, `notifikasi`, dan `log_aktivitas`.
