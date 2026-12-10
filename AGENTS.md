# AGENTS.md — Aturan Permanen Coding Agent

Dokumen ini adalah panduan wajib bagi setiap AI coding agent dan developer yang bekerja di repositori **Sistem Informasi Desa Terintegrasi — Desa Tanjung Baru** (`sid-tanjung-baru`).

---

## 1. Identitas Proyek

- **Nama Sistem**: Sistem Informasi Desa Terintegrasi — Desa Tanjung Baru (`SID Tanjung Baru`)
- **Lokasi Instansi**: Desa Tanjung Baru, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi
- **Konteks Akademik**: Tugas Akhir / Skripsi S1 Teknik Informatika — Universitas Dinamika Bangsa (UNAMA) Jambi
- **Tujuan**: Mendigitalisasi layanan persuratan desa, pengaduan & disposisi lapangan RT/Kepala Dusun, informasi publik, serta transparansi APBDes dalam satu sistem terpusat (Web Portal Admin + 1 Aplikasi Mobile Android dengan 2 Adaptive Shells).

---

## 2. Daftar Periksa Wajib Sebelum Bekerja (Pre-Task Checklist)

Sebelum menulis atau mengubah kode/dokumen apa pun, agent **WAJIB**:
1. Membaca `docs/PROGRESS.md` untuk mengetahui Wave aktif dan riwayat pengerjaan terakhir.
2. Membaca dokumen spesifikasi terkait di folder `docs/` (`BLUEPRINT.md`, `REQUIREMENTS.md`, `DESIGN_SYSTEM.md`, `DATABASE.md`, `API_CONTRACT.md`, `USER_FLOW.md`, `SECURITY.md`, `TESTING.md`, `DECISIONS.md`).
3. Menjalankan `git status` (jika repositori Git sudah diinisialisasi) untuk memastikan kondisi workspace bersih.
4. **Tetap ketat di dalam ruang lingkup (scope) Wave yang diminta.** Jangan menginisialisasi proyek, menambah fitur, atau mengubah tabel di luar Wave yang sedang ditugaskan.

---

## 3. Aturan Arsitektur & Single Source of Business Logic

1. **Pusat Logika Bisnis**: Seluruh aturan bisnis (validasi transisi status, penomoran surat otomatis, pembuatan `qr_token` & `kode_cetak`, generasi PDF, disposisi pengaduan, pencatatan notifikasi, dan audit log) **WAJIB** ditempatkan di dalam `backend/app/Services/`.
2. **Controller Tipis (Thin Controllers)**:
   - **Web Controllers** (Laravel Blade + Session + CSRF) dan **API Controllers** (`/api/v1/*` + Laravel Sanctum Bearer Token) wajib memanggil Service yang sama.
   - Dilarang menduplikasi logika bisnis di antara Web Controller dan API Controller.
3. **Kunci 4 Role Sistem (Strict RBAC)**:
   - `masyarakat` — Mobile App (Adaptive Shell Masyarakat)
   - `rt_kadus` — Mobile App (Adaptive Shell RT / Kepala Dusun)
   - `staf_desa` — Web Portal Admin (Staf / Operator Desa)
   - `kepala_desa` — Web Portal Admin (Kepala Desa / Eksekutif)
   - Dilarang menambah atau mengganti nama role di luar 4 role tersebut.
4. **Kunci Skema Database (14 Tabel MySQL)**:
   - Struktur database terkunci pada tepat **14 tabel MySQL** sesuai `docs/DATABASE.md`.
   - Dilarang membuat tabel ringkasan/cache redundan (seperti `dashboard_stats` atau tabel rekap terpisah); seluruh statistik dihitung dari query data operasional nyata.
   - Aplikasi Flutter **DILARANG KERAS** terhubung langsung ke MySQL; seluruh komunikasi wajib melalui REST API `/api/v1/*`.

---

## 4. Aturan Offline, Portabilitas & Demo Sidang

Sistem harus dapat berjalan stabil 100% secara lokal (Laragon + Android Emulator / perangkat fisik via `adb reverse` atau LAN) tanpa ketergantungan internet:
1. **QR Code Tanpa `imagick`**: Pembuatan QR Code di backend wajib menggunakan format **SVG** atau ekstensi **PHP GD** (Laragon PHP 8.3 sudah mendukung `gd`). Jangan bergantung pada ekstensi `imagick`.
2. **Payload QR Portabel**:
   - Payload QR **WAJIB** menggunakan format portabel `SIDTB:{qr_token}` (UUID v4), didampingi `kode_cetak` 6 karakter alfanumerik huruf kapital.
   - **DILARANG** menyimpan alamat IP lokal sementara (seperti `http://192.168.x.x:8000/...` atau `http://10.0.2.2:8000/...`) ke dalam payload QR Code.
