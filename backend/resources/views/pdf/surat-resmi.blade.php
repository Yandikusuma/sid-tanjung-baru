<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $surat->jenisSurat?->nama ?? 'Surat Keterangan Desa' }} — {{ $surat->nomor_surat ?? $surat->kode_pengajuan }}</title>
    <style>
        @page {
            margin: 22mm 22mm 20mm 22mm;
        }

        body {
            font-family: 'DejaVu Serif', 'Times New Roman', serif;
            font-size: 11.5pt;
            line-height: 1.5;
            color: #1A1F1B;
            position: relative;
        }

        .watermark {
            position: fixed;
            top: 42%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 24pt;
            font-weight: bold;
            color: rgba(154, 46, 42, 0.16);
            transform: rotate(-30deg);
            z-index: 100;
            letter-spacing: 2px;
        }

        .kop-surat {
            text-align: center;
            border-bottom: 3px double #1A1F1B;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .kop-kabupaten {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            margin: 0;
        }

        .kop-kecamatan {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 2px 0 0 0;
        }

        .kop-desa {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 3px 0 0 0;
        }

        .kop-alamat {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            color: #3F443E;
            margin: 5px 0 0 0;
        }

        .judul-block {
            text-align: center;
            margin: 14px 0 18px 0;
        }

        .judul-surat {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .nomor-surat {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10pt;
            margin: 4px 0 0 0;
            color: #222A23;
        }

        .paragraf {
            text-align: justify;
            text-indent: 28px;
            margin: 0 0 12px 0;
        }

        .biodata-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 14px 18px;
        }

        .biodata-table td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 11pt;
        }

        .biodata-label {
            width: 34%;
        }

        .biodata-colon {
            width: 3%;
            text-align: center;
        }

        .biodata-value {
            width: 63%;
        }

        .section-sub {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #263D2D;
            margin: 10px 0 4px 18px;
            letter-spacing: 0.3px;
        }

        .ttd-wrapper {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
        }

        .ttd-left {
            width: 52%;
            vertical-align: bottom;
        }

        .ttd-right {
            width: 48%;
            text-align: center;
            vertical-align: top;
        }

        .ttd-space {
            height: 62px;
        }

        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }

        .ttd-jabatan {
            margin: 0;
        }

        .verifikasi-box {
            margin-top: 22px;
            border: 1px solid #C8C3B5;
            background-color: #FAF8F2;
            padding: 10px 12px;
        }

        .verifikasi-table {
            width: 100%;
            border-collapse: collapse;
        }

        .verifikasi-qr {
            width: 84px;
            vertical-align: middle;
        }

        .verifikasi-info {
            padding-left: 12px;
            vertical-align: middle;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            line-height: 1.45;
            color: #383D37;
        }

        .verifikasi-title {
            font-weight: bold;
            color: #263D2D;
            font-size: 9pt;
            margin: 0 0 3px 0;
        }

        .kode-cetak-pill {
            display: inline-block;
            font-family: 'DejaVu Sans Mono', monospace;
            font-weight: bold;
            font-size: 9.5pt;
            color: #222A23;
            background-color: #EFECE3;
            border: 1px solid #C8C3B5;
            padding: 1px 6px;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
@if ($isDraft)
    <div class="watermark">DRAF PRATINJAU — BELUM DITERBITKAN</div>
@endif

@php
    $penduduk = $surat->masyarakat;
    $namaDesa = strtoupper($profil?->nama_desa ?? 'DESA TANJUNG BARU');
    $kecamatan = strtoupper($profil?->kecamatan ?? 'BAHAR SELATAN');
    $kabupaten = strtoupper($profil?->kabupaten ?? 'MUARO JAMBI');
    $alamatKantor = $profil?->alamat_kantor ?? 'Jl. Poros Desa Tanjung Baru, Kec. Bahar Selatan, Kab. Muaro Jambi';
    $namaKades = $profil?->nama_kepala_desa ?? ($surat->penyetuju?->nama ?? 'Kepala Desa Tanjung Baru');
    $dataIsian = is_array($surat->data_isian) ? $surat->data_isian : [];
    $jenisKelamin = $penduduk?->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki';
    $ttl = $penduduk
        ? trim(($penduduk->tempat_lahir ?? '-') . ', ' . ($penduduk->tanggal_lahir?->format('d-m-Y') ?? '-'))
        : '-';
@endphp

{{-- Kop Surat Resmi Pemerintah Desa --}}
<div class="kop-surat">
    <p class="kop-kabupaten">PEMERINTAH KABUPATEN {{ $kabupaten }}</p>
    <p class="kop-kecamatan">KECAMATAN {{ $kecamatan }}</p>
    <p class="kop-desa">PEMERINTAH {{ $namaDesa }}</p>
    <p class="kop-alamat">{{ $alamatKantor }} · Kode Pos {{ $profil?->kode_pos ?? '36365' }}</p>
</div>

{{-- Judul & Nomor Surat --}}
<div class="judul-block">
    <p class="judul-surat">{{ $surat->jenisSurat?->nama ?? 'SURAT KETERANGAN DESA' }}</p>
    <p class="nomor-surat">
        Nomor: {{ $isDraft ? '[DRAF — NOMOR TERBIT SAAT DISETUJUI]' : ($surat->nomor_surat ?? '-') }}
    </p>
</div>

{{-- Pembuka --}}
<p class="paragraf">
    Yang bertanda tangan di bawah ini Kepala Desa Tanjung Baru, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi, menerangkan dengan sebenarnya bahwa:
</p>

{{-- Biodata Penduduk (Selaras Urutan e-KTP) --}}
<table class="biodata-table">
    <tr>
        <td class="biodata-label">NIK</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->nik ?? $surat->user?->nik ?? '-' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Nama</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value"><strong>{{ $penduduk?->nama_lengkap ?? $surat->user?->nama ?? '-' }}</strong></td>
    </tr>
    <tr>
        <td class="biodata-label">Tempat / Tanggal Lahir</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $ttl }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Jenis Kelamin</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $jenisKelamin }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Alamat</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">
            {{ $penduduk?->alamat ?? '-' }}
            @if ($penduduk?->rt || $penduduk?->dusun)
                (RT {{ $penduduk->rt ?? '-' }}{{ $penduduk->rw ? ' / RW ' . $penduduk->rw : '' }}, Kel/Desa {{ $penduduk->kel_desa ?: 'Tanjung Baru' }}{{ $penduduk->dusun ? ', ' . $penduduk->dusun : '' }})
            @endif
        </td>
    </tr>
    <tr>
        <td class="biodata-label">Kel/Desa</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->kel_desa ?: 'Tanjung Baru' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Agama / Status</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->agama ?? '-' }} / {{ $penduduk?->status_perkawinan ?? '-' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Pekerjaan</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->pekerjaan ?? '-' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Kewarganegaraan</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->kewarganegaraan ?: 'WNI' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Nomor Kartu Keluarga</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $penduduk?->no_kk ?? '-' }}</td>
    </tr>
    <tr>
        <td class="biodata-label">Keperluan</td>
        <td class="biodata-colon">:</td>
        <td class="biodata-value">{{ $surat->keperluan }}</td>
    </tr>
