# USER_FLOW.md — Alur Pengguna End-to-End & Koneksi Server Lokal

Dokumen ini memetakan alur kerja utama lintas Web Portal Admin dan Aplikasi Mobile Flutter, serta alur konfigurasi koneksi server lokal untuk kebutuhan pengujian dan sidang skripsi.

---

## 1. Alur Persuratan End-to-End (Pengajuan -> Perbaikan -> Persetujuan -> PDF / Fast-Print QR)

```text
[Masyarakat - Mobile]                 [Staf Desa - Web]                  [Kepala Desa - Web]
         |                                    |                                   |
1. Pilih 1 dari 7 Jenis Surat                 |                                   |
   Isi form dinamis + unggah KTP/KK           |                                   |
   POST /api/v1/surat                         |                                   |
   (status: menunggu_verifikasi) -----------> |                                   |
                                     2. Tinjau data & lampiran privat             |
                                        - Jika kurang lengkap:                    |
                                          Minta Perbaikan (wajib catatan_staf)    |
   <--- Notifikasi (perlu_perbaikan) -------- (status: perlu_perbaikan)           |
         |                                    |                                   |
3. Baca catatan_staf, ubah isian/lampiran     |                                   |
   POST /api/v1/surat/{id}/perbaikan          |                                   |
   (status: menunggu_verifikasi) -----------> |                                   |
                                     4. Berkas valid -> Teruskan ke Kades         |
                                        (status: menunggu_persetujuan) ---------> |
                                                                         5. Tinjau pengajuan:
                                                                            a) Tolak (wajib catatan_kades)
                                                                               -> status: ditolak
                                                                            b) Setujui -> status: disetujui
                                                                               Auto-generate:
                                                                               - nomor_surat unik
                                                                               - qr_token (UUID v4)
                                                                               - kode_cetak (6 char)
   <--- Notifikasi (disetujui) ----------------------------------------------- - PDF di private storage
         |                                    |
6a. Unduh PDF langsung di Mobile              |
    GET /api/v1/surat/{id}/pdf                |
6b. ATAU datang ke Kantor Desa & tunjukkan    |
    QR "SIDTB:{qr_token}" atau kode 6-char -> 7. Modul Cetak Cepat (Fast-Print QR):
                                                 Scan QR / ketik kode_cetak
                                                 -> Pratinjau & Cetak PDF Instan
                                                 -> dicetak_count++
```

### Verifikasi Keaslian Dokumen (Publik / Instansi Penerima)
- Pemindai/pengguna memindai QR `SIDTB:{qr_token}` atau memasukkan `kode_cetak` 6 karakter pada endpoint `GET /api/v1/verifikasi-dokumen/{kode}` (atau halaman verifikasi web).
- Sistem menampilkan status keaslian (`valid: true`), nomor surat, jenis surat, tanggal persetujuan, penandatangan, serta **nama dan NIK yang dimasking** (`1505********0001`).

---

## 2. Alur Pengaduan & Disposisi RT / Kepala Dusun

```text
[Masyarakat - Mobile]                 [Staf Desa - Web]                  [RT / Kadus - Mobile]
         |                                    |                                   |
1. Isi kategori, judul, lokasi,               |                                   |
   deskripsi + foto awal (opsional)           |                                   |
   POST /api/v1/pengaduan                     |                                   |
   (status: baru) --------------------------> |                                   |
                                     2. Tinjau pengaduan baru:                    |
                                        Jalur A (Disposisi Lapangan):             |
                                        Pilih rt_kadus (ditugaskan_ke) +          |
                                        catatan_disposisi                         |
                                        (status: didisposisikan) ---------------> |
                                                                         3. Notifikasi disposisi baru
                                                                            Buka GET /api/v1/rt/pengaduan
                                                                            Tinjau lokasi & foto awal
                                                                         4. Mulai penanganan:
                                                                            POST .../tindak-lanjut
   <--- Notifikasi (diproses) --------------------------------------------- (status: diproses + catatan)
                                                                         5. Selesai di lapangan:
                                                                            POST .../tindak-lanjut
                                                                            (status: selesai + catatan +
   <--- Notifikasi (selesai) <---------------------------------------------  WAJIB foto bukti lapangan)
         |
6. Warga melihat lini masa tanggapan
   & foto bukti penyelesaian

* Jalur B (Penanganan Langsung Staf):
  Staf Desa dapat langsung mengubah pengaduan `baru` -> `diproses` -> `selesai`
  atau `ditolak` (wajib catatan_penolakan) tanpa mendisposisikan ke `rt_kadus`.
```

