<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\DecideSuratRequest;
use App\Models\PengajuanSurat;
use App\Services\QrVerificationService;
use App\Services\SuratService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PersetujuanSuratController extends Controller
{
    public function __construct(
        private readonly SuratService $suratService,
        private readonly QrVerificationService $qrVerificationService,
    ) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['menunggu_persetujuan', 'disetujui', 'ditolak'], true)
            ? (string) $request->query('tab')
            : 'menunggu_persetujuan';

        $counts = [
            'menunggu_persetujuan' => PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)->count(),
            'disetujui' => PengajuanSurat::where('status', PengajuanSurat::STATUS_DISETUJUI)->count(),
            'ditolak' => PengajuanSurat::where('status', PengajuanSurat::STATUS_DITOLAK)->count(),
        ];

        $suratList = PengajuanSurat::with(['jenisSurat', 'masyarakat', 'user', 'verifikator'])
            ->where('status', $tab)
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.persetujuan.index', [
            'tab' => $tab,
            'counts' => $counts,
            'suratList' => $suratList,
        ]);
    }

    public function show(PengajuanSurat $surat): View
    {
        $surat->load([
            'jenisSurat',
            'masyarakat',
            'user',
            'verifikator',
            'penyetuju',
            'lampiran',
            'riwayatStatus' => fn ($q) => $q->with('aktor')->orderBy('created_at')->orderBy('id'),
        ]);

        $qrSvg = null;
        $qrPayload = null;
        if ($surat->status === PengajuanSurat::STATUS_DISETUJUI && ! empty($surat->qr_token)) {
            $qrSvg = $this->qrVerificationService->renderInlineSvg($surat->qr_token);
            $qrPayload = $this->qrVerificationService->buildPayload($surat->qr_token);
        }

        return view('admin.persetujuan.show', [
            'surat' => $surat,
            'qrSvg' => $qrSvg,
            'qrPayload' => $qrPayload,
        ]);
    }

    public function draftPdf(PengajuanSurat $surat): Response
    {
        return $this->suratService->generateDraftPdfResponse($surat);
    }

    public function decide(DecideSuratRequest $request, PengajuanSurat $surat): RedirectResponse
    {
        try {
            $validated = $request->validated();
            $updated = $this->suratService->decideByKepalaDesa(
                surat: $surat,
                kades: $request->user(),
                decision: $validated['decision'],
                catatanKades: $validated['catatan_kades'] ?? null,
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.persetujuan.show', $surat)
                ->with('toast_error', $e->getMessage());
        }

        if ($validated['decision'] === 'setujui') {
            return redirect()
                ->route('admin.persetujuan.show', $updated)
                ->with('toast_success', 'Surat disetujui dan diterbitkan dengan nomor '.$updated->nomor_surat.' (Kode Cetak: '.$updated->kode_cetak.').');
        }

        return redirect()
            ->route('admin.persetujuan.show', $updated)
            ->with('toast_success', 'Pengajuan surat telah ditolak dan catatan dikirimkan kepada warga.');
    }
}
