<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use Illuminate\Database\Seeder;

class JenisSuratSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode' => 'SKD',
                'nama' => 'Surat Keterangan Domisili',
                'deskripsi' => 'Surat keterangan resmi yang menyatakan alamat domisili penduduk di wilayah Desa Tanjung Baru.',
                'format_nomor' => '470/{urutan}/SKD/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pemohon', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan Kartu Keluarga (KK)', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'alamat_domisili', 'label' => 'Alamat Domisili Saat Ini', 'type' => 'textarea', 'required' => true],
                    ['key' => 'lama_tinggal', 'label' => 'Lama Tinggal (Tahun/Bulan)', 'type' => 'text', 'required' => true],
                    ['key' => 'rt_dusun', 'label' => 'RT / Dusun', 'type' => 'text', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.skd',
                'aktif' => true,
                'urutan' => 1,
            ],
            [
                'kode' => 'SKU',
                'nama' => 'Surat Keterangan Usaha',
                'deskripsi' => 'Surat keterangan kepemilikan dan operasional usaha warga di Desa Tanjung Baru untuk keperluan perbankan atau perizinan.',
                'format_nomor' => '503/{urutan}/SKU/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pemohon', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan Kartu Keluarga (KK)', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto Lokasi / Tempat Usaha', 'wajib' => true, 'format' => 'JPG/PNG maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'nama_usaha', 'label' => 'Nama Usaha', 'type' => 'text', 'required' => true],
                    ['key' => 'jenis_usaha', 'label' => 'Jenis / Bidang Usaha', 'type' => 'text', 'required' => true],
                    ['key' => 'alamat_usaha', 'label' => 'Alamat Usaha', 'type' => 'textarea', 'required' => true],
                    ['key' => 'tahun_mulai', 'label' => 'Tahun Mulai Usaha', 'type' => 'number', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.sku',
                'aktif' => true,
                'urutan' => 2,
            ],
            [
                'kode' => 'SKTM',
                'nama' => 'Surat Keterangan Tidak Mampu',
                'deskripsi' => 'Surat keterangan kondisi sosial ekonomi keluarga untuk pengajuan beasiswa, layanan kesehatan, atau bantuan sosial.',
                'format_nomor' => '401/{urutan}/SKTM/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pemohon', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan Kartu Keluarga (KK)', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Surat Pengantar RT/Kadus', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'pekerjaan_kk', 'label' => 'Pekerjaan Kepala Keluarga', 'type' => 'text', 'required' => true],
                    ['key' => 'penghasilan_per_bulan', 'label' => 'Perkiraan Penghasilan per Bulan (Rp)', 'type' => 'number', 'required' => true],
                    ['key' => 'jumlah_tanggungan', 'label' => 'Jumlah Tanggungan Keluarga', 'type' => 'number', 'required' => true],
                    ['key' => 'tujuan_sktm', 'label' => 'Tujuan Pengajuan (Beasiswa/Kesehatan/Sosial)', 'type' => 'text', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.sktm',
                'aktif' => true,
                'urutan' => 3,
            ],
            [
                'kode' => 'SKBM',
                'nama' => 'Surat Keterangan Belum Menikah',
                'deskripsi' => 'Surat keterangan status belum pernah menikah untuk keperluan administrasi pernikahan, pekerjaan, atau pendidikan.',
                'format_nomor' => '474.2/{urutan}/SKBM/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pemohon', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan Kartu Keluarga (KK)', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Surat Pernyataan Belum Menikah', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'nama_ayah', 'label' => 'Nama Ayah', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_ibu', 'label' => 'Nama Ibu', 'type' => 'text', 'required' => true],
                    ['key' => 'tujuan_administrasi', 'label' => 'Tujuan Penggunaan Surat', 'type' => 'text', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.skbm',
                'aktif' => true,
                'urutan' => 4,
            ],
            [
                'kode' => 'SPKK',
                'nama' => 'Surat Pengantar Kartu Keluarga',
                'deskripsi' => 'Surat pengantar desa untuk pengurusan pembuatan KK baru, perubahan data, pecah KK, atau penggantian KK hilang di Disdukcapil.',
                'format_nomor' => '474.1/{urutan}/SPKK/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pemohon', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan KK Lama / Buku Nikah', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'jenis_permohonan_kk', 'label' => 'Jenis Permohonan (Baru/Perubahan/Pecah/Hilang)', 'type' => 'text', 'required' => true],
                    ['key' => 'no_kk_lama', 'label' => 'Nomor KK Lama (jika ada)', 'type' => 'text', 'required' => false],
                    ['key' => 'rincian_perubahan', 'label' => 'Rincian Anggota / Data yang Diubah', 'type' => 'textarea', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.spkk',
                'aktif' => true,
                'urutan' => 5,
            ],
            [
                'kode' => 'SKL',
                'nama' => 'Surat Keterangan Kelahiran',
                'deskripsi' => 'Surat keterangan kelahiran anak di wilayah Desa Tanjung Baru sebagai syarat penerbitan akta kelahiran.',
                'format_nomor' => '474.1/{urutan}/SKL/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Orang Tua', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan Kartu Keluarga (KK)', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Surat Keterangan Lahir Bidan/RS', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'nama_bayi', 'label' => 'Nama Lengkap Bayi', 'type' => 'text', 'required' => true],
                    ['key' => 'jenis_kelamin_bayi', 'label' => 'Jenis Kelamin Bayi (L/P)', 'type' => 'text', 'required' => true],
                    ['key' => 'tempat_tanggal_lahir_bayi', 'label' => 'Tempat & Tanggal Lahir', 'type' => 'text', 'required' => true],
                    ['key' => 'anak_ke', 'label' => 'Anak Ke-', 'type' => 'number', 'required' => true],
                    ['key' => 'nama_ayah', 'label' => 'Nama Ayah', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_ibu', 'label' => 'Nama Ibu', 'type' => 'text', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.skl',
                'aktif' => true,
                'urutan' => 6,
            ],
            [
                'kode' => 'SKM',
                'nama' => 'Surat Keterangan Kematian',
                'deskripsi' => 'Surat keterangan kematian warga Desa Tanjung Baru untuk pengurusan akta kematian dan administrasi ahli waris.',
                'format_nomor' => '474.3/{urutan}/SKM/TB/{bulan_romawi}/{tahun}',
                'syarat_lampiran' => [
                    ['nama' => 'Foto/Scan KTP Pelapor', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Foto/Scan KTP/KK Almarhum', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                    ['nama' => 'Surat Keterangan RT / Medis', 'wajib' => true, 'format' => 'JPG/PNG/PDF maks 5 MB'],
                ],
                'skema_form' => [
                    ['key' => 'nama_almarhum', 'label' => 'Nama Almarhum / Almarhumah', 'type' => 'text', 'required' => true],
                    ['key' => 'nik_almarhum', 'label' => 'NIK Almarhum (16 digit)', 'type' => 'text', 'required' => true],
                    ['key' => 'tanggal_kematian', 'label' => 'Tanggal Meninggal', 'type' => 'date', 'required' => true],
                    ['key' => 'tempat_kematian', 'label' => 'Tempat Meninggal', 'type' => 'text', 'required' => true],
                    ['key' => 'sebab_kematian', 'label' => 'Penyebab Kematian', 'type' => 'text', 'required' => true],
                    ['key' => 'hubungan_pelapor', 'label' => 'Hubungan Pelapor dengan Almarhum', 'type' => 'text', 'required' => true],
                ],
                'template_pdf' => 'pdf.surat.skm',
                'aktif' => true,
                'urutan' => 7,
            ],
        ];

        foreach ($items as $item) {
            JenisSurat::updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }
}
