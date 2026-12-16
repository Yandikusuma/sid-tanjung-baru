# API_CONTRACT.md — Kontrak REST API `/api/v1/*`

Seluruh komunikasi Aplikasi Mobile Flutter dan verifikasi publik terhadap backend Laravel wajib mengikuti kontrak REST API di bawah prefix `/api/v1`.

---

## 1. Standar Envelope JSON & Header

### Header Wajib
- `Accept: application/json`
- `Authorization: Bearer <sanctum_token>` (untuk seluruh endpoint terautentikasi)
- `Content-Type: application/json` (atau `multipart/form-data` untuk endpoint dengan unggahan berkas)

### Format Respons Sukses
```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": {},
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3
  }
}
```
*(Objek `meta` disertakan pada endpoint daftar berpaginasi atau ringkasan seperti disposisi RT/Kadus.)*

### Format Respons Gagal / Validasi
```json
{
  "success": false,
  "message": "Data masukan tidak valid.",
  "errors": {
    "nik": ["NIK harus tepat 16 digit angka."]
  }
}
```

### Kode Status HTTP & Rate Limiting
- `200 OK` / `201 Created` — Permintaan berhasil
- `401 Unauthorized` — Token tidak ada, tidak valid, atau kedaluwarsa (JSON, tanpa HTML redirect)
- `403 Forbidden` — Role tidak sesuai, akun `menunggu`/`nonaktif`, atau melanggar kepemilikan/penugasan data
- `404 Not Found` — Data tidak ditemukan atau masih berstatus `draft`
- `422 Unprocessable Entity` — Validasi input atau pelanggaran state machine
- `429 Too Many Requests` — Melewati batas rate limiting (`api-auth`: `5/menit`, `api-verify`: `30/menit`, `api-general`: `60/menit`)

---

## 2. Daftar Endpoint `/api/v1/*`

### A. Health Check & Tes Koneksi Server

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/health` | Publik | Mengembalikan status `ok`, `app_name`, `timezone` (`Asia/Jakarta`), dan `server_time` untuk fitur "Tes Koneksi Server" di Flutter. |

---

### B. Auth & Profil (`UC-01`, `UC-02`, `UC-03`)

| Method | Endpoint | Akses | Deskripsi & Payload Ringkas |
|---|---|---|---|
| `POST` | `/api/v1/auth/register` | Publik (`api-auth` 5/min) | Registrasi warga (`nik` 16 digit, `nama`, `email`, `no_hp`, `password`, `password_confirmation`). Membuat `role = masyarakat`, `status_akun = menunggu`, auto-link `masyarakat_id` bila NIK cocok, dan menotifikasi `staf_desa`. |
| `POST` | `/api/v1/auth/login` | Publik (`api-auth` 5/min) | Login dengan `identifier` (email atau NIK 16 digit; mendukung alias `email`/`login`), `password`, `device_name`. Menolak `staf_desa`/`kepala_desa` (`403`) dan akun `menunggu`/`nonaktif` (`403`). Mengembalikan `token`, `token_type`, dan `user` (termasuk `masyarakat`). |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Mencabut token Sanctum aktif saat ini dan mencatat audit log. |
| `GET` | `/api/v1/auth/me` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Mengembalikan objek `user` (beserta ringkasan `masyarakat`) dan `unread_notifications_count`. |
| `PUT` | `/api/v1/auth/profile` *(alias `/api/v1/profile`)* | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Memperbarui `nama` dan `no_hp` pengguna aktif (tidak menerima `role`/`status_akun`). |
| `PUT` | `/api/v1/auth/password` *(alias `/api/v1/password`)* | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Mengubah kata sandi (`current_password`, `password`, `password_confirmation`). |

---

### C. Verifikasi Keaslian Dokumen QR (Publik — `UC-09`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/verifikasi-dokumen/{kode}` | Publik (`api-verify` 30/min) | Memverifikasi keaslian dokumen berdasarkan `SIDTB:{qr_token}`, UUID `qr_token`, atau `kode_cetak` (`TB-XXXXXX` / 6 karakter). Mengembalikan status valid/tidak valid dengan `nik_masked` (`1505********0003`) dan `nama_pemohon_masked` (`B*** S******`). |

---

### D. Profil Desa & Informasi Publik (`UC-04`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/profil-desa` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Mengembalikan profil lengkap Desa Tanjung Baru (visi, misi, alamat, jam pelayanan, kepala desa, batas wilayah). |
| `GET` | `/api/v1/informasi-publik` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Daftar artikel berstatus `terbit` dengan paginasi. Query: `?jenis=berita|pengumuman|kegiatan&search=&per_page=` (termasuk `gambar_url` mengarah ke `/media/informasi/{id}`). |
| `GET` | `/api/v1/informasi-publik/{slug}` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Detail artikel berstatus `terbit` berdasarkan `slug` (`404` bila masih `draft`). |

---

### E. Transparansi APBDes (`UC-05`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/anggaran-desa?tahun=2026` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Mengembalikan `tahun`, `tahun_tersedia`, `summary` (`total_pendapatan_anggaran`, `total_pendapatan_realisasi`, `total_belanja_anggaran`, `total_belanja_realisasi`, `persentase_realisasi`), `per_bidang`, dan rincian `items` yang berstatus `terbit` saja. |

---

### F. Layanan Persuratan Warga (`UC-06`, `UC-07` — Strict `role:masyarakat`)

