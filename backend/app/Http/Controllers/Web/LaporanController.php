<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\LaporanFilterRequest;
use App\Models\Pengaduan;
use App\Services\AnggaranService;
use App\Services\LaporanPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanPdfService $laporanPdfService,
        private readonly AnggaranService $anggaranService,
    ) {}

    public function index(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), ['surat', 'pengaduan', 'anggaran'], true)
            ? (string) $request->query('kategori')
            : 'surat';

        $availableYears = $this->anggaranService->getAvailableYears();
        $kategoriAduanList = Pengaduan::query()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->all();

        $counts = [
            'surat' => $this->laporanPdfService->countMatchingRecords('surat', []),
            'pengaduan' => $this->laporanPdfService->countMatchingRecords('pengaduan', []),
            'anggaran' => $this->laporanPdfService->countMatchingRecords('anggaran', ['tahun' => $availableYears[0] ?? (int) now()->format('Y')]),
        ];

        return view('admin.laporan.index', [
            'kategori' => $kategori,
            'availableYears' => $availableYears,
            'kategoriAduanList' => $kategoriAduanList,
            'counts' => $counts,
        ]);
    }

    public function generate(LaporanFilterRequest $request): Response|RedirectResponse
    {
        $validated = $request->validated();
        $kategori = $validated['kategori'];
        $mode = $validated['mode'] ?? 'preview';

        if ($request->boolean('strict_non_empty') && $this->laporanPdfService->countMatchingRecords($kategori, $validated) === 0) {
            return redirect()
                ->route('admin.laporan.index', ['kategori' => $kategori])
                ->withInput()
                ->with('toast_error', 'Tidak ditemukan data pada periode dan filter yang Anda pilih.');
        }

        return $this->laporanPdfService->buildReport(
            kategori: $kategori,
            filters: $validated,
            actor: $request->user(),
            mode: $mode,
            ip: $request->ip(),
        );
    }
}
