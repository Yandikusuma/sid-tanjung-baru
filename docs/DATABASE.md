# DATABASE.md — Spesifikasi 14 Tabel MySQL Terkunci

Database **SID Tanjung Baru** menggunakan **MySQL / MariaDB** (dikelola melalui Laragon & phpMyAdmin) dengan arsitektur **terkunci tepat 14 tabel**.

### Aturan Kunci Database
1. **Tepat 14 Tabel**: Tidak diperbolehkan menambah tabel ringkasan/rekap redundan (mis. `dashboard_stats` atau tabel laporan terpisah). Seluruh metrik dashboard dihitung langsung via query operasional.
2. **Driver Framework Non-DB**: Pada environment lokal Laragon, gunakan `SESSION_DRIVER=file`, `CACHE_STORE=file`, dan `QUEUE_CONNECTION=sync` agar tabel framework (`sessions`, `cache`, `jobs`, `failed_jobs`) tidak mengotori skema 14 tabel utama di MySQL.
3. **Isolasi Akses**: Aplikasi Flutter **dilarang keras** terhubung langsung ke MySQL; seluruh operasi baca/tulis wajib melalui REST API `/api/v1/*`.
4. **Charset & Engine**: `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`.

---

## Ringkasan 14 Tabel

1. `masyarakat`
2. `users`
3. `jenis_surat`
4. `pengajuan_surat`
5. `lampiran_surat`
6. `riwayat_status_surat`
7. `pengaduan`
8. `tanggapan_pengaduan`
9. `profil_desa`
10. `informasi_publik`
11. `anggaran_desa`
12. `notifikasi`
13. `log_aktivitas`
14. `personal_access_tokens`

---

## Spesifikasi Detail Per Tabel

