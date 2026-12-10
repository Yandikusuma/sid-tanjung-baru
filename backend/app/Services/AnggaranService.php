<?php

namespace App\Services;

use App\Models\AnggaranDesa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AnggaranService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Tambah pos anggaran APBDes baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $staf, ?string $ip = null): AnggaranDesa
    {
        return DB::transaction(function () use ($data, $staf, $ip): AnggaranDesa {
            $pos = AnggaranDesa::create([
                'tahun' => (int) $data['tahun'],
                'jenis' => (string) $data['jenis'],
                'bidang' => trim((string) $data['bidang']),
                'uraian' => trim((string) $data['uraian']),
                'anggaran' => round((float) $data['anggaran'], 2),
                'realisasi' => round((float) ($data['realisasi'] ?? 0), 2),
                'sumber_dana' => isset($data['sumber_dana']) ? trim((string) $data['sumber_dana']) : null,
                'keterangan' => isset($data['keterangan']) ? trim((string) $data['keterangan']) : null,
                'status_publikasi' => (string) ($data['status_publikasi'] ?? 'terbit'),
                'created_by' => $staf->id,
                'updated_by' => $staf->id,
            ]);

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'anggaran_desa.ditambahkan',
                modul: 'anggaran_desa',
                referensiId: $pos->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menambahkan pos APBDes %d: %s.', $staf->nama, $pos->tahun, $pos->uraian),
            );

            return $pos;
        });
    }

    /**
     * Perbarui pos anggaran APBDes.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(AnggaranDesa $anggaran, array $data, User $staf, ?string $ip = null): AnggaranDesa
    {
        return DB::transaction(function () use ($anggaran, $data, $staf, $ip): AnggaranDesa {
            $anggaran->update([
                'tahun' => (int) $data['tahun'],
                'jenis' => (string) $data['jenis'],
                'bidang' => trim((string) $data['bidang']),
                'uraian' => trim((string) $data['uraian']),
                'anggaran' => round((float) $data['anggaran'], 2),
                'realisasi' => round((float) ($data['realisasi'] ?? 0), 2),
                'sumber_dana' => isset($data['sumber_dana']) ? trim((string) $data['sumber_dana']) : null,
                'keterangan' => isset($data['keterangan']) ? trim((string) $data['keterangan']) : null,
                'status_publikasi' => (string) ($data['status_publikasi'] ?? $anggaran->status_publikasi),
                'updated_by' => $staf->id,
            ]);

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'anggaran_desa.diperbarui',
                modul: 'anggaran_desa',
                referensiId: $anggaran->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui pos APBDes %d: %s.', $staf->nama, $anggaran->tahun, $anggaran->uraian),
            );

            return $anggaran->fresh();
        });
    }

    /**
     * Hapus pos anggaran APBDes.
     */
    public function delete(AnggaranDesa $anggaran, User $staf, ?string $ip = null): void
    {
        DB::transaction(function () use ($anggaran, $staf, $ip): void {
            $id = $anggaran->id;
            $tahun = $anggaran->tahun;
            $uraian = $anggaran->uraian;

            $anggaran->delete();

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'anggaran_desa.dihapus',
                modul: 'anggaran_desa',
                referensiId: $id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menghapus pos APBDes %d: %s.', $staf->nama, $tahun, $uraian),
            );
        });
    }

    /**
     * Hitung ringkasan dinamis APBDes per tahun anggaran tanpa tabel ringkasan redundan.
     *
     * @return array<string, mixed>
     */
    public function getAnnualSummary(int $tahun, bool $publishedOnly = false): array
    {
        $items = AnggaranDesa::where('tahun', $tahun)
            ->when($publishedOnly, fn ($q) => $q->where('status_publikasi', 'terbit'))
            ->orderBy('jenis')
            ->orderBy('bidang')
            ->orderBy('uraian')
            ->get();

        $pendapatan = $items->where('jenis', 'pendapatan');
        $belanja = $items->where('jenis', 'belanja');
        $pembiayaan = $items->where('jenis', 'pembiayaan');

        $totalPendapatanAnggaran = round((float) $pendapatan->sum('anggaran'), 2);
        $totalPendapatanRealisasi = round((float) $pendapatan->sum('realisasi'), 2);
        $totalBelanjaAnggaran = round((float) $belanja->sum('anggaran'), 2);
        $totalBelanjaRealisasi = round((float) $belanja->sum('realisasi'), 2);
        $totalPembiayaanAnggaran = round((float) $pembiayaan->sum('anggaran'), 2);
        $totalPembiayaanRealisasi = round((float) $pembiayaan->sum('realisasi'), 2);

        $persentaseRealisasi = $totalBelanjaAnggaran > 0
            ? round(($totalBelanjaRealisasi / $totalBelanjaAnggaran) * 100, 1)
            : 0.0;

        $perBidang = $items->groupBy('bidang')->map(function ($group, string $bidang): array {
            $pagu = round((float) $group->sum('anggaran'), 2);
            $realisasi = round((float) $group->sum('realisasi'), 2);

            return [
                'bidang' => $bidang,
                'jenis' => (string) ($group->first()?->jenis ?? 'belanja'),
                'jumlah_pos' => $group->count(),
                'anggaran' => $pagu,
                'realisasi' => $realisasi,
                'persentase' => $pagu > 0 ? round(($realisasi / $pagu) * 100, 1) : 0.0,
            ];
        })->values()->all();

        return [
            'tahun' => $tahun,
            'total_pendapatan_anggaran' => $totalPendapatanAnggaran,
            'total_pendapatan_realisasi' => $totalPendapatanRealisasi,
            'total_belanja_anggaran' => $totalBelanjaAnggaran,
            'total_belanja_realisasi' => $totalBelanjaRealisasi,
            'total_pembiayaan_anggaran' => $totalPembiayaanAnggaran,
            'total_pembiayaan_realisasi' => $totalPembiayaanRealisasi,
            'persentase_realisasi' => $persentaseRealisasi,
            'per_bidang' => $perBidang,
            'jumlah_pos' => $items->count(),
        ];
    }

    /**
     * Daftar tahun anggaran tersedia (diurutkan terbaru dahulu).
     *
     * @return array<int, int>
     */
    public function getAvailableYears(): array
    {
        $years = AnggaranDesa::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->all();

        $currentYear = (int) now()->format('Y');
        if (! in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
            rsort($years);
        }

        return $years;
    }
}
