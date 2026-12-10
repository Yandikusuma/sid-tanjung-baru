<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\AnggaranDesaRequest;
use App\Models\AnggaranDesa;
use App\Models\User;
use App\Services\AnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggaranController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService,
    ) {}

    public function index(Request $request): View
    {
        $availableYears = $this->anggaranService->getAvailableYears();
        $tahun = $request->filled('tahun')
            ? (int) $request->query('tahun')
            : ($availableYears[0] ?? (int) now()->format('Y'));

        $jenis = trim((string) $request->query('jenis', ''));
        $statusPublikasi = trim((string) $request->query('status_publikasi', ''));

        $summary = $this->anggaranService->getAnnualSummary($tahun, false);

        $query = AnggaranDesa::where('tahun', $tahun)
            ->orderBy('jenis')
            ->orderBy('bidang')
            ->orderBy('uraian');

        if (in_array($jenis, ['pendapatan', 'belanja', 'pembiayaan'], true)) {
            $query->where('jenis', $jenis);
        }

        if (in_array($statusPublikasi, ['draft', 'terbit'], true)) {
            $query->where('status_publikasi', $statusPublikasi);
        }

        $items = $query->get();

        return view('admin.anggaran.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'jenis' => $jenis,
            'statusPublikasi' => $statusPublikasi,
            'summary' => $summary,
            'items' => $items,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function create(Request $request): View
    {
        $defaultYear = (int) $request->query('tahun', now()->format('Y'));

        return view('admin.anggaran.form', [
            'anggaran' => new AnggaranDesa([
                'tahun' => $defaultYear,
                'jenis' => 'belanja',
                'realisasi' => 0,
                'status_publikasi' => 'terbit',
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(AnggaranDesaRequest $request): RedirectResponse
    {
        $pos = $this->anggaranService->create(
            data: $request->validated(),
            staf: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.anggaran.index', ['tahun' => $pos->tahun])
            ->with('toast_success', 'Pos anggaran APBDes berhasil ditambahkan.');
    }

    public function edit(AnggaranDesa $anggaran): View
    {
        return view('admin.anggaran.form', [
            'anggaran' => $anggaran,
            'isEdit' => true,
        ]);
    }

    public function update(AnggaranDesaRequest $request, AnggaranDesa $anggaran): RedirectResponse
    {
        $updated = $this->anggaranService->update(
            anggaran: $anggaran,
            data: $request->validated(),
            staf: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.anggaran.index', ['tahun' => $updated->tahun])
            ->with('toast_success', 'Pos anggaran APBDes berhasil diperbarui.');
    }

    public function destroy(Request $request, AnggaranDesa $anggaran): RedirectResponse
    {
        $tahun = $anggaran->tahun;
        $this->anggaranService->delete($anggaran, $request->user(), $request->ip());

        return redirect()
            ->route('admin.anggaran.index', ['tahun' => $tahun])
            ->with('toast_success', 'Pos anggaran APBDes berhasil dihapus.');
    }
}