### 1. `masyarakat`
Master data kependudukan masyarakat Desa Tanjung Baru (menjadi rujukan verifikasi NIK saat registrasi dan pengisian data surat).

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID masyarakat |
| `nik` | `CHAR(16)` | `UNIQUE, NOT NULL` | Nomor Induk Kependudukan (16 digit) |
| `no_kk` | `CHAR(16)` | `INDEX, NOT NULL` | Nomor Kartu Keluarga (16 digit) |
| `nama_lengkap` | `VARCHAR(150)` | `NOT NULL` | Nama sesuai KTP/KK |
| `jenis_kelamin` | `ENUM('L','P')` | `NOT NULL` | Laki-laki / Perempuan |
| `tempat_lahir` | `VARCHAR(100)` | `NOT NULL` | Tempat lahir |
| `tanggal_lahir` | `DATE` | `NOT NULL` | Tanggal lahir |
| `agama` | `VARCHAR(30)` | `NOT NULL` | Agama |
| `status_perkawinan` | `VARCHAR(40)` | `NOT NULL` | Belum Kawin / Kawin / Cerai Hidup / Cerai Mati |
| `pekerjaan` | `VARCHAR(100)` | `NULL` | Pekerjaan |
| `kewarganegaraan` | `VARCHAR(20)` | `DEFAULT 'WNI', NOT NULL` | Kewarganegaraan (`WNI` / `WNA`) |
| `pendidikan` | `VARCHAR(80)` | `NULL` | Pendidikan terakhir |
| `alamat` | `TEXT` | `NOT NULL` | Alamat lengkap |
| `rt` | `VARCHAR(5)` | `INDEX, NOT NULL` | Nomor RT (mis. `001`) |
| `rw` | `VARCHAR(5)` | `NULL` | Nomor RW (opsional) |
| `kel_desa` | `VARCHAR(100)` | `DEFAULT 'Tanjung Baru', NOT NULL` | Kelurahan / Desa sesuai e-KTP |
| `dusun` | `VARCHAR(60)` | `INDEX, NOT NULL` | Nama Dusun |
| `status_penduduk` | `ENUM('aktif','pindah','meninggal')` | `DEFAULT 'aktif'` | Status kependudukan |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 2. `users`
Akun autentikasi untuk seluruh 4 role (`masyarakat`, `rt_kadus`, `staf_desa`, `kepala_desa`).

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID akun |
| `masyarakat_id` | `BIGINT UNSIGNED` | `FK -> masyarakat.id (NULL ON DELETE), UNIQUE, NULL` | Relasi ke master masyarakat (wajib bagi `masyarakat`) |
| `nama` | `VARCHAR(150)` | `NOT NULL` | Nama tampilan akun |
| `nik` | `CHAR(16)` | `UNIQUE, NULL` | NIK akun (diisi untuk warga / perangkat jika ada) |
| `email` | `VARCHAR(150)` | `UNIQUE, NOT NULL` | Email login |
| `no_hp` | `VARCHAR(20)` | `NULL` | Nomor telepon/WhatsApp |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt |
| `role` | `ENUM('masyarakat','rt_kadus','staf_desa','kepala_desa')` | `INDEX, NOT NULL` | Kunci 4 role sistem |
| `wilayah_rt` | `VARCHAR(5)` | `NULL` | Wilayah RT tugas khusus `rt_kadus` |
| `wilayah_dusun` | `VARCHAR(60)` | `NULL` | Wilayah Dusun tugas khusus `rt_kadus` |
| `status_akun` | `ENUM('menunggu','aktif','nonaktif')` | `INDEX, DEFAULT 'menunggu'` | State machine aktivasi akun |
| `catatan_verifikasi` | `TEXT` | `NULL` | Catatan staf saat aktivasi/nonaktif |
| `verified_by` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | Staf pemverifikasi |
| `verified_at` | `TIMESTAMP` | `NULL` | Waktu verifikasi |
| `last_login_at` | `TIMESTAMP` | `NULL` | Waktu login terakhir pengguna |
| `remember_token` | `VARCHAR(100)` | `NULL` | Token remember sesi web |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 3. `jenis_surat`
Katalog dinamis jenis layanan surat (awal: `SKD`, `SKU`, `SKTM`, `SKBM`, `SPKK`, `SKL`, `SKM`).

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID jenis surat |
| `kode` | `VARCHAR(10)` | `UNIQUE, NOT NULL` | Kode singkat (`SKD`, `SKU`, dst.) |
| `nama` | `VARCHAR(150)` | `NOT NULL` | Nama resmi surat |
| `deskripsi` | `TEXT` | `NULL` | Penjelasan singkat untuk warga |
| `format_nomor` | `VARCHAR(120)` | `NOT NULL` | Pola penomoran otomatis |
| `syarat_lampiran` | `JSON` | `NOT NULL` | Daftar syarat berkas (nama, wajib, keterangan) |
| `skema_form` | `JSON` | `NOT NULL` | Definisi field dinamis formulir pengajuan |
| `template_pdf` | `VARCHAR(100)` | `NOT NULL` | Nama view Blade template DomPDF |
| `estimasi_hari` | `SMALLINT UNSIGNED` | `DEFAULT 2` | Perkiraan waktu layanan (hari kerja) |
| `aktif` | `BOOLEAN` | `DEFAULT TRUE` | Status ketersediaan layanan |
| `urutan` | `SMALLINT UNSIGNED` | `DEFAULT 0` | Urutan tampil katalog |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 4. `pengajuan_surat`
Transaksi utama permohonan surat warga beserta hasil penerbitan (nomor surat, QR token, kode cetak, PDF).

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID pengajuan |
| `kode_pengajuan` | `VARCHAR(30)` | `UNIQUE, NOT NULL` | Kode registrasi internal (mis. `REQ-2026-0001`) |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Akun warga pemohon |
| `masyarakat_id` | `BIGINT UNSIGNED` | `FK -> masyarakat.id (RESTRICT), NOT NULL` | Data masyarakat terkait |
| `jenis_surat_id` | `BIGINT UNSIGNED` | `FK -> jenis_surat.id (RESTRICT), NOT NULL` | Jenis surat diajukan |
| `keperluan` | `TEXT` | `NOT NULL` | Tujuan/keperluan pengajuan surat |
| `data_isian` | `JSON` | `NOT NULL` | Nilai isian dinamis sesuai `jenis_surat.skema_form` |
| `status` | `ENUM('menunggu_verifikasi','perlu_perbaikan','menunggu_persetujuan','disetujui','ditolak')` | `INDEX, DEFAULT 'menunggu_verifikasi'` | State machine pengajuan |
| `catatan_staf` | `TEXT` | `NULL` | Wajib diisi saat `perlu_perbaikan` |
| `catatan_kades` | `TEXT` | `NULL` | Wajib diisi saat `ditolak` |
| `diverifikasi_oleh` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | ID `staf_desa` |
| `diverifikasi_at` | `TIMESTAMP` | `NULL` | Waktu verifikasi staf |
| `disetujui_oleh` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | ID `kepala_desa` |
| `disetujui_at` | `TIMESTAMP` | `NULL` | Waktu persetujuan/penolakan kades |
| `nomor_surat` | `VARCHAR(120)` | `UNIQUE, NULL` | Nomor surat resmi (diisi saat `disetujui`) |
| `qr_token` | `CHAR(36)` | `UNIQUE, NULL` | UUID v4 untuk payload portabel `SIDTB:{qr_token}` |
| `kode_cetak` | `VARCHAR(10)` | `UNIQUE, NULL` | Kode cetak 6 karakter kapital untuk Fast-Print loket desa |
| `file_pdf_path` | `VARCHAR(255)` | `NULL` | Path relatif di `storage/app/private/surat_pdf/` |
| `dicetak_count` | `INT UNSIGNED` | `DEFAULT 0` | Jumlah cetak ulang di kantor desa (kompatibilitas API/legacy) |
| `dicetak_pada` | `TIMESTAMP` | `NULL` | Waktu cetak cepat QR terakhir di loket kantor desa |
| `dicetak_oleh` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | ID petugas (`staf_desa`) yang terakhir mencetak cepat QR |
| `jumlah_cetak` | `INT UNSIGNED` | `DEFAULT 0` | Jumlah total cetak cepat QR untuk audit UC-24 |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 5. `lampiran_surat`
Berkas persyaratan (KTP, KK, pengantar RT, dll.) yang disimpan di private storage.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID lampiran |
| `pengajuan_surat_id` | `BIGINT UNSIGNED` | `FK -> pengajuan_surat.id (CASCADE), NOT NULL` | Referensi pengajuan |
| `nama_syarat` | `VARCHAR(120)` | `NOT NULL` | Label syarat (mis. `Foto KTP`) |
| `nama_file_asli` | `VARCHAR(255)` | `NOT NULL` | Nama asli berkas ter-sanitasi |
| `file_path` | `VARCHAR(255)` | `NOT NULL` | Path pada `storage/app/private/lampiran_surat/` |
| `mime_type` | `VARCHAR(100)` | `NOT NULL` | MIME tervalidasi (`image/jpeg`, `image/png`, `application/pdf`) |
| `ukuran_byte` | `INT UNSIGNED` | `NOT NULL` | Ukuran file (maks 5.242.880 byte / 5 MB) |
| `uploaded_by` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Pengunggah |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 6. `riwayat_status_surat`
Jejak kronologis setiap perpindahan status pengajuan surat.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID riwayat |
| `pengajuan_surat_id` | `BIGINT UNSIGNED` | `FK -> pengajuan_surat.id (CASCADE), NOT NULL` | Referensi pengajuan |
| `status_lama` | `VARCHAR(40)` | `NULL` | Status sebelumnya (`NULL` saat pengajuan awal) |
| `status_baru` | `VARCHAR(40)` | `NOT NULL` | Status tujuan |
| `catatan` | `TEXT` | `NULL` | Catatan perubahan status |
| `aktor_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Pengguna yang melakukan aksi |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu kejadian |

---

### 7. `pengaduan`
Laporan aspirasi/keluhan warga beserta metadata disposisi ke RT/Kepala Dusun.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID pengaduan |
| `kode_pengaduan` | `VARCHAR(30)` | `UNIQUE, NOT NULL` | Kode tiket (mis. `ADU-2026-0001`) |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Pelapor (`masyarakat`) |
| `kategori` | `VARCHAR(60)` | `INDEX, NOT NULL` | Kategori (Infrastruktur, Kebersihan, Sosial, Keamanan, Layanan, Lainnya) |
| `judul` | `VARCHAR(160)` | `NOT NULL` | Judul singkat aduan |
| `deskripsi` | `TEXT` | `NOT NULL` | Kronologi/uraian aduan |
| `lokasi` | `VARCHAR(255)` | `NOT NULL` | Deskripsi lokasi kejadian |
| `rt` | `VARCHAR(5)` | `NULL` | RT lokasi |
| `dusun` | `VARCHAR(60)` | `NULL` | Dusun lokasi |
| `foto_awal_path` | `VARCHAR(255)` | `NULL` | Path foto laporan awal di `storage/app/private/pengaduan_bukti/` |
| `status` | `ENUM('baru','didisposisikan','diproses','selesai','ditolak')` | `INDEX, DEFAULT 'baru'` | State machine pengaduan |
| `ditugaskan_ke` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), INDEX, NULL` | Akun `rt_kadus` penerima disposisi |
| `didisposisikan_oleh` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | Akun `staf_desa` yang mendisposisikan |
| `didisposisikan_at` | `TIMESTAMP` | `NULL` | Waktu disposisi |
| `catatan_disposisi` | `TEXT` | `NULL` | Instruksi staf kepada RT/Kadus |
| `catatan_penolakan` | `TEXT` | `NULL` | Wajib diisi jika status `ditolak` |
| `selesai_at` | `TIMESTAMP` | `NULL` | Waktu penyelesaian |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 8. `tanggapan_pengaduan`
Riwayat komunikasi tindak lanjut staf maupun RT/Kepala Dusun beserta foto bukti penyelesaian.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID tanggapan |
| `pengaduan_id` | `BIGINT UNSIGNED` | `FK -> pengaduan.id (CASCADE), NOT NULL` | Referensi pengaduan |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Pembuat tanggapan (`staf_desa` / `rt_kadus` / `kepala_desa`) |
| `status_tujuan` | `VARCHAR(30)` | `NULL` | Status pengaduan setelah tanggapan ini |
| `pesan` | `TEXT` | `NOT NULL` | Isi tanggapan / laporan progres lapangan |
| `foto_penyelesaian_path` | `VARCHAR(255)` | `NULL` | Path foto bukti penyelesaian di `storage/app/private/pengaduan_bukti/` |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 9. `profil_desa`
Data identitas resmi Desa Tanjung Baru (digunakan juga pada kop surat PDF & halaman profil aplikasi).

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID profil (1 baris utama) |
| `nama_desa` | `VARCHAR(120)` | `NOT NULL` | `Desa Tanjung Baru` |
| `kode_desa` | `VARCHAR(30)` | `NULL` | Kode wilayah Kemendagri |
| `kecamatan` | `VARCHAR(100)` | `NOT NULL` | `Bahar Selatan` |
| `kabupaten` | `VARCHAR(100)` | `NOT NULL` | `Muaro Jambi` |
| `provinsi` | `VARCHAR(100)` | `NOT NULL` | `Jambi` |
| `kode_pos` | `VARCHAR(10)` | `NULL` | Kode pos |
| `alamat_kantor` | `TEXT` | `NOT NULL` | Alamat kantor desa |
| `telepon` | `VARCHAR(30)` | `NULL` | Kontak resmi |
| `email` | `VARCHAR(120)` | `NULL` | Email resmi desa |
| `jam_pelayanan` | `VARCHAR(160)` | `NULL` | Jam operasional loket desa |
| `nama_kepala_desa` | `VARCHAR(150)` | `NOT NULL` | Nama penandatangan resmi pada PDF surat |
| `nip_kepala_desa` | `VARCHAR(40)` | `NULL` | NIP/NIAP jika ada |
| `visi` | `TEXT` | `NULL` | Visi desa |
| `misi` | `TEXT` | `NULL` | Misi desa |
| `sejarah` | `TEXT` | `NULL` | Sejarah singkat desa |
| `luas_wilayah` | `VARCHAR(60)` | `NULL` | Luas wilayah |
| `batas_wilayah` | `JSON` | `NULL` | Batas utara, selatan, timur, barat |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | Terakhir diperbarui oleh |
| `updated_at` | `TIMESTAMP` | `NULL` | Waktu pembaruan terakhir (tanpa `created_at`) |