---

## 3. Alur Publikasi Informasi Publik & Transparansi APBDes

1. **Publikasi Informasi (`staf_desa` — Web)**:
   - Staf membuat/menyunting profil desa (`profil_desa`) atau artikel berita/pengumuman/agenda (`informasi_publik`).
   - Saat status artikel diatur ke `terbit`, artikel langsung tersedia melalui `GET /api/v1/informasi-publik` dan `GET /api/v1/informasi-publik/{slug}` untuk aplikasi mobile `masyarakat` dan `rt_kadus`.
2. **Publikasi APBDes (`staf_desa` — Web)**:
   - Staf menginput pos pendapatan, belanja, dan pembiayaan beserta pagu anggaran dan realisasi per tahun anggaran (`anggaran_desa`).
   - Kepala Desa memantau ringkasan serapan di dashboard web; Masyarakat dan RT/Kadus melihat transparansi anggaran dan persentase realisasi per tahun melalui `GET /api/v1/anggaran-desa?tahun=`.

---

## 4. Alur Aktivasi Akun & Adaptive Dual-Shell Mobile

1. Warga melakukan registrasi di mobile (`POST /api/v1/auth/register`) -> NIK dicocokkan terhadap `masyarakat` -> akun dibuat dengan `status_akun = menunggu`.
2. Staf Desa memeriksa pendaftaran di Web Portal -> mengaktifkan akun (`menunggu` -> `aktif`) -> sistem membuat notifikasi dan audit log.
3. Pengguna login di aplikasi Flutter (`POST /api/v1/auth/login`):
   - Jika `role == masyarakat` -> diarahkan ke **Shell Masyarakat** (Beranda, Surat, Pengaduan, Info/APBDes, Profil).
   - Jika `role == rt_kadus` -> diarahkan ke **Shell RT / Kepala Dusun** (Beranda Wilayah, Disposisi Pengaduan, Info/APBDes, Profil).
   - Jika `role` adalah `staf_desa` / `kepala_desa` -> ditolak di mobile dengan pesan ramah agar login melalui Web Portal Admin.

---

## 5. Alur Notifikasi Polling & Heads-Up Lokal (Offline-Friendly)

1. Saat terjadi event (verifikasi surat, persetujuan Kades, disposisi RT/Kadus, atau update pengaduan), Service backend menulis baris baru di tabel `notifikasi`.
2. Aplikasi Flutter menjalankan timer polling berkala (mis. setiap 20–30 detik saat sesi aktif) ke `GET /api/v1/notifikasi`.
3. Jika ditemukan ID notifikasi belum dibaca yang lebih baru daripada ID terakhir yang dilihat lokal, Flutter memicu **`flutter_local_notifications`** (heads-up banner) dan memperbarui lencana (*badge*) jumlah belum dibaca.
4. Saat pengguna membuka item notifikasi, aplikasi memanggil `PATCH /api/v1/notifikasi/{id}/baca` dan menavigasi ke detail surat/pengaduan terkait.

---

## 6. Konfigurasi Alamat Server Lokal di Aplikasi Mobile

Aplikasi Flutter menyediakan layar **Pengaturan Server** (dapat diakses dari halaman Login maupun Profil) yang menyimpan `base_url` secara persisten, beserta tombol **"Uji Koneksi"**:

| Skenario Pengujian / Sidang | Alamat Server (`base_url`) | Prasyarat Koneksi |
|---|---|---|
| **Android Emulator** (`Medium_Phone_API_37.0`) | `http://10.0.2.2:8000` *(Default)* | Laravel jalan di host pada port `8000` (`php artisan serve --host=0.0.0.0 --port=8000`) |
| **HP Android Fisik via USB (`scrcpy` + `adb reverse`)** | `http://127.0.0.1:8000` | Jalankan `adb reverse tcp:8000 tcp:8000` saat USB debugging aktif |
| **HP Android Fisik via Wi-Fi / Hotspot LAN** | `http://<IP-LAN-LAPTOP>:8000` (mis. `http://192.168.1.10:8000`) | Laptop & HP berada di satu jaringan lokal; port `8000` diizinkan firewall lokal |
