<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\JenisSuratRequest;
use App\Models\JenisSurat;
use App\Models\User;
use App\Services\SuratService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JenisSuratController extends Controller
{
    public function __construct(
        private readonly SuratService $suratService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $kpi = [
            'total' => JenisSurat::count(),
            'aktif' => JenisSurat::where('aktif', true)->count(),
            'nonaktif' => JenisSurat::where('aktif', false)->count(),
        ];

        $query = JenisSurat::withCount('pengajuanSurat')
            ->orderBy('urutan')
            ->orderBy('kode');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'aktif') {
            $query->where('aktif', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('aktif', false);
        }

        $jenisSuratList = $query->get();

        return view('admin.jenis-surat.index', [
            'kpi' => $kpi,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'jenisSuratList' => $jenisSuratList,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function create(): View
    {
        return view('admin.jenis-surat.form', [
            'jenisSurat' => new JenisSurat([
                'estimasi_hari' => 2,
                'aktif' => true,
                'template_pdf' => 'pdf.surat-resmi',
                'format_nomor' => '470/{urutan}/{kode}/TB/{bulan_romawi}/{tahun}',
            ]),
            'persyaratanText' => "Foto/Scan KTP Pemohon\nFoto/Scan Kartu Keluarga (KK)",
            'isEdit' => false,
        ]);
    }

    public function store(JenisSuratRequest $request): RedirectResponse
    {
        $this->suratService->createJenisSurat(
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.jenis-surat.index')
            ->with('toast_success', 'Master jenis surat baru berhasil ditambahkan.');
    }

    public function edit(JenisSurat $jenisSurat): View
    {
        $lines = collect($jenisSurat->syarat_lampiran ?? [])
            ->map(fn ($item) => is_array($item) ? (string) ($item['nama'] ?? '') : (string) $item)
            ->filter()
            ->implode("\n");

        return view('admin.jenis-surat.form', [
            'jenisSurat' => $jenisSurat,
            'persyaratanText' => $lines,
            'isEdit' => true,
        ]);
    }

    public function update(JenisSuratRequest $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $this->suratService->updateJenisSurat(
            jenisSurat: $jenisSurat,
            data: $request->validated(),
            actor: $request->user(),
            ip: $request->ip(),
        );

        return redirect()
            ->route('admin.jenis-surat.index')
            ->with('toast_success', 'Master jenis surat berhasil diperbarui.');
    }

    public function destroy(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        try {
            $this->suratService->deleteJenisSurat($jenisSurat, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.jenis-surat.index')
                ->with('toast_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.jenis-surat.index')
            ->with('toast_success', 'Master jenis surat berhasil dihapus.');
    }
}