3. **Aset Font & Ikon Lokal**:
   - Font `Plus Jakarta Sans` dan ikon `Lucide Icons` **WAJIB** dibundel secara lokal di Web (`backend`) dan Mobile (`mobile`). Dilarang mengandalkan Google Fonts CDN atau CDN ikon eksternal saat runtime.
4. **Notifikasi Tanpa Firebase Wajib**:
   - Notifikasi menggunakan tabel MySQL `notifikasi` + periodic API polling di Flutter + `flutter_local_notifications` untuk menampilkan heads-up notification lokal.
   - Tidak boleh ada ketergantungan wajib terhadap Firebase Cloud Messaging (FCM) atau akses internet untuk demo.
5. **Konfigurasi Base URL Fleksibel di Mobile**:
   - Aplikasi mobile harus menyediakan pengaturan alamat server lokal yang dapat diubah (default `http://10.0.2.2:8000` untuk Android Emulator, mendukung `http://127.0.0.1:8000` via `adb reverse` + `scrcpy`, atau IP LAN lokal).

---

## 5. Aturan Private Storage & Keamanan Data

1. Seluruh dokumen sensitif — lampiran KTP/KK/pendukung surat, file PDF surat terbit, foto pengaduan, dan foto bukti tindak lanjut RT/Kadus — **WAJIB** disimpan di `backend/storage/app/private/`.
2. Akses baca/unduh berkas privat **WAJIB** melalui controller terautentikasi yang memverifikasi kepemilikan data (owner check) atau hak akses role (`staf_desa`, `kepala_desa`, `rt_kadus` yang ditugaskan).
3. Verifikasi dokumen publik (`/api/v1/verifikasi-dokumen/{kode}` atau halaman verifikasi) **WAJIB** melakukan masking pada NIK (contoh: `1505********0001`) dan tidak boleh membocorkan berkas KTP/KK maupun isi data sensitif warga.
4. Validasi upload wajib memeriksa MIME type aktual dan ukuran maksimal **5 MB** (`JPG`, `PNG`, `PDF` untuk lampiran surat; `JPG`, `PNG` untuk foto pengaduan/bukti).

---

## 6. Guardrails Sistem Desain (`Premium Natural x Modern Fresh`)

Ikuti spesifikasi token pada `docs/DESIGN_SYSTEM.md` secara ketat. Hal-hal berikut **DILARANG KERAS**:
- Gaya dashboard AI generik (kartu kaca transparan, widget penuh warna acak, dekorasi tak bermakna).
- Gradien berlebihan, efek glassmorphism, atau warna neon.
- Menggunakan emoji sebagai ikon antarmuka (wajib `Lucide Icons`, stroke `1.75px`).
- Ilustrasi atau ornamen literal pohon sawit, daun, atau vektor pertanian klise.
- Logo desa palsu buatan generatif (gunakan tipografi/monogram bersih atau aset resmi bila disediakan instansi).
- Angka statistik dashboard palsu/hardcoded (seluruh angka wajib berasal dari query database nyata).
- **Teks berwarna putih di atas latar `#83A65D` (Fresh)** — warna teks di atas `#83A65D` wajib `#222A23` demi kontras WCAG yang layak.

---

## 7. Aturan Keselamatan, Data & Kerahasiaan

1. **Dilarang Operasi Database Destruktif Tanpa Persetujuan Eksplisit**: Jangan pernah menjalankan `php artisan migrate:fresh`, `php artisan db:wipe`, `DROP DATABASE`, atau `DROP TABLE` tanpa persetujuan eksplisit pengguna.
2. **Dilarang Commit Rahasia & Data Pribadi Asli**: Jangan pernah meng-commit `.env`, API key, signing keystore, password produksi, atau NIK/KK warga asli.
3. **Pelabelan Data Demo**: Seluruh data seeder dan data uji wajib ditandai dengan jelas menggunakan label `[DATA SIMULASI]` pada deskripsi/nama uji atau dokumentasi seed agar tidak tertukar dengan data kependudukan asli.

---

## 8. Aturan Pelaporan Pasca-Tugas (Post-Task Reporting)

Setelah menyelesaikan setiap tugas atau Wave, agent **WAJIB**:
1. Menjalankan pengujian atau verifikasi yang relevan dengan Wave tersebut (PHPUnit/Pest, `flutter analyze`, `flutter test`, build check, atau audit file).
2. Memperbarui status pencapaian di `docs/PROGRESS.md`.
3. Melaporkan secara ringkas dan transparan:
   - Daftar file yang dibuat/diubah.
   - Perintah pengujian/verifikasi yang dijalankan beserta hasilnya.
   - Keterbatasan, catatan penting, atau langkah berikutnya yang masih tersisa.