| Method | Endpoint | Akses | Deskripsi & Field Penting |
|---|---|---|---|
| `GET` | `/api/v1/jenis-surat` | `auth:sanctum` (`masyarakat`) | Daftar jenis surat aktif lengkap dengan `syarat_lampiran`, `skema_form`, dan `estimasi_hari`. |
| `GET` | `/api/v1/surat` | `auth:sanctum` (`masyarakat`) | Daftar pengajuan surat milik warga sendiri (filter `?status=&per_page=`, paginasi). |
| `POST` | `/api/v1/surat` | `auth:sanctum` (`masyarakat`) | Buat pengajuan baru (`multipart/form-data`): `jenis_surat_id`, `keperluan`, `data_isian`, `lampiran[]` (JPG/PNG/PDF maks 5 MB), `nama_syarat[]`. |
| `GET` | `/api/v1/surat/{surat}` | `auth:sanctum` (`masyarakat`, Owner Check) | Detail pengajuan lengkap dengan `riwayat_status`, `lampiran`, `catatan_staf`, `catatan_kades`, serta bila `disetujui`: `nomor_surat`, `qr_token`, `kode_cetak`, `qr_payload` (`SIDTB:{qr_token}`), `tanggal_terbit`, `pdf_available`, `pdf_url`. |
| `POST` | `/api/v1/surat/{surat}/perbaikan` | `auth:sanctum` (`masyarakat`, Owner Check) | Kirim ulang perbaikan saat status `perlu_perbaikan` (`multipart/form-data`); mengembalikan status ke `menunggu_verifikasi`. |
| `GET` | `/api/v1/surat/{surat}/pdf` | `auth:sanctum` (`masyarakat`, Owner Check) | Streaming berkas PDF resmi (`application/pdf`) dari `storage/app/private/surat_pdf/` hanya bila `status === disetujui`. |
| `GET` | `/api/v1/surat/lampiran/{lampiran}` | `auth:sanctum` (`masyarakat`, Owner Check) | Streaming aman berkas lampiran milik pemohon dari `storage/app/private/lampiran_surat/`. |

---

### G. Pengaduan Warga (`UC-08` — Strict `role:masyarakat`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/pengaduan` | `auth:sanctum` (`masyarakat`) | Daftar pengaduan milik warga sendiri (filter `?status=&kategori=&per_page=`, paginasi). |
| `POST` | `/api/v1/pengaduan` | `auth:sanctum` (`masyarakat`) | Kirim pengaduan baru (`multipart/form-data`): `kategori`, `judul`, `deskripsi`, `lokasi`, `rt`, `dusun`, `foto_bukti` (opsional, JPG/PNG maks 5 MB). |
| `GET` | `/api/v1/pengaduan/{pengaduan}` | `auth:sanctum` (`masyarakat`, Owner Check) | Detail pengaduan milik sendiri lengkap dengan kronologi `tanggapan`, petugas ditugaskan, dan URL foto privat terautentikasi. |

---

### H. Disposisi & Tindak Lanjut RT / Kepala Dusun (`UC-11` — Strict `role:rt_kadus`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/rt/pengaduan` | `auth:sanctum` (`rt_kadus`) | Daftar disposisi khusus milik `rt_kadus` aktif (`ditugaskan_ke === user.id`), dilengkapi `meta.summary` (`aktif`, `selesai`). |
| `GET` | `/api/v1/rt/pengaduan/{pengaduan}` | `auth:sanctum` (`rt_kadus`, Assigned Check) | Detail disposisi pengaduan (`403` jika bukan ditugaskan kepadanya). |
| `POST` | `/api/v1/rt/pengaduan/{pengaduan}/tindak-lanjut` | `auth:sanctum` (`rt_kadus`, Assigned Check) | Tindak lanjut lapangan (`multipart/form-data`): `status` (`diproses` atau `selesai`), `isi_tanggapan` (alias `pesan`), `foto_penyelesaian` (alias `foto_bukti` — **wajib** saat `selesai`, JPG/PNG maks 5 MB). |

---

### I. Media Privat Pengaduan & Notifikasi (`UC-10`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/pengaduan/{pengaduan}/foto-bukti` | `auth:sanctum` (Pelapor / Assigned `rt_kadus`) | Streaming aman foto bukti awal pengaduan dari `storage/app/private/pengaduan_bukti/` (`403` untuk pihak lain). |
| `GET` | `/api/v1/pengaduan/tanggapan/{tanggapan}/foto` | `auth:sanctum` (Pelapor / Assigned `rt_kadus`) | Streaming aman foto bukti penyelesaian dari `storage/app/private/pengaduan_bukti/` (`403` untuk pihak lain). |
| `GET` | `/api/v1/notifikasi` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Daftar notifikasi milik sendiri + `unread_count` + `latest_id`; mendukung incremental polling `?after_id={id}&limit=30` untuk heads-up `flutter_local_notifications`. |
| `PATCH` | `/api/v1/notifikasi/{notifikasi}/baca` | `auth:sanctum` (Owner Check) | Menandai satu notifikasi telah dibaca (`403` untuk notifikasi milik orang lain). |
| `PATCH` | `/api/v1/notifikasi/baca-semua` | `auth:sanctum` (`masyarakat`, `rt_kadus`) | Menandai seluruh notifikasi pengguna aktif sebagai telah dibaca. |
