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
*(Objek `meta` bersifat opsional dan disertakan pada endpoint daftar berpaginasi atau ringkasan seperti APBDes dan notifikasi.)*

### Format Respons Gagal / Validasi
```json
{
  "success": false,
  "message": "Validasi data gagal.",
  "errors": {
    "nik": ["NIK tidak ditemukan pada data kependudukan Desa Tanjung Baru."]
  }
}
```

### Kode Status HTTP Standar
- `200 OK` — Permintaan baca/ubah berhasil
- `201 Created` — Data baru berhasil dibuat
- `401 Unauthorized` — Token tidak ada, tidak valid, atau kedaluwarsa
- `403 Forbidden` — Role tidak sesuai, akun belum aktif/nonaktif, atau melanggar batas kepemilikan data
- `404 Not Found` — Data tidak ditemukan
- `422 Unprocessable Entity` — Validasi input atau pelanggaran state machine
- `429 Too Many Requests` — Melewati batas rate limiting

---

## 2. Daftar Endpoint `/api/v1/*`

### A. Auth & Profil

| Method | Endpoint | Akses | Deskripsi & Payload Ringkas |
|---|---|---|---|
| `POST` | `/api/v1/auth/register` | Publik (Rate-limited) | Registrasi warga (`nik`, `nama`, `email`, `no_hp`, `password`, `password_confirmation`). Mencocokkan NIK ke `penduduk`; status awal `menunggu`. |
| `POST` | `/api/v1/auth/login` | Publik (Rate-limited) | Login dengan `login` (email atau NIK), `password`, `device_name`. Menolak akun `menunggu`/`nonaktif` dan role web (`staf_desa`/`kepala_desa`) pada klien mobile. Mengembalikan `token` + objek `user` (termasuk `role`, `wilayah_rt`, `wilayah_dusun`). |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` | Mencabut token Sanctum aktif saat ini. |
| `GET` | `/api/v1/auth/me` | `auth:sanctum` | Mengembalikan data akun & ringkasan profil penduduk milik pengguna aktif. |
| `PUT` | `/api/v1/profile` | `auth:sanctum` | Memperbarui `nama`, `email`, `no_hp` pengguna aktif. |
| `PUT` | `/api/v1/password` | `auth:sanctum` | Mengubah kata sandi (`current_password`, `password`, `password_confirmation`). |

---

### B. Profil Desa & Informasi Publik

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/profil-desa` | Publik / Auth | Mengembalikan profil lengkap Desa Tanjung Baru (visi, misi, alamat, jam pelayanan, kepala desa, batas wilayah). |
| `GET` | `/api/v1/informasi-publik` | Publik / Auth | Daftar artikel berstatus `terbit` dengan paginasi. Query opsional: `?kategori=berita|pengumuman|agenda|layanan&q=<kata_kunci>&page=1`. |
| `GET` | `/api/v1/informasi-publik/{slug}` | Publik / Auth | Detail artikel informasi publik berdasarkan `slug`. |

---

### C. Transparansi APBDes

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/anggaran-desa?tahun=2026` | Publik / Auth | Mengembalikan daftar rincian pos APBDes pada `tahun` diminta (default tahun terbaru tersedia), daftar `tahun_tersedia`, serta ringkasan `meta` (`total_pendapatan`, `total_belanja`, `total_pembiayaan`, `total_realisasi`, `persentase_serapan`). |

---

### D. Layanan Persuratan (`role: masyarakat`)

| Method | Endpoint | Akses | Deskripsi & Field Penting |
|---|---|---|---|
| `GET` | `/api/v1/jenis-surat` | `auth:sanctum` | Daftar jenis surat aktif (`SKD`, `SKU`, `SKTM`, `SKBM`, `SPKK`, `SKL`, `SKM`) lengkap dengan `syarat_lampiran` & `skema_form`. |
| `GET` | `/api/v1/surat` | `auth:sanctum` (`masyarakat`) | Daftar pengajuan surat milik pengguna sendiri. Query opsional: `?status=&page=`. |
| `POST` | `/api/v1/surat` | `auth:sanctum` (`masyarakat`) | Buat pengajuan baru (`multipart/form-data`): `jenis_surat_id`, `keperluan`, `data_isian` (JSON/array), `lampiran[]`, `nama_syarat[]`. Maks 5 MB per berkas (`jpg`, `png`, `pdf`). |
| `GET` | `/api/v1/surat/{id}` | `auth:sanctum` (Owner Check) | Detail pengajuan surat: status terkini, `catatan_staf`, `catatan_kades`, `lampiran`, `riwayat_status`, `nomor_surat`, `qr_token`, `qr_payload` (`SIDTB:{qr_token}`), `kode_cetak` (6 karakter), dan flag `pdf_available`. |
| `POST` | `/api/v1/surat/{id}/perbaikan` | `auth:sanctum` (`masyarakat`, Owner Check) | Kirim ulang perbaikan saat status `perlu_perbaikan` (`multipart/form-data`): pembaruan `keperluan`, `data_isian`, serta penambahan/penggantian lampiran; mengubah status kembali ke `menunggu_verifikasi`. |
| `GET` | `/api/v1/surat/{id}/pdf` | `auth:sanctum` (Owner Check) | Streaming file PDF surat (`Content-Type: application/pdf`) dari `storage/app/private/` hanya bila status `disetujui`. |

---

### E. Verifikasi Keaslian Dokumen QR (Publik)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/verifikasi-dokumen/{kode}` | Publik (Rate-limited) | Memverifikasi keaslian dokumen berdasarkan `qr_token` (UUID v4), payload utuh `SIDTB:{qr_token}`, atau `kode_cetak` 6 karakter. |