---

### 10. `informasi_publik`
Konten berita, pengumuman, agenda kegiatan, dan panduan layanan desa.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID artikel |
| `judul` | `VARCHAR(200)` | `NOT NULL` | Judul informasi |
| `slug` | `VARCHAR(220)` | `UNIQUE, NOT NULL` | Slug URL unik |
| `kategori` | `ENUM('berita','pengumuman','kegiatan','agenda','layanan')` | `INDEX, NOT NULL` | Kategori publikasi |
| `ringkasan` | `TEXT` | `NULL` | Ringkasan singkat daftar |
| `konten` | `LONGTEXT` | `NOT NULL` | Isi informasi publik |
| `gambar_path` | `VARCHAR(255)` | `NULL` | Path gambar sampul (opsional) |
| `status` | `ENUM('draft','terbit','arsip')` | `INDEX, DEFAULT 'terbit'` | Status publikasi |
| `tanggal_kegiatan` | `DATE` | `NULL` | Tanggal pelaksanaan (untuk kategori `agenda`) |
| `published_at` | `TIMESTAMP` | `INDEX, NULL` | Waktu terbit |
| `penulis_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Penulis (`staf_desa`) |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 11. `anggaran_desa`
Data transparansi Anggaran Pendapatan dan Belanja Desa (APBDes) per tahun anggaran.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID pos anggaran |
| `tahun` | `SMALLINT UNSIGNED` | `INDEX, NOT NULL` | Tahun anggaran (mis. `2025`, `2026`) |
| `jenis` | `ENUM('pendapatan','belanja','pembiayaan')` | `INDEX, NOT NULL` | Klasifikasi utama APBDes |
| `bidang` | `VARCHAR(150)` | `NOT NULL` | Bidang anggaran (mis. Penyelenggaraan Pemerintahan, Pembangunan Desa) |
| `uraian` | `VARCHAR(255)` | `NOT NULL` | Uraian kegiatan/pos |
| `anggaran` | `DECIMAL(15,2)` | `NOT NULL` | Pagu anggaran (Rupiah) |
| `realisasi` | `DECIMAL(15,2)` | `DEFAULT 0.00` | Realisasi penyerapan (Rupiah) |
| `sumber_dana` | `VARCHAR(100)` | `NULL` | Mis. DD, ADD, PADes, Bantuan Provinsi |
| `keterangan` | `TEXT` | `NULL` | Catatan tambahan |
| `status_publikasi` | `ENUM('draft','terbit')` | `INDEX, DEFAULT 'terbit'` | Status visibilitas publik APBDes |
| `created_by` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT), NOT NULL` | Pembuat data |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), NULL` | Pengubah terakhir |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |

---

### 12. `notifikasi`
Penyimpanan notifikasi pengguna yang dibaca oleh Web Portal dan mekanisme periodic polling + local notification Flutter.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID notifikasi |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (CASCADE), INDEX, NOT NULL` | Penerima notifikasi |
| `judul` | `VARCHAR(150)` | `NOT NULL` | Judul singkat notifikasi |
| `pesan` | `TEXT` | `NOT NULL` | Isi ringkas pesan |
| `tipe` | `VARCHAR(50)` | `INDEX, NOT NULL` | Mis. `surat_status`, `pengaduan_status`, `disposisi_baru`, `akun_verifikasi` |
| `referensi_tipe` | `VARCHAR(50)` | `NULL` | Nama entitas tujuan (`pengajuan_surat`, `pengaduan`, `informasi_publik`) |
| `referensi_id` | `BIGINT UNSIGNED` | `NULL` | ID entitas tujuan untuk deep-link halaman detail |
| `dibaca_at` | `TIMESTAMP` | `INDEX, NULL` | `NULL` berarti belum dibaca |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu notifikasi dibuat |

