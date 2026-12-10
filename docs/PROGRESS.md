# PROGRESS.md — Pelacakan Implementasi 8 Wave

Dokumen ini melacak progres implementasi **SID Tanjung Baru** dari Wave 0 hingga Wave 8. Setiap agent wajib membaca dokumen ini sebelum memulai tugas dan memperbaruinya setelah menyelesaikan sebuah Wave.

---

## Ringkasan Status Wave

| Wave | Ruang Lingkup Utama | Status | Tanggal Selesai |
|---|---|---|---|
| **Wave 0** | Inisialisasi Workspace, Struktur Direktori (`.gitkeep`), `.gitignore`, `AGENTS.md`, `README.md`, dan 10 Dokumen Spesifikasi Permanen (`docs/*.md`) | **Selesai (Completed)** | 2026-12-10 |
| **Wave 1** | Backend Foundation: Setup Laravel di `backend/`, 14 Migrasi MySQL, Model & Relasi, Seeder `[DATA SIMULASI]`, Auth Web (Session+CSRF) & API (Sanctum), RBAC Middleware & Policies | Menunggu (Pending) | — |
| **Wave 2** | Core Services & Web Portal Admin Bagian 1: Layout `Premium Natural x Modern Fresh` (Plus Jakarta Sans & Lucide lokal), Master Penduduk, Verifikasi Akun, Profil Desa, Informasi Publik, & APBDes | Menunggu (Pending) | — |
| **Wave 3** | Layanan Persuratan End-to-End (Web + Services): 7 Jenis Surat Dinamis, Verifikasi Staf & Perbaikan, Persetujuan Kades (Auto Nomor Surat, `qr_token` UUID v4, `kode_cetak` 6-char, DomPDF + QR SVG/GD), Fast-Print QR Loket Desa, & Verifikasi Publik | Menunggu (Pending) | — |
| **Wave 4** | Layanan Pengaduan & Disposisi RT/Kadus, Notifikasi, Dashboard Eksekutif Real-Time, Rekap Laporan, Log Aktivitas, & Seluruh REST API `/api/v1/*` | Menunggu (Pending) | — |
| **Wave 5** | Mobile App Foundation (Flutter di `mobile/`): Theme `Premium Natural x Modern Fresh`, Aset Lokal Plus Jakarta Sans & Lucide, Pengaturan Server Lokal (`base_url`), Auth & Secure Storage, Adaptive Dual-Shell (`masyarakat` & `rt_kadus`) | Menunggu (Pending) | — |
| **Wave 6** | Mobile Feature Modules: Pengajuan & Perbaikan Surat, Kartu QR & Unduh PDF, Pengaduan Warga, Disposisi & Tindak Lanjut RT/Kadus (+ Foto Bukti), Informasi Publik & APBDes | Menunggu (Pending) | — |
| **Wave 7** | Mobile Polling Notifikasi + `flutter_local_notifications`, Pengujian Otomatis (Laravel Feature/Unit + Flutter Analyze/Test), & Eksekusi Matriks Black Box (`BB-01`–`BB-10`) | Menunggu (Pending) | — |
| **Wave 8** | Skrip Portable Local Setup (`scripts/`), Finalisasi Panduan Setup `README.md`, Verifikasi Seed Demo, Audit Keamanan & Kebersihan Repo, Kesiapan Demo Sidang | Menunggu (Pending) | — |

---

## Log Aktivitas Wave

### Wave 0 — Selesai (2026-12-10)
- Membuat placeholder direktori kosong agar terlacak Git:
  - `backend/.gitkeep`
  - `mobile/.gitkeep`
  - `scripts/.gitkeep`
- Membuat file root repositori:
  - `.gitignore` (Laravel, Flutter, OS/IDE, backup dumps/secrets, tetap mengizinkan `.env.example` dan `.gitkeep`)
  - `AGENTS.md` (aturan permanen agent, arsitektur, offline/portabilitas, desain, keamanan & pelaporan)
  - `README.md` (ringkasan proyek dalam Bahasa Indonesia, lingkungan terverifikasi, struktur repo, placeholder Portable Local Setup)
- Membuat 10 dokumen spesifikasi permanen di `docs/`:
  - `docs/BLUEPRINT.md`
  - `docs/REQUIREMENTS.md`
  - `docs/DESIGN_SYSTEM.md`
  - `docs/DATABASE.md`
  - `docs/API_CONTRACT.md`
  - `docs/USER_FLOW.md`
  - `docs/SECURITY.md`
  - `docs/TESTING.md`
  - `docs/DECISIONS.md`
  - `docs/PROGRESS.md`
- Guardrail Wave 0 dipatuhi: belum ada kode sumber Laravel/Flutter, belum menjalankan `composer create-project` / `flutter create` / `npm install`, dan tidak ada file `.env` berkredensial.

---

## Langkah Berikutnya
- **Wave 1**: Inisialisasi proyek Laravel di `backend/`, konfigurasi database MySQL 14 tabel (dengan `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`), migrasi, model, seeder `[DATA SIMULASI]`, autentikasi Web & Sanctum, serta middleware RBAC & Policies.