**Contoh Respons `GET /api/v1/verifikasi-dokumen/{kode}` (200 OK)**:
```json
{
  "success": true,
  "message": "Dokumen resmi terverifikasi valid.",
  "data": {
    "valid": true,
    "status": "disetujui",
    "nomor_surat": "470/001/SKD/TB/XII/2026",
    "jenis_surat": "Surat Keterangan Domisili",
    "nama_pemohon": "Budi S******",
    "nik_masked": "1505********0001",
    "tanggal_disetujui": "2026-12-10T09:15:00+07:00",
    "penandatangan": "Kepala Desa Tanjung Baru",
    "instansi": "Pemerintah Desa Tanjung Baru, Kec. Bahar Selatan, Kab. Muaro Jambi"
  }
}
```
*(Tidak pernah mengembalikan NIK penuh, alamat lengkap, atau berkas lampiran KTP/KK.)*

---

### F. Pengaduan Warga (`role: masyarakat`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/pengaduan` | `auth:sanctum` (`masyarakat`) | Daftar pengaduan milik pengguna sendiri. Query opsional: `?status=&page=`. |
| `POST` | `/api/v1/pengaduan` | `auth:sanctum` (`masyarakat`) | Kirim pengaduan baru (`multipart/form-data`): `kategori`, `judul`, `deskripsi`, `lokasi`, `rt`, `dusun`, `foto_awal` (opsional, maks 5 MB `jpg`/`png`). |
| `GET` | `/api/v1/pengaduan/{id}` | `auth:sanctum` (Owner Check) | Detail pengaduan milik sendiri beserta seluruh `tanggapan` dan URL endpoint terautentikasi untuk foto awal & foto bukti penyelesaian. |

---

### G. Disposisi & Tindak Lanjut RT / Kepala Dusun (`role: rt_kadus`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/rt/pengaduan` | `auth:sanctum` (`rt_kadus`) | Daftar pengaduan yang didisposisikan kepada akun `rt_kadus` aktif (`ditugaskan_ke = auth()->id()`). Query opsional: `?status=didisposisikan|diproses|selesai&page=`. |
| `POST` | `/api/v1/rt/pengaduan/{id}/tindak-lanjut` | `auth:sanctum` (`rt_kadus`, Assigned Check) | Memperbarui progres tindak lanjut (`multipart/form-data`): `status_tujuan` (`diproses` atau `selesai`), `pesan` (wajib), dan `foto_bukti` (**wajib** saat `status_tujuan = selesai`, maks 5 MB `jpg`/`png`). |

---

### H. Notifikasi & Akses Media Privat (`auth:sanctum`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/notifikasi` | `auth:sanctum` | Daftar notifikasi milik pengguna sendiri (terbaru di atas) + `meta.unread_count` untuk periodic polling dan `flutter_local_notifications`. |
| `PATCH` | `/api/v1/notifikasi/{id}/baca` | `auth:sanctum` (Owner Check) | Menandai notifikasi tertentu telah dibaca (`dibaca_at = now()`). |
| `GET` | `/api/v1/media/pengaduan/{id}/foto` | `auth:sanctum` (Owner / Assigned RT) | Streaming aman foto awal pengaduan dari `storage/app/private/`. |
| `GET` | `/api/v1/media/tanggapan/{id}/foto` | `auth:sanctum` (Owner / Assigned RT) | Streaming aman foto bukti penyelesaian dari `storage/app/private/`. |
| `GET` | `/api/v1/media/lampiran/{id}` | `auth:sanctum` (Owner Check) | Streaming aman berkas lampiran surat milik pemohon dari `storage/app/private/`. |
