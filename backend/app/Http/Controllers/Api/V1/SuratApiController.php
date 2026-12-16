<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RepairSuratApiRequest;
use App\Http\Requests\Api\V1\SubmitSuratApiRequest;
use App\Http\Resources\Api\V1\JenisSuratResource;
use App\Http\Resources\Api\V1\PengajuanSuratResource;
use App\Models\JenisSurat;
use App\Models\LampiranSurat;
use App\Models\PengajuanSurat;
use App\Services\SuratService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SuratService $suratService,
    ) {}

    public function jenisSurat(): JsonResponse
    {
        $items = JenisSurat::where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        return $this->successResponse(
            JenisSuratResource::collection($items),
            'Daftar jenis surat aktif berhasil diambil.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        $query = PengajuanSurat::with(['jenisSurat'])
            ->where('user_id', $request->user()->id)
            ->latest('updated_at');

        if (in_array($status, [
            PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
            PengajuanSurat::STATUS_PERLU_PERBAIKAN,
            PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
            PengajuanSurat::STATUS_DISETUJUI,
            PengajuanSurat::STATUS_DITOLAK,
        ], true)) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            PengajuanSuratResource::collection($paginator->getCollection()),
            'Daftar pengajuan surat Anda berhasil diambil.'
        );
    }

    public function store(SubmitSuratApiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $files = $request->file('lampiran', []);
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $surat = $this->suratService->submitByCitizen(
            citizen: $request->user(),
            data: $validated,
            uploadedFiles: $files,
            namaSyarat: is_array($validated['nama_syarat'] ?? null) ? $validated['nama_syarat'] : [],
            ip: $request->ip(),
        );

        return $this->successResponse(
            new PengajuanSuratResource($surat),
            'Pengajuan surat berhasil dikirim dan sedang menunggu verifikasi Staf Desa.',
            201
        );
    }

    public function show(Request $request, PengajuanSurat $surat): JsonResponse
    {
        if ((int) $surat->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Anda tidak berhak melihat pengajuan surat milik warga lain.', 403);
        }

        $surat->load([
            'jenisSurat',
            'masyarakat',
            'verifikator',
            'penyetuju',
            'lampiran',
            'riwayatStatus' => fn ($q) => $q->with('aktor')->orderBy('created_at')->orderBy('id'),
        ]);

        return $this->successResponse(
            new PengajuanSuratResource($surat),
            'Detail pengajuan surat berhasil diambil.'
        );
    }

    public function repair(RepairSuratApiRequest $request, PengajuanSurat $surat): JsonResponse
    {
        $validated = $request->validated();
        $files = $request->file('lampiran', []);
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $updated = $this->suratService->submitRepairByCitizen(
            surat: $surat,
            citizen: $request->user(),
            keperluan: $validated['keperluan'] ?? null,
            dataIsian: $validated['data_isian'] ?? null,
            uploadedFiles: $files,
            namaSyarat: is_array($validated['nama_syarat'] ?? null) ? $validated['nama_syarat'] : [],
            ip: $request->ip(),
        );

        return $this->successResponse(
            new PengajuanSuratResource($updated),
            'Perbaikan pengajuan surat berhasil dikirim ulang untuk diverifikasi Staf Desa.'
        );
    }

    public function pdf(Request $request, PengajuanSurat $surat): StreamedResponse|JsonResponse
    {
        if ((int) $surat->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Anda tidak berhak mengunduh surat milik warga lain.', 403);
        }

        if ($surat->status !== PengajuanSurat::STATUS_DISETUJUI) {
            return $this->errorResponse('PDF resmi hanya tersedia untuk pengajuan surat yang telah disetujui.', 404);
        }

        $relativePath = $this->suratService->ensureOfficialPdfExists($surat);

        if (! Storage::disk('local')->exists($relativePath)) {
            return $this->errorResponse('Berkas PDF surat tidak ditemukan pada server.', 404);
        }

        $filename = ($surat->kode_pengajuan ?: 'surat-'.$surat->id).'.pdf';

        return Storage::disk('local')->response($relativePath, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function attachment(Request $request, LampiranSurat $lampiran): StreamedResponse|JsonResponse
    {
        $lampiran->loadMissing('pengajuanSurat');

        if ((int) $lampiran->pengajuanSurat?->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Anda tidak berhak mengakses lampiran surat milik warga lain.', 403);
        }

        if (! Storage::disk('local')->exists($lampiran->file_path)) {
            return $this->errorResponse('Berkas lampiran tidak ditemukan.', 404);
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
