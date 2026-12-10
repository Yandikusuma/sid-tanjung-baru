<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Transparansi APBDes {{ $tahun }} — Desa Tanjung Baru</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1E241F; line-height: 1.4; }
        .kop { text-align: center; border-bottom: 2.5px double #1E241F; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h3 { margin: 0; font-size: 10.5pt; letter-spacing: 0.4px; }
        .kop h2 { margin: 2px 0 0; font-size: 13pt; letter-spacing: 0.8px; }
        .kop p { margin: 3px 0 0; font-size: 8pt; color: #4A5049; }
        .judul { text-align: center; margin-bottom: 14px; }
        .judul h1 { margin: 0; font-size: 11.5pt; text-transform: uppercase; text-decoration: underline; }
        .judul p { margin: 3px 0 0; font-size: 8.5pt; color: #4A5049; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #C8C3B5; background: #FAF8F2; padding: 7px 9px; width: 25%; }
        .summary .lbl { font-size: 7.5pt; color: #5B6059; text-transform: uppercase; }
        .summary .val { font-size: 10.5pt; font-weight: bold; color: #263D2D; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #263D2D; color: #FFFDF7; font-size: 8pt; text-transform: uppercase; padding: 7px 6px; text-align: left; border: 1px solid #263D2D; }
        table.data td { padding: 6px; border: 1px solid #D5D0C3; vertical-align: top; font-size: 8.5pt; }
        table.data td.num, table.data th.num { text-align: right; }
        table.data tr:nth-child(even) td { background: #FAF8F2; }
        .ttd { width: 100%; margin-top: 22px; border-collapse: collapse; }
        .ttd td { vertical-align: top; }
        .ttd-box { width: 42%; text-align: center; }
        .ttd-space { height: 54px; }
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
        <h1>Laporan Transparansi &amp; Realisasi APBDes Tahun Anggaran {{ $tahun }}</h1>
        <p>@if ($statusPublikasi) Filter Publikasi: {{ strtoupper($statusPublikasi) }} @else Seluruh Pos Anggaran Tahun {{ $tahun }} @endif</p>
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="lbl">Total Pendapatan</div>
                <div class="val">Rp {{ number_format($summary['total_pendapatan_anggaran'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="lbl">Pagu Belanja</div>
                <div class="val">Rp {{ number_format($summary['total_belanja_anggaran'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="lbl">Realisasi Belanja</div>
                <div class="val">Rp {{ number_format($summary['total_belanja_realisasi'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="lbl">Serapan Belanja</div>
                <div class="val">{{ number_format($summary['persentase_realisasi'], 1, ',', '.') }}%</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">Jenis Pos</th>
                <th style="width: 22%;">Bidang</th>
                <th style="width: 28%;">Uraian Kegiatan</th>
                <th class="num" style="width: 16%;">Anggaran (Rp)</th>
                <th class="num" style="width: 16%;">Realisasi (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ ucfirst($row->jenis) }}</td>
                    <td>{{ $row->bidang }}</td>
                    <td>
                        <strong>{{ $row->uraian }}</strong>
                        @if ($row->sumber_dana)
                            <br><span style="color: #5B6059; font-size: 7.5pt;">Sumber: {{ $row->sumber_dana }}</span>
                        @endif
                    </td>
                    <td class="num">{{ number_format((float) $row->anggaran, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) $row->realisasi, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 14px; color: #5B6059;">
                        Belum ada pos APBDes pada tahun anggaran {{ $tahun }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 58%;">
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
