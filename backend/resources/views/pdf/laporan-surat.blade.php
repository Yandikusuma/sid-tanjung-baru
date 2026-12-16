<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Pelayanan Administrasi Surat — Desa Tanjung Baru</title>
    <style>
        @page { margin: 16mm 16mm 16mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1E241F; line-height: 1.4; }
        .kop { text-align: center; border-bottom: 2.5px double #1E241F; padding-bottom: 8px; margin-bottom: 12px; }
        .kop h3 { margin: 0; font-size: 11pt; letter-spacing: 0.4px; }
        .kop h2 { margin: 2px 0 0; font-size: 13pt; letter-spacing: 0.8px; }
        .kop p { margin: 3px 0 0; font-size: 8pt; color: #4A5049; }
        .judul { text-align: center; margin-bottom: 12px; }
        .judul h1 { margin: 0; font-size: 11.5pt; text-transform: uppercase; text-decoration: underline; }
        .judul p { margin: 3px 0 0; font-size: 8.5pt; color: #4A5049; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { border: 1px solid #C8C3B5; background: #FAF8F2; padding: 6px 10px; width: 25%; }
        .summary .lbl { font-size: 7.5pt; color: #5B6059; text-transform: uppercase; }
        .summary .val { font-size: 13pt; font-weight: bold; color: #263D2D; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #263D2D; color: #FFFDF7; font-size: 8pt; text-transform: uppercase; padding: 7px 6px; text-align: left; border: 1px solid #263D2D; }
        table.data td { padding: 6px; border: 1px solid #D5D0C3; vertical-align: top; font-size: 8.5pt; }
        table.data tr:nth-child(even) td { background: #FAF8F2; }
        .ttd { width: 100%; margin-top: 20px; border-collapse: collapse; }
        .ttd td { vertical-align: top; }
        .ttd-box { width: 35%; text-align: center; }
        .ttd-space { height: 50px; }
        .foot { margin-top: 10px; font-size: 7.5pt; color: #5B6059; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN {{ strtoupper($profil?->kabupaten ?? 'MUARO JAMBI') }} · KECAMATAN {{ strtoupper($profil?->kecamatan ?? 'BAHAR SELATAN') }}</h3>
        <h2>PEMERINTAH {{ strtoupper($profil?->nama_desa ?? 'DESA TANJUNG BARU') }}</h2>
        <p>{{ $profil?->alamat_kantor ?? 'Desa Tanjung Baru, Kec. Bahar Selatan, Kab. Muaro Jambi' }}</p>
    </div>

    <div class="judul">
        <h1>Laporan Rekapitulasi Pelayanan Administrasi Surat</h1>
        <p>Periode: {{ $periode }} @if ($statusFilter) · Filter Status: {{ strtoupper(str_replace('_', ' ', $statusFilter)) }} @endif</p>
    </div>

    <table class="summary">
        <tr>
            <td><div class="lbl">Total Pengajuan</div><div class="val">{{ $summary['total'] }}</div></td>
            <td><div class="lbl">Disetujui &amp; Terbit</div><div class="val">{{ $summary['disetujui'] }}</div></td>
            <td><div class="lbl">Dalam Proses</div><div class="val">{{ $summary['dalam_proses'] }}</div></td>
            <td><div class="lbl">Ditolak</div><div class="val">{{ $summary['ditolak'] }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 13%;">Kode &amp; Tanggal</th>
                <th style="width: 18%;">Pemohon &amp; NIK</th>
                <th style="width: 18%;">Jenis Surat</th>
                <th style="width: 21%;">Nomor Surat / Kode Cetak</th>
                <th style="width: 14%;">Keperluan</th>
                <th style="width: 12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $row->kode_pengajuan }}</strong><br>
                        {{ $row->created_at?->format('d/m/Y') }}
                    </td>
                    <td>
                        <strong>{{ $row->masyarakat?->nama_lengkap ?? $row->user?->nama ?? '-' }}</strong><br>
                        NIK: {{ $row->masyarakat?->nik ?? '-' }}
                    </td>
                    <td>[{{ $row->jenisSurat?->kode ?? '-' }}] {{ $row->jenisSurat?->nama ?? '-' }}</td>
                    <td>
                        {{ $row->nomor_surat ?: 'Belum terbit' }}
                        @if ($row->kode_cetak)
                            <br>Kode: <strong>{{ $row->kode_cetak }}</strong>
                        @endif
                    </td>
                    <td>{{ $row->keperluan }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $row->status)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 14px; color: #5B6059;">
                        Tidak ada data pelayanan surat pada periode dan filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 65%;">
                <div class="foot">
                    Dicetak oleh: {{ $dicetakOleh->nama }} ({{ $dicetakOleh->role }})<br>
                    Tanggal cetak: {{ $dicetakPada }}
                </div>
            </td>
            <td class="ttd-box">
                Tanjung Baru, {{ $dicetakPada }}<br>
                Kepala Desa Tanjung Baru
                <div class="ttd-space"></div>
                <strong><u>{{ $profil?->nama_kepala_desa ?? 'Kepala Desa Tanjung Baru' }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