---

### 13. `log_aktivitas`
Audit trail aksi kritikal seluruh pengguna untuk akuntabilitas pemerintahan desa.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID log |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (NULL ON DELETE), INDEX, NULL` | Pelaku aksi |
| `aksi` | `VARCHAR(80)` | `INDEX, NOT NULL` | Mis. `surat.disetujui`, `pengaduan.didisposisikan`, `akun.diaktifkan` |
| `entitas` | `VARCHAR(80)` | `INDEX, NOT NULL` | Nama tabel/domain terkait |
| `entitas_id` | `BIGINT UNSIGNED` | `NULL` | ID record terdampak |
| `deskripsi` | `TEXT` | `NOT NULL` | Uraian manusiawi aksi |
| `data_konteks` | `JSON` | `NULL` | Snapshot ringkas non-sensitif (tanpa password/token) |
| `ip_address` | `VARCHAR(45)` | `NULL` | Alamat IP klien |
| `user_agent` | `VARCHAR(255)` | `NULL` | Identitas browser/perangkat |
| `created_at` | `TIMESTAMP` | `INDEX, NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu aktivitas |

---

### 14. `personal_access_tokens`
Tabel standar **Laravel Sanctum** untuk manajemen Bearer Token autentikasi aplikasi mobile.

| Kolom | Tipe | Constraint / Index | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID token |
| `tokenable_type` | `VARCHAR(255)` | `INDEX, NOT NULL` | Model pemilik (`App\Models\User`) |
| `tokenable_id` | `BIGINT UNSIGNED` | `INDEX, NOT NULL` | ID user pemilik |
| `name` | `VARCHAR(255)` | `NOT NULL` | Nama perangkat/sesi mobile |
| `token` | `VARCHAR(64)` | `UNIQUE, NOT NULL` | Hash SHA-256 token Sanctum |
| `abilities` | `TEXT` | `NULL` | Hak akses token |
| `last_used_at` | `TIMESTAMP` | `NULL` | Terakhir dipakai |
| `expires_at` | `TIMESTAMP` | `NULL` | Masa berlaku opsional |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar |
