# DESIGN_SYSTEM.md — Sistem Desain "Premium Natural x Modern Fresh"

Dokumen ini menjadi acuan visual tunggal untuk Web Portal Admin (Laravel Blade + Tailwind CSS) dan Aplikasi Mobile Android (Flutter) pada **SID Tanjung Baru**.

Karakter visual yang dibangun: **tenang, terpercaya, hangat, rapi secara editorial, bersih khas layanan publik modern** — memadukan warna hutan/tanah organik yang matang dengan aksen hijau segar yang terkendali.

---

## 1. Token Warna (Color Tokens)

### A. Palet Utama & Netral Hangat

| Token | Hex | Peran Penggunaan | Aturan Kontras / Catatan |
|---|---|---|---|
| `color-primary` | `#263D2D` | Tombol primer, sidebar/app-bar utama, fokus aktif, elemen identitas utama | Teks di atasnya: `#FFFDF7` / putih |
| `color-primary-hover` | `#1D3023` | Status hover/pressed tombol dan tautan primer | Teks di atasnya: `#FFFDF7` / putih |
| `color-secondary` | `#657B51` | Aksi sekunder, tab aktif lembut, aksen grafik utama kedua | Teks di atasnya: `#FFFDF7` (untuk teks besar/tombol tebal) |
| `color-fresh` | `#83A65D` | Penanda highlight segar, progress bar positif, indikator aktif | **WAJIB teks `#222A23` — DILARANG KERAS teks putih di atas `#83A65D`** |
| `color-accent` | `#AE8546` | Aksen emas bumi (*limited use*: garis aksen tipis, penanda prioritas halus) | Gunakan hemat (< 5% layar) |
| `color-warm-accent` | `#D98B48` | Penanda kategori hangat / seri grafik komplementer | Gunakan hemat pada elemen data atau highlight terukur |
| `color-earth-fiber` | `#938572` | Garis pemisah dekoratif halus, teks metadata non-kritis, ikon sekunder | Bukan untuk teks isi panjang |
| `color-bg` | `#F6F3EB` | Latar halaman utama (*canvas background*) | Menghindari putih silau murni |
| `color-surface` | `#FFFDF7` | Kartu, tabel, modal, form input, bottom sheet | Kontras lembut terhadap `#F6F3EB` |
| `color-surface-muted` | `#EFECE3` | Header tabel, input disabled, pill netral, latar skeleton | Permukaan sekunder tanpa bayangan berat |
| `color-border` | `#DED9CB` | Border 1px kartu, input, pemisah baris tabel | Gunakan border tipis daripada drop-shadow tebal |
| `color-text-primary` | `#222A23` | Judul, teks utama, angka metrik, teks di atas `#83A65D` | Kontras tinggi di atas `#F6F3EB` & `#FFFDF7` |
| `color-text-secondary` | `#6D7065` | Subjudul, caption, label bantu, placeholder input | Tetap terbaca jelas di atas `#FFFDF7` |

### B. Badge Status Semantik (Semantic Status Badges)

Seluruh badge berdesain lembut (*soft tinted surface* + teks gelap kontras tinggi + border halus opsional, radius `8px`):

| Semantik | Background | Text | Pemetaan Status Domain |
|---|---|---|---|
| **Success** | `#EAF3EC` | `#235334` | Akun `aktif`, Surat `disetujui`, Pengaduan `selesai`, Info `terbit` |
| **Warning** | `#FDF4E3` | `#855712` | Akun `menunggu`, Surat `menunggu_verifikasi`, Surat `perlu_perbaikan`, Pengaduan `baru` |
| **Danger** | `#FCECEB` | `#9A2E2A` | Akun `nonaktif`, Surat `ditolak`, Pengaduan `ditolak` |
| **Info** | `#EBF3FA` | `#234B6E` | Surat `menunggu_persetujuan`, Pengaduan `didisposisikan`, Pengaduan `diproses` |
| **Neutral** | `#EFECE3` | `#52574C` | Info `draft` / `arsip`, kategori umum, label non-status |

---

## 2. Tipografi (`Plus Jakarta Sans` — Bundel Lokal)

- **Font Family**: `'Plus Jakarta Sans', system-ui, -apple-system, sans-serif`
- **Distribusi**: File `.woff2` (Web) dan `.ttf` (Flutter) dibundel lokal di dalam proyek (weight `400 Regular`, `500 Medium`, `600 SemiBold`, `700 Bold`). Dilarang memuat Google Fonts dari CDN saat runtime.
- **Angka Tabular**: Gunakan `font-variant-numeric: tabular-nums` (Web) dan `FontFeature.tabularFigures()` (Flutter) pada tabel, kode cetak, nomor surat, dan angka APBDes.