</table>

{{-- Data Tambahan Sesuai Jenis Surat --}}
@if (count($dataIsian) > 0)
    <p class="section-sub">Rincian Keterangan Tambahan</p>
    <table class="biodata-table">
        @foreach ($dataIsian as $key => $val)
            @if (! is_array($val) && trim((string) $val) !== '')
                <tr>
                    <td class="biodata-label">{{ ucwords(str_replace('_', ' ', (string) $key)) }}</td>
                    <td class="biodata-colon">:</td>
                    <td class="biodata-value">{{ $val }}</td>
                </tr>
            @endif
        @endforeach
    </table>
@endif

{{-- Penutup --}}
<p class="paragraf">
    Demikian surat keterangan ini dibuat dan diberikan kepada yang bersangkutan berdasarkan data kependudukan Desa Tanjung Baru untuk dipergunakan sebagaimana mestinya.
</p>

{{-- Blok Tanda Tangan --}}
<table class="ttd-wrapper">
    <tr>
        <td class="ttd-left"></td>
        <td class="ttd-right">
            <p class="ttd-jabatan">Tanjung Baru, {{ $tanggalIndonesia }}</p>
            <p class="ttd-jabatan">Kepala Desa Tanjung Baru</p>
            <div class="ttd-space"></div>
            <p class="ttd-nama">{{ $namaKades }}</p>
            @if (! empty($profil?->nip_kepala_desa))
                <p style="margin: 2px 0 0 0; font-size: 9.5pt;">NIP/NIAP. {{ $profil->nip_kepala_desa }}</p>
            @endif
        </td>
    </tr>
</table>

{{-- Kotak Verifikasi QR Portabel --}}
<div class="verifikasi-box">
    <table class="verifikasi-table">
        <tr>
            @if (! $isDraft && $qrDataUri)
                <td class="verifikasi-qr">
                    <img src="{{ $qrDataUri }}" alt="QR Verifikasi Dokumen" width="78" height="78" style="display: block;">
                </td>
            @endif
            <td class="verifikasi-info" @if ($isDraft) style="padding-left: 0;" @endif>
                @if ($isDraft)
                    <p class="verifikasi-title">DRAF PRATINJAU — BELUM DITERBITKAN</p>
                    <p style="margin: 0;">
                        Dokumen ini merupakan pratinjau sebelum persetujuan Kepala Desa. Nomor surat resmi, QR Code verifikasi, dan kode cetak akan diterbitkan secara otomatis saat pengajuan disetujui.
                    </p>
                @else
                    <p class="verifikasi-title">Verifikasi Keaslian Dokumen — SID Desa Tanjung Baru</p>
                    <p style="margin: 0 0 4px 0;">
                        Dokumen ini diterbitkan secara elektronik oleh Pemerintah Desa Tanjung Baru. Keaslian dokumen dapat diverifikasi melalui layanan verifikasi desa menggunakan QR Code atau kode cetak berikut:
                    </p>
                    <p style="margin: 0;">
                        Kode Cetak: <span class="kode-cetak-pill">{{ $surat->kode_cetak }}</span>
                        &nbsp;·&nbsp; Payload QR: <span style="font-family: 'DejaVu Sans Mono', monospace;">{{ $qrPayload }}</span>
                    </p>
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>
