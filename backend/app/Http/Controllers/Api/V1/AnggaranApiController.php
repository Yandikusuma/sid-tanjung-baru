<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AnggaranDesaResource;
use App\Models\AnggaranDesa;
use App\Services\AnggaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnggaranApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AnggaranService $anggaranService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $publishedYears = AnggaranDesa::where('status_publikasi', 'terbit')
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->all();

        $defaultYear = $publishedYears[0] ?? (int) now()->format('Y');
        $tahun = $request->filled('tahun') ? (int) $request->query('tahun') : $defaultYear;

        $summary = $this->anggaranService->getAnnualSummary($tahun, publishedOnly: true);

        $items = AnggaranDesa::where('tahun', $tahun)
            ->where('status_publikasi', 'terbit')
            ->orderBy('jenis')
            ->orderBy('bidang')
            ->orderBy('uraian')
            ->get();

        return $this->successResponse([
            'tahun' => $tahun,
            'tahun_tersedia' => $publishedYears !== [] ? $publishedYears : [$tahun],
            'summary' => [
                'total_pendapatan_anggaran' => $summary['total_pendapatan_anggaran'],
                'total_pendapatan_realisasi' => $summary['total_pendapatan_realisasi'],
                'total_belanja_anggaran' => $summary['total_belanja_anggaran'],
                'total_belanja_realisasi' => $summary['total_belanja_realisasi'],
                'total_pembiayaan_anggaran' => $summary['total_pembiayaan_anggaran'],
                'total_pembiayaan_realisasi' => $summary['total_pembiayaan_realisasi'],
                'persentase_realisasi' => $summary['persentase_realisasi'],
            ],
            'per_bidang' => $summary['per_bidang'],
            'items' => AnggaranDesaResource::collection($items),
        ], "Data transparansi APBDes tahun {$tahun} berhasil diambil.");
    }
}
