<?php

namespace App\Services;

use App\Models\AnggaranDesa;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\ProfilDesa;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Response;

class LaporanPdfService
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Hitung jumlah data yang cocok dengan filter laporan sebelum ekspor.
     *
     * @param  array<string, mixed>  $filters
     */
    public function countMatchingRecords(string $kategori, array $filters): int
    {
        return match ($kategori) {
            'surat' => $this->buildSuratQuery($filters)->count(),
            'pengaduan' => $this->buildPengaduanQuery($filters)->count(),
            'anggaran' => $this->buildAnggaranQuery($filters)->count(),
            default => 0,
        };
    }

    /**
     * Hasilkan respons HTTP PDF (preview inline atau download attachment) untuk 3 kategori laporan.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildReport(
        string $kategori,
        array $filters,
        User $actor,
        string $mode = 'preview',
        ?string $ip = null,
    ): Response {
        if (! in_array($kategori, ['surat', 'pengaduan', 'anggaran'], true)) {
            throw new DomainException('Kategori laporan tidak valid.');
        }

        $profil = ProfilDesa::first();
        $dicetakPada = $this->formatTanggalIndonesia(now());

        if ($kategori === 'surat') {
            $rows = $this->buildSuratQuery($filters)
                ->with(['jenisSurat', 'masyarakat', 'user', 'penyetuju'])
                ->orderBy('created_at')
                ->get();

            $periode = $this->formatPeriode($filters['tanggal_awal'] ?? null, $filters['tanggal_akhir'] ?? null);
            $summary = [
                'total' => $rows->count(),
                'disetujui' => $rows->where('status', PengajuanSurat::STATUS_DISETUJUI)->count(),
                'ditolak' => $rows->where('status', PengajuanSurat::STATUS_DITOLAK)->count(),
                'dalam_proses' => $rows->whereIn('status', [
                    PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                    PengajuanSurat::STATUS_PERLU_PERBAIKAN,
                    PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
                ])->count(),
            ];

            $pdf = Pdf::loadView('pdf.laporan-surat', [
                'profil' => $profil,
                'rows' => $rows,
                'summary' => $summary,
                'periode' => $periode,
                'statusFilter' => $filters['status'] ?? null,
                'dicetakOleh' => $actor,
                'dicetakPada' => $dicetakPada,
            ])->setPaper('a4', 'landscape');

            $filename = 'Laporan-Pelayanan-Surat-'.now()->format('Ymd-His').'.pdf';
        } elseif ($kategori === 'pengaduan') {
            $rows = $this->buildPengaduanQuery($filters)
                ->with(['pelapor', 'petugasDitugaskan'])
                ->orderBy('created_at')
                ->get();

            $periode = $this->formatPeriode($filters['tanggal_awal'] ?? null, $filters['tanggal_akhir'] ?? null);
            $summary = [
                'total' => $rows->count(),
                'baru' => $rows->where('status', Pengaduan::STATUS_BARU)->count(),
                'didisposisikan' => $rows->where('status', Pengaduan::STATUS_DIDISPOSISIKAN)->count(),
                'diproses' => $rows->where('status', Pengaduan::STATUS_DIPROSES)->count(),
                'selesai' => $rows->where('status', Pengaduan::STATUS_SELESAI)->count(),
                'ditolak' => $rows->where('status', Pengaduan::STATUS_DITOLAK)->count(),
            ];

            $pdf = Pdf::loadView('pdf.laporan-pengaduan', [
                'profil' => $profil,
                'rows' => $rows,
                'summary' => $summary,
                'periode' => $periode,
                'statusFilter' => $filters['status'] ?? null,
                'kategoriFilter' => $filters['kategori_aduan'] ?? null,
                'dicetakOleh' => $actor,
                'dicetakPada' => $dicetakPada,
            ])->setPaper('a4', 'landscape');

            $filename = 'Laporan-Pengaduan-Masyarakat-'.now()->format('Ymd-His').'.pdf';
        } else {
            $tahun = (int) ($filters['tahun'] ?? now()->format('Y'));
            $statusPublikasi = $filters['status_publikasi'] ?? null;
            $publishedOnly = $statusPublikasi === 'terbit';

            $rows = $this->buildAnggaranQuery($filters)
                ->orderBy('jenis')
                ->orderBy('bidang')
                ->orderBy('uraian')
                ->get();

            $summary = $this->anggaranService->getAnnualSummary($tahun, $publishedOnly);
            if ($statusPublikasi === 'draft') {
                $summary['total_pendapatan_anggaran'] = round((float) $rows->where('jenis', 'pendapatan')->sum('anggaran'), 2);
                $summary['total_pendapatan_realisasi'] = round((float) $rows->where('jenis', 'pendapatan')->sum('realisasi'), 2);
                $summary['total_belanja_anggaran'] = round((float) $rows->where('jenis', 'belanja')->sum('anggaran'), 2);
                $summary['total_belanja_realisasi'] = round((float) $rows->where('jenis', 'belanja')->sum('realisasi'), 2);
                $summary['persentase_realisasi'] = $summary['total_belanja_anggaran'] > 0
                    ? round(($summary['total_belanja_realisasi'] / $summary['total_belanja_anggaran']) * 100, 1)
                    : 0.0;
            }

            $pdf = Pdf::loadView('pdf.laporan-anggaran', [
                'profil' => $profil,
                'rows' => $rows,
                'summary' => $summary,
                'tahun' => $tahun,
                'statusPublikasi' => $statusPublikasi,
                'dicetakOleh' => $actor,
                'dicetakPada' => $dicetakPada,
            ])->setPaper('a4', 'portrait');

            $filename = 'Laporan-APBDes-'.$tahun.'-'.now()->format('Ymd-His').'.pdf';
        }

        $this->auditLogService->record(
            userId: $actor->id,
            aktivitas: 'laporan.ekspor_'.$kategori,
            modul: 'laporan_pdf',
            referensiId: null,
            ipAddress: $ip,
            deskripsi: sprintf('%s mengekspor laporan PDF kategori %s (%s).', $actor->nama, $kategori, $mode),
            dataKonteks: ['kategori' => $kategori, 'mode' => $mode, 'filters' => $filters],
        );

        $disposition = $mode === 'download' ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildSuratQuery(array $filters)
    {
        return PengajuanSurat::query()
            ->when(! empty($filters['tanggal_awal']), fn ($q) => $q->whereDate('created_at', '>=', $filters['tanggal_awal']))
            ->when(! empty($filters['tanggal_akhir']), fn ($q) => $q->whereDate('created_at', '<=', $filters['tanggal_akhir']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildPengaduanQuery(array $filters)
    {
        return Pengaduan::query()
            ->when(! empty($filters['tanggal_awal']), fn ($q) => $q->whereDate('created_at', '>=', $filters['tanggal_awal']))
            ->when(! empty($filters['tanggal_akhir']), fn ($q) => $q->whereDate('created_at', '<=', $filters['tanggal_akhir']))
            ->when(! empty($filters['kategori_aduan']), fn ($q) => $q->where('kategori', $filters['kategori_aduan']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildAnggaranQuery(array $filters)
    {
        $tahun = (int) ($filters['tahun'] ?? now()->format('Y'));

        return AnggaranDesa::query()
            ->where('tahun', $tahun)
            ->when(! empty($filters['status_publikasi']), fn ($q) => $q->where('status_publikasi', $filters['status_publikasi']));
    }

    private function formatPeriode(?string $awal, ?string $akhir): string
    {
        if (! empty($awal) && ! empty($akhir)) {
            return Carbon::parse($awal)->format('d/m/Y').' s.d. '.Carbon::parse($akhir)->format('d/m/Y');
        }
        if (! empty($awal)) {
            return 'Mulai '.Carbon::parse($awal)->format('d/m/Y');
        }
        if (! empty($akhir)) {
            return 'Sampai '.Carbon::parse($akhir)->format('d/m/Y');
        }

        return 'Seluruh Periode Tercatat';
    }

    private function formatTanggalIndonesia(\DateTimeInterface $date): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return sprintf('%d %s %s', (int) $date->format('j'), $bulan[(int) $date->format('n')] ?? 'Januari', $date->format('Y'));
    }
}
