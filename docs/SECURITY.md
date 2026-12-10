# SECURITY.md — Standar Keamanan & Privasi Data SID Tanjung Baru

Dokumen ini menetapkan kontrol keamanan wajib untuk melindungi data kependudukan (NIK, KK, lampiran KTP, dokumen surat resmi, dan laporan warga) pada Web Portal Admin maupun REST API Mobile.

---

## 1. Autentikasi & Penyimpanan Kredensial

1. **Hashing Kata Sandi**: Seluruh kata sandi disimpan menggunakan **bcrypt** (`Hash::make()` / cast `hashed` di Laravel). Kata sandi plaintext tidak pernah dicatat di log aplikasi maupun `log_aktivitas`.
2. **Web Portal Admin**:
   - Menggunakan autentikasi berbasis **Session** (`SESSION_DRIVER=file`) dengan regenerasi session ID saat login (`$request->session()->regenerate()`) dan invalidasi penuh saat logout.
   - Seluruh form mutasi data (`POST`, `PUT`, `PATCH`, `DELETE`) dilindungi **CSRF Token** (`@csrf`).
   - Cookie sesi dikonfigurasi `HttpOnly` dan `SameSite=Lax`.
3. **Mobile REST API**:
   - Menggunakan **Laravel Sanctum Bearer Token** (`personal_access_tokens`).
   - Pada Flutter, token wajib disimpan menggunakan **`flutter_secure_storage`** (Android Keystore / EncryptedSharedPreferences), bukan `SharedPreferences` polos.
   - Saat logout atau akun dinonaktifkan (`status_akun = nonaktif`), token terkait langsung dicabut (*revoked*).

---

## 2. Otorisasi, RBAC & Pemeriksaan Kepemilikan Data

1. **Middleware Role (Strict RBAC)**:
   - Setiap kelompok rute Web dan API dilindungi middleware pemeriksaan role terhadap 4 role terkunci (`masyarakat`, `rt_kadus`, `staf_desa`, `kepala_desa`) dan middleware pemeriksaan `status_akun === 'aktif'`.
   - Web Portal hanya mengizinkan `staf_desa` dan `kepala_desa`.
   - Endpoint operasional mobile hanya mengizinkan `masyarakat` dan `rt_kadus` sesuai shell masing-masing.
2. **Laravel Policies & Ownership Checks**:
   - **`PengajuanSuratPolicy`**: `masyarakat` hanya boleh melihat, memperbaiki (`perlu_perbaikan`), dan mengunduh PDF surat dengan `user_id === auth()->id()`. `staf_desa` dan `kepala_desa` memiliki akses sesuai tahap verifikasi/persetujuan.
   - **`PengaduanPolicy`**: `masyarakat` hanya boleh melihat pengaduan miliknya sendiri (`user_id === auth()->id()`). `rt_kadus` hanya boleh melihat dan menindaklanjuti pengaduan yang ditugaskan padanya (`ditugaskan_ke === auth()->id()`).
   - **`NotifikasiPolicy`**: Pengguna hanya boleh membaca dan menandai dibaca notifikasi dengan `user_id === auth()->id()`.
   - Pelanggaran kepemilikan atau role wajib mengembalikan `403 Forbidden` tanpa membocorkan eksistensi data privat.

---

## 3. Keamanan Unggahan Berkas & Private Storage

1. **Validasi Upload Ketat**:
   - Ukuran maksimal per berkas: **5 MB** (`max:5120` KB).
   - Ekstensi & MIME aktual (diperiksa via PHP `fileinfo` / `mimetypes`, bukan sekadar ekstensi nama file):
     * Lampiran Surat: `image/jpeg`, `image/png`, `application/pdf`.
     * Foto Pengaduan & Foto Bukti RT/Kadus: `image/jpeg`, `image/png`.
   - Nama file di disk digenerate acak (UUID/hash) sehingga mencegah path traversal (`../`) dan penimpaan berkas.
2. **Isolasi Private Storage**:
   - Seluruh lampiran KTP/KK, PDF surat terbit, foto pengaduan, dan foto bukti tindak lanjut **WAJIB** disimpan di `backend/storage/app/private/`.
   - Berkas di dalam `private/` tidak pernah di-symlink ke `public/storage/`.
   - Akses unduh/pratinjau wajib melalui controller terautentikasi yang mengecek Policy terlebih dahulu, lalu mengalirkan berkas dengan header `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`.

---

## 4. Privasi Verifikasi QR Publik (NIK & Nama Masking)

Endpoint publik `GET /api/v1/verifikasi-dokumen/{kode}` dan halaman verifikasi web hanya menampilkan metadata minimal pembuktian keaslian:
- **Masking NIK**: Hanya menampilkan 4 digit awal dan 4 digit akhir (contoh: `1505061205980001` -> `1505********0001`).
- **Masking Nama**: Menyamarkan sebagian karakter nama belakang/tengah untuk mencegah penambangan data pribadi publik (contoh: `Budi Santoso` -> `Budi S******`).
- **Dilarang Mengekspos**: Alamat lengkap, nomor KK, nomor HP, lampiran KTP/KK, atau tautan unduh PDF surat tanpa autentikasi pemilik/petugas.

---

## 5. Rate Limiting & Perlindungan Penyalahgunaan

- Login (`POST /api/v1/auth/login` & Web Login): dibatasi **maks 5–10 percobaan per menit per IP/identitas** untuk mencegah brute-force.
- Registrasi (`POST /api/v1/auth/register`): dibatasi **maks 5 permintaan per menit per IP**.
- Verifikasi QR Publik (`GET /api/v1/verifikasi-dokumen/{kode}`): dibatasi **maks 30 permintaan per menit per IP** untuk mencegah enumerasi `kode_cetak` 6 karakter.
- Seluruh endpoint API terautentikasi dilindungi throttle standar Laravel (`throttle:api`).

---

## 6. Audit Logging & Kebersihan Rahasia (Secret Hygiene)

1. **Audit Trail (`log_aktivitas`)**:
   - Mencatat setiap aksi penting: login/logout gagal-berhasil, perubahan status akun, verifikasi/perbaikan/persetujuan/penolakan surat, cetak cepat kantor desa, disposisi & penyelesaian pengaduan, perubahan data penduduk, serta perubahan APBDes.
   - Kolom `data_konteks` dilarang memuat `password`, `token`, atau konten file mentah.
2. **Kebersihan Rahasia & Data Uji**:
   - `.env`, kunci signing Android (`*.jks`, `*.keystore`), dan file dump `.sql` masuk `.gitignore` dan dilarang di-commit.
   - Repositori hanya menyimpan `.env.example` dengan nilai placeholder.
   - Seluruh data contoh/seeder menggunakan identitas fiktif berlabel `[DATA SIMULASI]` dan tidak boleh berisi NIK/KK warga asli Desa Tanjung Baru.
   - Operasi destruktif DB (`migrate:fresh`, `db:wipe`, `DROP TABLE`) dilarang dijalankan tanpa persetujuan eksplisit.
