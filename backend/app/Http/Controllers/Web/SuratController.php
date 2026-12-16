<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\VerifySuratRequest;
use App\Models\LampiranSurat;
use App\Models\PengajuanSurat;
use App\Models\User;
use App\Services\QrVerificationService;
use App\Services\SuratService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratController extends Controller
{
    public function __construct(
        private readonly SuratService $suratService,
        private readonly QrVerificationService $qrVerificationService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $kpi = [
            'total' => PengajuanSurat::count(),
            'menunggu_verifikasi' => PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)->count(),
            'perlu_perbaikan' => PengajuanSurat::where('status', PengajuanSurat::STATUS_PERLU_PERBAIKAN)->count(),
            'disetujui' => PengajuanSurat::where('status', PengajuanSurat::STATUS_DISETUJUI)->count(),
        ];

        $query = PengajuanSurat::with(['jenisSurat', 'masyarakat', 'user'])
            ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 WHEN status = 'perlu_perbaikan' THEN 1 WHEN status = 'menunggu_persetujuan' THEN 2 ELSE 3 END")
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode_pengajuan', 'like', "%{$search}%")
                    ->orWhere('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('kode_cetak', 'like', "%{$search}%")
                    ->orWhereHas('masyarakat', function ($p) use ($search): void {
                        $p->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($status, [
            PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
            PengajuanSurat::STATUS_PERLU_PERBAIKAN,
            PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
            PengajuanSurat::STATUS_DISETUJUI,
            PengajuanSurat::STATUS_DITOLAK,
        ], true)) {
            $query->where('status', $status);
        }

        $suratList = $query->paginate(10)->withQueryString();

        return view('admin.surat.index', [
            'kpi' => $kpi,
            'search' => $search,
            'status' => $status,
            'suratList' => $suratList,
        ]);
    }

    public function show(Request $request, PengajuanSurat $surat): View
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

        return view('admin.surat.show', [
            'surat' => $surat,
            'qrSvg' => $qrSvg,
            'qrPayload' => $qrPayload,
            'isStaf' => $request->user()?->role === User::ROLE_STAF_DESA,
        ]);
    }

    public function verify(VerifySuratRequest $request, PengajuanSurat $surat): RedirectResponse
    {
        try {
            $validated = $request->validated();
            $this->suratService->verifyByStaff(
                surat: $surat,
                staf: $request->user(),
                decision: $validated['decision'],
                catatanStaf: $validated['catatan_staf'] ?? null,
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.surat.show', $surat)
                ->with('toast_error', $e->getMessage());
        }

        $msg = $request->input('decision') === 'teruskan'
            ? 'Pengajuan surat berhasil diverifikasi dan diteruskan kepada Kepala Desa.'
            : 'Pengajuan surat dikembalikan kepada warga untuk perbaikan berkas.';

        return redirect()
            ->route('admin.surat.show', $surat)
            ->with('toast_success', $msg);
    }

    public function fastPrint(Request $request): View
    {
        $kode = trim((string) $request->query('kode', ''));
        $surat = null;
        $searched = $kode !== '';
        $qrSvg = null;
        $qrPayload = null;

        if ($searched) {
            $surat = $this->qrVerificationService->findApprovedForFastPrint($kode);
            if ($surat && ! empty($surat->qr_token)) {
                $qrSvg = $this->qrVerificationService->renderInlineSvg($surat->qr_token);
                $qrPayload = $this->qrVerificationService->buildPayload($surat->qr_token);
            }
        }

        return view('admin.surat.cetak-qr', [
            'kode' => $kode,
            'searched' => $searched,
            'surat' => $surat,
            'qrSvg' => $qrSvg,
            'qrPayload' => $qrPayload,
        ]);
    }

    public function streamPdf(Request $request, PengajuanSurat $surat): StreamedResponse
    {
        if ($surat->status !== PengajuanSurat::STATUS_DISETUJUI) {
            abort(404, 'Dokumen PDF resmi belum tersedia untuk pengajuan ini.');
        }

        $relativePath = $this->suratService->ensureOfficialPdfExists($surat);

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404, 'Berkas PDF surat tidak ditemukan pada penyimpanan privat.');
        }

        if ($request->boolean('print')) {
            $this->suratService->recordFastPrint($surat, $request->user(), $request->ip());
        }

        $filename = ($surat->kode_pengajuan ?: 'surat-'.$surat->id).'.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return Storage::disk('local')->response($relativePath, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function streamAttachment(LampiranSurat $lampiran): StreamedResponse
    {
        if (! Storage::disk('local')->exists($lampiran->file_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan pada penyimpanan privat.');
        }

        $safeName = basename($lampiran->nama_file_asli ?: 'lampiran');

        return Storage::disk('local')->response($lampiran->file_path, $safeName, [
            'Content-Type' => $lampiran->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
