# REQUIREMENTS.md — Kebutuhan Fungsional, Jenis Surat & State Machine

Dokumen ini mengunci 20 Use Cases (`UC-01`–`UC-20`), 7 jenis surat dinamis awal, serta aturan transisi status (state machine) resmi pada **SID Tanjung Baru**.

---

## 1. Daftar Use Case (`UC-01` s.d. `UC-20`)

| Kode | Nama Use Case | Aktor Utama | Platform | Deskripsi Singkat & Kriteria Penerimaan |
|---|---|---|---|---|
| `UC-01` | Registrasi Akun Warga | `masyarakat` | Mobile | Warga mendaftar dengan NIK (16 digit), nama, email, no. HP, dan kata sandi. Sistem mencocokkan NIK pada tabel `penduduk`; akun dibuat dengan `status_akun = menunggu`. |
| `UC-02` | Login & Autentikasi Role | Semua 4 Role | Web & Mobile | Login email/NIK + kata sandi. Hanya akun berstatus `aktif` yang diizinkan masuk. Web menggunakan Session+CSRF (`staf_desa`, `kepala_desa`); Mobile menggunakan Sanctum Bearer Token dan mengarahkan otomatis ke shell `masyarakat` atau `rt_kadus`. |
| `UC-03` | Manajemen Profil & Ubah Kata Sandi | Semua 4 Role | Web & Mobile | Pengguna memperbarui nama tampilan/no. HP/email (tervalidasi unik) dan mengganti kata sandi dengan verifikasi kata sandi lama. |
| `UC-04` | Manajemen Data Master Penduduk | `staf_desa` | Web | CRUD data penduduk (NIK unik, No. KK, biodata, RT/RW/Dusun, status penduduk), pencarian, dan filter wilayah. |
| `UC-05` | Verifikasi & Manajemen Status Akun | `staf_desa` | Web | Menyetujui aktivasi akun warga (`menunggu` -> `aktif`), menonaktifkan/mengaktifkan kembali (`aktif` <-> `nonaktif`), serta membuat/mengelola akun `rt_kadus`. |
| `UC-06` | Pengelolaan Jenis Surat Dinamis | `staf_desa` | Web | Mengelola konfigurasi 7 jenis surat awal (dan penambahan jenis surat baru): kode, nama, format nomor, syarat lampiran JSON, skema form JSON, dan status aktif. |
| `UC-07` | Pengajuan Surat Online | `masyarakat` | Mobile | Warga memilih jenis surat aktif, mengisi formulir dinamis + keperluan, dan mengunggah lampiran (KTP/KK/pendukung, maks 5 MB JPG/PNG/PDF) ke private storage. Status awal: `menunggu_verifikasi`. |
| `UC-08` | Verifikasi Administrasi & Permintaan Perbaikan Surat | `staf_desa` | Web | Staf memeriksa data & lampiran surat; dapat mengembalikan ke `perlu_perbaikan` (**wajib** mengisi `catatan_staf`) atau meneruskan ke `menunggu_persetujuan`. Setiap aksi tercatat di `riwayat_status_surat` dan memicu `notifikasi`. |
| `UC-09` | Perbaikan & Kirim Ulang Surat | `masyarakat` | Mobile | Saat status `perlu_perbaikan`, warga membaca `catatan_staf`, memperbarui isian dan/atau mengganti/menambah lampiran, lalu mengirim ulang sehingga status kembali ke `menunggu_verifikasi`. |
| `UC-10` | Persetujuan atau Penolakan Surat oleh Kepala Desa | `kepala_desa` | Web | Kepala Desa meninjau surat berstatus `menunggu_persetujuan`: (a) `disetujui` — sistem otomatis menerbitkan `nomor_surat`, `qr_token` (UUID v4), `kode_cetak` (6 karakter), dan file PDF di private storage; (b) `ditolak` — **wajib** mengisi `catatan_kades`. |
| `UC-11` | Pemantauan Status, QR/Kode Cetak & Unduh PDF Surat | `masyarakat` | Mobile | Warga melihat lini masa status surat, membuka kartu QR `SIDTB:{qr_token}` dan `kode_cetak` 6 karakter, serta mengunduh PDF surat resmi untuk pengajuan berstatus `disetujui`. |
| `UC-12` | Cetak Cepat Kantor Desa & Verifikasi Keaslian QR | `staf_desa`, Publik | Web & API | Staf memindai QR `SIDTB:{qr_token}` atau memasukkan `kode_cetak` 6 karakter di loket desa untuk mencetak PDF surat secara instan (menambah `dicetak_count`). Siapa pun dapat memverifikasi keaslian dokumen melalui `/api/v1/verifikasi-dokumen/{kode}` dengan NIK termasking. |
| `UC-13` | Pengajuan Pengaduan & Aspirasi Warga | `masyarakat` | Mobile | Warga mengirim pengaduan (kategori, judul, deskripsi, lokasi, RT/Dusun, foto awal opsional maks 5 MB JPG/PNG). Status awal: `baru`. |
| `UC-14` | Pengelolaan, Disposisi & Penanganan Langsung Pengaduan | `staf_desa` | Web | Staf meninjau pengaduan `baru`: dapat mendisposisikan ke `rt_kadus` (`didisposisikan`, mengisi `ditugaskan_ke` & `catatan_disposisi`), atau menangani langsung (`diproses` / `selesai` / `ditolak`). |
| `UC-15` | Tindak Lanjut Lapangan & Bukti Penyelesaian | `rt_kadus` | Mobile | RT/Kepala Dusun melihat daftar disposisi khusus miliknya, mengubah status `didisposisikan` -> `diproses` -> `selesai`, menulis laporan lapangan, dan mengunggah **foto bukti penyelesaian** saat menyelesaikan pengaduan. |
| `UC-16` | Pemantauan Riwayat & Tanggapan Pengaduan | `masyarakat`, `staf_desa`, `kepala_desa` | Web & Mobile | Menampilkan detail pengaduan beserta kronologi `tanggapan_pengaduan` dan foto bukti (diakses aman melalui endpoint terautentikasi). |
| `UC-17` | Pengelolaan & Akses Profil Desa dan Informasi Publik | `staf_desa` (CRUD), `masyarakat` & `rt_kadus` (Baca) | Web & Mobile | Staf mengelola profil Desa Tanjung Baru serta artikel berita, pengumuman, dan agenda; warga & RT/Kadus mengaksesnya secara terstruktur di aplikasi mobile. |
| `UC-18` | Pengelolaan & Transparansi Anggaran Desa (APBDes) | `staf_desa` (CRUD), `kepala_desa`/`masyarakat`/`rt_kadus` (Lihat) | Web & Mobile | Staf mengelola pos pendapatan, belanja, dan pembiayaan beserta realisasi per tahun anggaran; warga & pimpinan melihat ringkasan dan rincian serapan anggaran per tahun. |
| `UC-19` | Notifikasi Polling & Heads-Up Lokal | Semua 4 Role | Web & Mobile | Setiap perubahan status akun, surat, pengaduan, atau disposisi membuat baris di tabel `notifikasi`. Aplikasi mobile melakukan polling periodik ke `/api/v1/notifikasi`, menampilkan badge belum dibaca + `flutter_local_notifications`, dan mendukung tandai dibaca. |
| `UC-20` | Dashboard Eksekutif, Rekap Laporan & Log Aktivitas | `kepala_desa`, `staf_desa` | Web | Dashboard metrik real-time (dari query DB nyata, tanpa angka statis), rekap laporan layanan surat & pengaduan per periode, serta pencatatan audit pada tabel `log_aktivitas`. |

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
- Hanya `staf_desa` yang dapat mengubah `menunggu` -> `aktif` serta `aktif` <-> `nonaktif`.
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
- Jalur Disposisi RT/Kadus:
  1. `baru` -> `didisposisikan`: dilakukan `staf_desa`, **wajib** menentukan `ditugaskan_ke` (user ber-role `rt_kadus` aktif) dan `catatan_disposisi`.
  2. `didisposisikan` -> `diproses`: dilakukan `rt_kadus` yang ditugaskan (atau `staf_desa`), menambahkan catatan pada `tanggapan_pengaduan`.
  3. `diproses` (atau `didisposisikan`) -> `selesai`: dilakukan `rt_kadus` yang ditugaskan (wajib melampirkan **foto bukti penyelesaian** pada `tanggapan_pengaduan.foto_penyelesaian_path` dan pesan penyelesaian) atau `staf_desa`.
- Jalur Penanganan Langsung Staf Desa (tanpa disposisi):
  1. `baru` -> `diproses` -> `selesai` (atau `baru` -> `selesai` dengan tanggapan resmi staf).
  2. `baru` (atau `diproses`) -> `ditolak`: dilakukan `staf_desa` dengan **wajib** mengisi `catatan_penolakan`.
- `selesai` dan `ditolak` bersifat **final**.
- Setiap perubahan status wajib mencatat baris di `tanggapan_pengaduan`, `notifikasi`, dan `log_aktivitas`.