| Skala | Ukuran (Web / Mobile) | Line Height | Weight | Penggunaan |
|---|---|---|---|---|
| `Display / Page Title` | `24px` / `22sp` | `1.3` | `700` | Judul halaman utama |
| `Section Heading` | `18px` / `18sp` | `1.35` | `600` | Judul bagian / kartu utama |
| `Card Title` | `16px` / `16sp` | `1.4` | `600` | Judul item daftar / modal |
| `Body Regular` | `14px` / `14sp` | `1.55` | `400` | Teks isi, paragraf, nilai tabel |
| `Body Medium / Label` | `14px` / `14sp` | `1.4` | `500–600` | Label form, tombol, item menu |
| `Caption / Metadata` | `12px` / `12sp` | `1.45` | `500` | Tanggal, badge status, helper text |

---

## 3. Ikonografi (`Lucide Icons` — Bundel Lokal)

- **Set Ikon**: **Lucide Icons** di Web (SVG lokal / komponen Blade) dan Mobile (paket ikon lokal `lucide_icons` / aset lokal Flutter).
- **Stroke Width**: Tetap **1.75px** untuk konsistensi visual.
- **Ukuran Standar**: `16px` (inline/badge), `20px` (tombol/sidebar/navigasi), `24px` (header/empty state kecil).
- **Larangan**: Dilarang memakai emoji Unicode sebagai ikon UI (mis. 📄, 🏠, ✅, 🔔).

---

## 4. Spasi, Radius, Elevasi & Transisi

- **Skala Spasi (px / dp)**: `4`, `8`, `12`, `16`, `24`, `32`, `48` (kelipatan 4/8 yang disiplin).
- **Border Radius**:
  - `8px`: Input teks, tombol, dropdown, badge/chip status.
  - `12px`: Kartu konten, dialog/modal, bottom sheet, kotak alert.
  - `16px`: Panel ringkasan utama (*hero summary panel*), kartu QR Cetak Cepat.
- **Elevasi**: Utamakan batas 1px `#DED9CB` di atas `#FFFDF7` dan bayangan ultra-halus (`0 1px 2px rgba(34, 42, 35, 0.05)`) alih-alih drop shadow tebal.
- **Transisi**: Durasi `150ms–220ms` dengan kurva `ease-out` (untuk hover tombol, transisi tab, buka/tutup modal, dan perubahan state).

---

## 5. Empat Status UI Wajib (4 Mandatory UI States)

Setiap halaman daftar, detail, dan dashboard di Web maupun Mobile **WAJIB** menangani keempat kondisi berikut dengan rapi:

1. **Loading State**: Skeleton block berwarna `#EFECE3` dengan animasi halus (atau indikator progres ringkas saat submit form; cegah double-submit dengan menonaktifkan tombol).
2. **Empty State**: Ikon Lucide netral (`#6D7065`), pesan singkat yang jelas dalam Bahasa Indonesia, dan satu tombol aksi relevan (mis. "Ajukan Surat Pertama").
3. **Error State**: Kotak peringatan berlatar `#FCECEB` teks `#9A2E2A` yang menjelaskan sebab masalah secara manusiawi disertai tombol **"Coba Lagi"** (dan pada mobile, pintasan ke pengaturan alamat server bila gagal terhubung).
4. **Success State**: Umpan balik konfirmasi singkat (*toast/snackbar* atau banner `#EAF3EC` / `#235334`) sekaligus pembaruan data/status secara langsung tanpa membingungkan pengguna.

---

## 6. Daftar Larangan Keras (Strict Forbidden List)

Pelanggaran terhadap daftar berikut tidak dapat diterima dalam review kode maupun UI:
1. **Dilarang** membuat dashboard AI generik (tampilan gelap futuristik, widget warna-warni acak, kartu KPI berkilau).
2. **Dilarang** menggunakan gradien berlebihan pada latar halaman, kartu, atau tombol utama.
3. **Dilarang** menggunakan efek *glassmorphism* (`backdrop-blur` transparan di atas latar bermotif).
4. **Dilarang** menggunakan warna neon atau saturasi ekstrem.
5. **Dilarang** memakai emoji sebagai ikon antarmuka.
6. **Dilarang** memasang ilustrasi atau ornamen literal pohon sawit, daun melengkung, atau vektor perkebunan klise.
7. **Dilarang** membuat/menempelkan logo desa palsu hasil generatif; gunakan tipografi/monogram bersih bertuliskan `SID Tanjung Baru` kecuali instansi menyerahkan lambang resmi.
8. **Dilarang** menampilkan angka statistik dashboard palsu atau hardcoded; seluruh angka wajib berasal dari query database aktual.
9. **Dilarang** menempatkan teks warna putih di atas latar `#83A65D` (Fresh); teks di atas `#83A65D` wajib `#222A23`.
