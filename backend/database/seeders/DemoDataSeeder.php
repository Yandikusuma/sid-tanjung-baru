<?php

namespace Database\Seeders;

use App\Models\AnggaranDesa;
use App\Models\InformasiPublik;
use App\Models\JenisSurat;
use App\Models\LogAktivitas;
use App\Models\Masyarakat;
use App\Models\Notifikasi;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\RiwayatStatusSurat;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $demoPassword = Hash::make('Simulasi123!');

        // 1. Penduduk Sintetis [DATA SIMULASI]
        $pendudukData = [
            [
                'nik' => '1505000000000001',
                'no_kk' => '1505990000000001',
                'nama_lengkap' => 'Slamet Riyadi [DATA SIMULASI]',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Muaro Jambi',
                'tanggal_lahir' => '1980-04-12',
                'agama' => 'Islam',
                'status_perkawinan' => 'Kawin',
                'pekerjaan' => 'Kepala Dusun / Wiraswasta',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Melati RT 001 Dusun I, Desa Tanjung Baru',
                'rt' => '001',
                'rw' => '001',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun I',
                'status_penduduk' => 'aktif',
            ],
            [
                'nik' => '1505000000000002',
                'no_kk' => '1505990000000002',
                'nama_lengkap' => 'M. Yusuf Pratama [DATA SIMULASI]',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Jambi',
                'tanggal_lahir' => '1984-09-21',
                'agama' => 'Islam',
                'status_perkawinan' => 'Kawin',
                'pekerjaan' => 'Kepala Dusun / Petani',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Kenanga RT 003 Dusun II, Desa Tanjung Baru',
                'rt' => '003',
                'rw' => '002',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun II',
                'status_penduduk' => 'aktif',
            ],
            [
                'nik' => '1505000000000003',
                'no_kk' => '1505990000000003',
                'nama_lengkap' => 'Budi Santoso [DATA SIMULASI]',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Bahar Selatan',
                'tanggal_lahir' => '1992-05-14',
                'agama' => 'Islam',
                'status_perkawinan' => 'Kawin',
                'pekerjaan' => 'Wiraswasta',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Flamboyan RT 001 Dusun I, Desa Tanjung Baru',
                'rt' => '001',
                'rw' => '001',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun I',
                'status_penduduk' => 'aktif',
            ],
            [
                'nik' => '1505000000000004',
                'no_kk' => '1505990000000004',
                'nama_lengkap' => 'Siti Aminah [DATA SIMULASI]',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Muaro Jambi',
                'tanggal_lahir' => '1995-11-03',
                'agama' => 'Islam',
                'status_perkawinan' => 'Belum Kawin',
                'pekerjaan' => 'Pedagang UMKM',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'D3/S1',
                'alamat' => '[DATA SIMULASI] Jl. Anggrek RT 003 Dusun II, Desa Tanjung Baru',
                'rt' => '003',
                'rw' => '002',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun II',
                'status_penduduk' => 'aktif',
            ],
            [
                'nik' => '1505000000000005',
                'no_kk' => '1505990000000005',
                'nama_lengkap' => 'Ahmad Fauzi [DATA SIMULASI]',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Jambi',
                'tanggal_lahir' => '1998-02-18',
                'agama' => 'Islam',
                'status_perkawinan' => 'Belum Kawin',
                'pekerjaan' => 'Karyawan Swasta',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Cempaka RT 002 Dusun I, Desa Tanjung Baru',
                'rt' => '002',
                'rw' => '001',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun I',
                'status_penduduk' => 'aktif',
            ],
            [
                'nik' => '1505000000000006',
                'no_kk' => '1505990000000006',
                'nama_lengkap' => 'Dewi Lestari [DATA SIMULASI]',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Muaro Jambi',
                'tanggal_lahir' => '2000-07-25',
                'agama' => 'Islam',
                'status_perkawinan' => 'Belum Kawin',
                'pekerjaan' => 'Mahasiswa',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Mawar RT 004 Dusun II, Desa Tanjung Baru (Tersedia untuk uji registrasi baru)',
                'rt' => '004',
                'rw' => '002',
                'kel_desa' => 'Tanjung Baru',
                'dusun' => 'Dusun II',
                'status_penduduk' => 'aktif',
            ],
        ];

        $masyarakatMap = [];
        foreach ($pendudukData as $row) {
            $masyarakatMap[$row['nik']] = Masyarakat::updateOrCreate(
                ['nik' => $row['nik']],
                $row
            );
        }

        // 2. Akun Demo 4 Role [DATA SIMULASI]
        $kades = User::updateOrCreate(
            ['email' => 'kades@tanjungbaru.test'],
            [
                'masyarakat_id' => null,
                'nama' => 'H. Hendra Wijaya [DATA SIMULASI]',
                'nik' => null,
                'no_hp' => '081200000001',
                'password' => $demoPassword,
                'role' => User::ROLE_KEPALA_DESA,
                'wilayah_rt' => null,
                'wilayah_dusun' => null,
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Akun pimpinan desa untuk demo lokal.',
                'verified_at' => now(),
            ]
        );

        $staf = User::updateOrCreate(
            ['email' => 'staf@tanjungbaru.test'],
            [
                'masyarakat_id' => null,
                'nama' => 'Rina Kartika [DATA SIMULASI]',
                'nik' => null,
                'no_hp' => '081200000002',
                'password' => $demoPassword,
                'role' => User::ROLE_STAF_DESA,
                'wilayah_rt' => null,
                'wilayah_dusun' => null,
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Akun staf pelayanan desa untuk demo lokal.',
                'verified_by' => $kades->id,
                'verified_at' => now(),
            ]
        );

        $kadus1 = User::updateOrCreate(
            ['email' => 'kadus1@tanjungbaru.test'],
            [
                'masyarakat_id' => $masyarakatMap['1505000000000001']->id,
                'nama' => 'Slamet Riyadi [DATA SIMULASI]',
                'nik' => '1505000000000001',
                'no_hp' => '081200000003',
                'password' => $demoPassword,
                'role' => User::ROLE_RT_KADUS,
                'wilayah_rt' => '001',
                'wilayah_dusun' => 'Dusun I',
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Kepala Dusun I / RT 001.',
                'verified_by' => $staf->id,
                'verified_at' => now(),
            ]
        );

        $kadus2 = User::updateOrCreate(
            ['email' => 'kadus2@tanjungbaru.test'],
            [
                'masyarakat_id' => $masyarakatMap['1505000000000002']->id,
                'nama' => 'M. Yusuf Pratama [DATA SIMULASI]',
                'nik' => '1505000000000002',
                'no_hp' => '081200000004',
                'password' => $demoPassword,
                'role' => User::ROLE_RT_KADUS,
                'wilayah_rt' => '003',
                'wilayah_dusun' => 'Dusun II',
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Kepala Dusun II / RT 003.',
                'verified_by' => $staf->id,
                'verified_at' => now(),
            ]
        );

        $warga1 = User::updateOrCreate(
            ['email' => 'warga1@tanjungbaru.test'],
            [
                'masyarakat_id' => $masyarakatMap['1505000000000003']->id,
                'nama' => 'Budi Santoso [DATA SIMULASI]',
                'nik' => '1505000000000003',
                'no_hp' => '081200000005',
                'password' => $demoPassword,
                'role' => User::ROLE_MASYARAKAT,
                'wilayah_rt' => '001',
                'wilayah_dusun' => 'Dusun I',
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Akun warga terverifikasi.',
                'verified_by' => $staf->id,
                'verified_at' => now(),
            ]
        );

        $warga2 = User::updateOrCreate(
            ['email' => 'warga2@tanjungbaru.test'],
            [
                'masyarakat_id' => $masyarakatMap['1505000000000004']->id,
                'nama' => 'Siti Aminah [DATA SIMULASI]',
                'nik' => '1505000000000004',
                'no_hp' => '081200000006',
                'password' => $demoPassword,
                'role' => User::ROLE_MASYARAKAT,
                'wilayah_rt' => '003',
                'wilayah_dusun' => 'Dusun II',
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => '[DATA SIMULASI] Akun warga terverifikasi.',
                'verified_by' => $staf->id,
                'verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'wargabaru@tanjungbaru.test'],
            [
                'masyarakat_id' => $masyarakatMap['1505000000000005']->id,
                'nama' => 'Ahmad Fauzi [DATA SIMULASI]',
                'nik' => '1505000000000005',
                'no_hp' => '081200000007',
                'password' => $demoPassword,
                'role' => User::ROLE_MASYARAKAT,
                'wilayah_rt' => '002',
                'wilayah_dusun' => 'Dusun I',
                'status_akun' => User::STATUS_MENUNGGU,
                'catatan_verifikasi' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]
        );

        // 3. Informasi Publik (berita, pengumuman, kegiatan) [DATA SIMULASI]
        $informasiItems = [
            [
                'slug' => 'simulasi-digitalisasi-layanan-persuratan-desa-tanjung-baru',
                'judul' => '[DATA SIMULASI] Digitalisasi Layanan Persuratan Desa Tanjung Baru Tahun 2026',
                'kategori' => 'berita',
                'ringkasan' => '[DATA SIMULASI] Pemerintah Desa Tanjung Baru mulai menerapkan pengajuan surat dan pengaduan secara terintegrasi.',
                'konten' => '[DATA SIMULASI] Pemerintah Desa Tanjung Baru menghadirkan Sistem Informasi Desa Terintegrasi agar warga dapat mengajukan 7 jenis surat keterangan secara daring, memantau progres verifikasi, serta mengunduh dokumen resmi ber-QR verifikasi.',
                'status' => 'terbit',
                'tanggal_kegiatan' => null,
                'published_at' => now()->subDays(5),
                'penulis_id' => $staf->id,
            ],
            [
                'slug' => 'simulasi-jadwal-pelayanan-loket-kantor-desa',
                'judul' => '[DATA SIMULASI] Pengumuman Jadwal Pelayanan Loket & Cetak Cepat Surat',
                'kategori' => 'pengumuman',
                'ringkasan' => '[DATA SIMULASI] Informasi jam operasional loket pelayanan dan fasilitas cetak cepat menggunakan kode QR 6 karakter.',
                'konten' => '[DATA SIMULASI] Warga yang pengajuan suratnya telah disetujui Kepala Desa dapat mengunduh PDF langsung dari aplikasi mobile atau menunjukkan QR / kode cetak 6 karakter di loket Kantor Desa Tanjung Baru pada hari Senin hingga Jumat.',
                'status' => 'terbit',
                'tanggal_kegiatan' => null,
                'published_at' => now()->subDays(3),
                'penulis_id' => $staf->id,
            ],
            [
                'slug' => 'simulasi-gotong-royong-perbaikan-drainase-dusun-i',
                'judul' => '[DATA SIMULASI] Kegiatan Gotong Royong Pembersihan Drainase Dusun I & II',
                'kategori' => 'kegiatan',
                'ringkasan' => '[DATA SIMULASI] Agenda kerja bakti bersama perangkat desa, Kepala Dusun, dan warga untuk menjaga kebersihan saluran air.',
                'konten' => '[DATA SIMULASI] Seluruh warga Dusun I dan Dusun II diundang mengikuti kegiatan gotong royong pembersihan saluran drainase utama pada akhir pekan mendatang. Titik kumpul berada di Balai Desa Tanjung Baru pukul 07.30 WIB.',
                'status' => 'terbit',
                'tanggal_kegiatan' => now()->addDays(7)->toDateString(),
                'published_at' => now()->subDay(),
                'penulis_id' => $staf->id,
            ],
        ];

        foreach ($informasiItems as $info) {
            InformasiPublik::updateOrCreate(
                ['slug' => $info['slug']],
                $info
            );
        }

        // 4. Transparansi APBDes 2026 [DATA SIMULASI]
        $anggaranItems = [
            [
                'tahun' => 2026,
                'jenis' => 'pendapatan',
                'bidang' => 'Dana Transfer',
                'uraian' => '[DATA SIMULASI] Dana Desa (DD) TA 2026',
                'anggaran' => 850000000.00,
                'realisasi' => 680000000.00,
                'sumber_dana' => 'APBN / Dana Desa',
                'keterangan' => '[DATA SIMULASI] Penyaluran tahap I dan II.',
            ],
            [
                'tahun' => 2026,
                'jenis' => 'pendapatan',
                'bidang' => 'Dana Transfer',
                'uraian' => '[DATA SIMULASI] Alokasi Dana Desa (ADD) TA 2026',
                'anggaran' => 420000000.00,
                'realisasi' => 336000000.00,
                'sumber_dana' => 'APBD Kabupaten Muaro Jambi',
                'keterangan' => '[DATA SIMULASI] Operasional pemerintahan desa.',
            ],
            [
                'tahun' => 2026,
                'jenis' => 'belanja',
                'bidang' => 'Penyelenggaraan Pemerintahan Desa',
                'uraian' => '[DATA SIMULASI] Operasional Kantor Desa & Digitalisasi Layanan Administrasi',
                'anggaran' => 380000000.00,
                'realisasi' => 310000000.00,
                'sumber_dana' => 'ADD',
                'keterangan' => '[DATA SIMULASI] Termasuk layanan persuratan dan arsip.',
            ],
            [
                'tahun' => 2026,
                'jenis' => 'belanja',
                'bidang' => 'Pelaksanaan Pembangunan Desa',
                'uraian' => '[DATA SIMULASI] Pengerasan Jalan Lingkungan & Drainase Dusun I dan II',
                'anggaran' => 590000000.00,
                'realisasi' => 442500000.00,
                'sumber_dana' => 'Dana Desa',
                'keterangan' => '[DATA SIMULASI] Progres fisik 75%.',
            ],
            [
                'tahun' => 2026,
                'jenis' => 'belanja',
                'bidang' => 'Pemberdayaan Masyarakat Desa',
                'uraian' => '[DATA SIMULASI] Pelatihan UMKM Warga & Ketahanan Pangan Desa',
                'anggaran' => 210000000.00,
                'realisasi' => 147000000.00,
                'sumber_dana' => 'Dana Desa',
                'keterangan' => '[DATA SIMULASI] Dilaksanakan bertahap per triwulan.',
            ],
        ];

        foreach ($anggaranItems as $pos) {
            AnggaranDesa::updateOrCreate(
                [
                    'tahun' => $pos['tahun'],
                    'jenis' => $pos['jenis'],
                    'uraian' => $pos['uraian'],
                ],
                array_merge($pos, [
                    'created_by' => $staf->id,
                    'updated_by' => $staf->id,
                ])
            );
        }

        // 5. Pengajuan Surat & Riwayat Status [DATA SIMULASI]
        $skd = JenisSurat::where('kode', 'SKD')->first();
        $sku = JenisSurat::where('kode', 'SKU')->first();
        $sktm = JenisSurat::where('kode', 'SKTM')->first();

        if ($skd && $sku && $sktm) {
            // Surat 1: Disetujui (memiliki nomor_surat, qr_token UUID v4, kode_cetak 6-char)
            $suratDisetujui = PengajuanSurat::updateOrCreate(
                ['kode_pengajuan' => 'REQ-2026-0001'],
                [
                    'user_id' => $warga1->id,
                    'masyarakat_id' => $masyarakatMap['1505000000000003']->id,
                    'jenis_surat_id' => $skd->id,
                    'keperluan' => '[DATA SIMULASI] Persyaratan administrasi pembukaan rekening bank',
                    'data_isian' => [
                        'alamat_domisili' => '[DATA SIMULASI] Jl. Flamboyan RT 001 Dusun I, Desa Tanjung Baru',
                        'lama_tinggal' => '5 Tahun',
                        'rt_dusun' => 'RT 001 / Dusun I',
                    ],
                    'status' => PengajuanSurat::STATUS_DISETUJUI,
                    'catatan_staf' => '[DATA SIMULASI] Berkas lengkap dan sesuai master penduduk.',
                    'catatan_kades' => '[DATA SIMULASI] Disetujui untuk diterbitkan.',
                    'diverifikasi_oleh' => $staf->id,
                    'diverifikasi_at' => now()->subDays(2),
                    'disetujui_oleh' => $kades->id,
                    'disetujui_at' => now()->subDay(),
                    'nomor_surat' => '470/001/SKD/TB/XII/2026',
                    'qr_token' => '11111111-1111-4111-8111-111111111101',
                    'kode_cetak' => 'TB26A1',
                    'file_pdf_path' => null,
                    'dicetak_count' => 1,
                    'dicetak_pada' => now()->subHours(18),
                    'dicetak_oleh' => $staf->id,
                    'jumlah_cetak' => 1,
                ]
            );

            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratDisetujui->id,
                    'status_lama' => null,
                    'status_baru' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Pengajuan surat dikirim oleh warga.',
                    'aktor_id' => $warga1->id,
                    'created_at' => now()->subDays(3),
                ]
            );
            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratDisetujui->id,
                    'status_lama' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                    'status_baru' => PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Diverifikasi staf desa dan diteruskan ke Kepala Desa.',
                    'aktor_id' => $staf->id,
                    'created_at' => now()->subDays(2),
                ]
            );
            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratDisetujui->id,
                    'status_lama' => PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
                    'status_baru' => PengajuanSurat::STATUS_DISETUJUI,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Disetujui Kepala Desa dengan nomor 470/001/SKD/TB/XII/2026.',
                    'aktor_id' => $kades->id,
                    'created_at' => now()->subDay(),
                ]
            );

            // Surat 2: Perlu Perbaikan
            $suratPerbaikan = PengajuanSurat::updateOrCreate(
                ['kode_pengajuan' => 'REQ-2026-0002'],
                [
                    'user_id' => $warga2->id,
                    'masyarakat_id' => $masyarakatMap['1505000000000004']->id,
                    'jenis_surat_id' => $sku->id,
                    'keperluan' => '[DATA SIMULASI] Pengajuan kredit modal usaha mikro',
                    'data_isian' => [
                        'nama_usaha' => '[DATA SIMULASI] Warung Sembako Berkah',
                        'jenis_usaha' => 'Perdagangan Sembako',
                        'alamat_usaha' => '[DATA SIMULASI] Jl. Anggrek RT 003 Dusun II',
                        'tahun_mulai' => 2023,
                    ],
                    'status' => PengajuanSurat::STATUS_PERLU_PERBAIKAN,
                    'catatan_staf' => '[DATA SIMULASI] Mohon unggah foto lokasi usaha yang lebih jelas dan cantumkan tahun mulai usaha.',
                    'diverifikasi_oleh' => $staf->id,
                    'diverifikasi_at' => now()->subHours(12),
                ]
            );

            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratPerbaikan->id,
                    'status_lama' => null,
                    'status_baru' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Pengajuan surat dikirim oleh warga.',
                    'aktor_id' => $warga2->id,
                    'created_at' => now()->subDay(),
                ]
            );
            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratPerbaikan->id,
                    'status_lama' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                    'status_baru' => PengajuanSurat::STATUS_PERLU_PERBAIKAN,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Diminta perbaikan lampiran foto lokasi usaha.',
                    'aktor_id' => $staf->id,
                    'created_at' => now()->subHours(12),
                ]
            );

            // Surat 3: Menunggu Persetujuan Kepala Desa
            $suratMenungguKades = PengajuanSurat::updateOrCreate(
                ['kode_pengajuan' => 'REQ-2026-0003'],
                [
                    'user_id' => $warga1->id,
                    'masyarakat_id' => $masyarakatMap['1505000000000003']->id,
                    'jenis_surat_id' => $sktm->id,
                    'keperluan' => '[DATA SIMULASI] Pengajuan beasiswa pendidikan anak',
                    'data_isian' => [
                        'pekerjaan_kk' => 'Buruh Harian',
                        'penghasilan_per_bulan' => 1500000,
                        'jumlah_tanggungan' => 3,
                        'tujuan_sktm' => 'Beasiswa Pendidikan',
                    ],
                    'status' => PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
                    'catatan_staf' => '[DATA SIMULASI] Berkas lengkap, siap ditinjau Kepala Desa.',
                    'diverifikasi_oleh' => $staf->id,
                    'diverifikasi_at' => now()->subHours(4),
                ]
            );

            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratMenungguKades->id,
                    'status_lama' => null,
                    'status_baru' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Pengajuan surat dikirim oleh warga.',
                    'aktor_id' => $warga1->id,
                    'created_at' => now()->subHours(8),
                ]
            );
            RiwayatStatusSurat::firstOrCreate(
                [
                    'pengajuan_surat_id' => $suratMenungguKades->id,
                    'status_lama' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                    'status_baru' => PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
                ],
                [
                    'catatan' => '[DATA SIMULASI] Diteruskan staf desa ke Kepala Desa.',
                    'aktor_id' => $staf->id,
                    'created_at' => now()->subHours(4),
                ]
            );
        }

        // 6. Pengaduan & Tanggapan [DATA SIMULASI]
        $pengaduanBaru = Pengaduan::updateOrCreate(
            ['kode_pengaduan' => 'ADU-2026-0001'],
            [
                'user_id' => $warga1->id,
                'kategori' => 'Infrastruktur',
                'judul' => '[DATA SIMULASI] Lampu Penerangan Jalan Padam di RT 001',
                'deskripsi' => '[DATA SIMULASI] Dua titik lampu jalan lingkungan dekat simpang Dusun I padam sejak tiga malam terakhir.',
                'lokasi' => '[DATA SIMULASI] Simpang Jl. Flamboyan RT 001 Dusun I',
                'rt' => '001',
                'dusun' => 'Dusun I',
                'status' => Pengaduan::STATUS_DIDISPOSISIKAN,
                'ditugaskan_ke' => $kadus1->id,
                'didisposisikan_oleh' => $staf->id,
                'didisposisikan_at' => now()->subHours(6),
                'catatan_disposisi' => '[DATA SIMULASI] Mohon Kadus I mengecek titik tiang dan kondisi kabel lampu jalan tersebut.',
            ]
        );

        TanggapanPengaduan::firstOrCreate(
            [
                'pengaduan_id' => $pengaduanBaru->id,
                'user_id' => $staf->id,
                'status_tujuan' => Pengaduan::STATUS_DIDISPOSISIKAN,
            ],
            [
                'pesan' => '[DATA SIMULASI] Pengaduan telah didisposisikan kepada Kepala Dusun I untuk pengecekan lapangan.',
                'foto_penyelesaian_path' => null,
            ]
        );

        $pengaduanSelesai = Pengaduan::updateOrCreate(
            ['kode_pengaduan' => 'ADU-2026-0002'],
            [
                'user_id' => $warga2->id,
                'kategori' => 'Kebersihan',
                'judul' => '[DATA SIMULASI] Saluran Drainase Tersumbat di Jl. Anggrek',
                'deskripsi' => '[DATA SIMULASI] Saluran air di depan gang RT 003 tersumbat ranting dan sampah sehingga air meluap saat hujan.',
                'lokasi' => '[DATA SIMULASI] Jl. Anggrek RT 003 Dusun II',
                'rt' => '003',
                'dusun' => 'Dusun II',
                'status' => Pengaduan::STATUS_SELESAI,
                'ditugaskan_ke' => $kadus2->id,
                'didisposisikan_oleh' => $staf->id,
                'didisposisikan_at' => now()->subDays(3),
                'catatan_disposisi' => '[DATA SIMULASI] Mohon ditindaklanjuti bersama warga RT 003.',
                'selesai_at' => now()->subDay(),
            ]
        );

        TanggapanPengaduan::firstOrCreate(
            [
                'pengaduan_id' => $pengaduanSelesai->id,
                'user_id' => $kadus2->id,
                'status_tujuan' => Pengaduan::STATUS_SELESAI,
            ],
            [
                'pesan' => '[DATA SIMULASI] Saluran drainase RT 003 telah dibersihkan bersama warga dan aliran air kembali lancar.',
                'foto_penyelesaian_path' => null,
            ]
        );

        // 7. Notifikasi & Log Aktivitas [DATA SIMULASI]
        Notifikasi::firstOrCreate(
            [
                'user_id' => $warga1->id,
                'tipe' => 'surat_status',
                'referensi_tipe' => 'pengajuan_surat',
                'judul' => '[DATA SIMULASI] Surat Domisili Disetujui',
            ],
            [
                'pesan' => '[DATA SIMULASI] Pengajuan REQ-2026-0001 telah disetujui Kepala Desa. Kode cetak Anda: TB26A1.',
                'referensi_id' => PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->value('id'),
                'dibaca_at' => null,
                'created_at' => now()->subDay(),
            ]
        );

        Notifikasi::firstOrCreate(
            [
                'user_id' => $kadus1->id,
                'tipe' => 'disposisi_baru',
                'referensi_tipe' => 'pengaduan',
                'judul' => '[DATA SIMULASI] Disposisi Pengaduan Baru Dusun I',
            ],
            [
                'pesan' => '[DATA SIMULASI] Anda menerima disposisi ADU-2026-0001 terkait lampu penerangan jalan di RT 001.',
                'referensi_id' => $pengaduanBaru->id,
                'dibaca_at' => null,
                'created_at' => now()->subHours(6),
            ]
        );

        LogAktivitas::firstOrCreate(
            [
                'aksi' => 'seeder.demo_inisialisasi',
                'entitas' => 'sistem',
            ],
            [
                'user_id' => $staf->id,
                'entitas_id' => null,
                'deskripsi' => '[DATA SIMULASI] Inisialisasi data simulasi lokal SID Desa Tanjung Baru.',
                'data_konteks' => ['sumber' => 'DemoDataSeeder', 'mode' => 'DATA SIMULASI'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'ArtisanCLI',
                'created_at' => now(),
            ]
        );
    }
}
