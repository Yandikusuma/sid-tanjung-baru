<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RtFollowUpApiRequest;
use App\Http\Requests\Api\V1\SubmitPengaduanApiRequest;
use App\Http\Resources\Api\V1\PengaduanResource;
use App\Models\Pengaduan;
use App\Models\TanggapanPengaduan;
use App\Services\PengaduanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengaduanApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PengaduanService $pengaduanService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        $query = Pengaduan::with(['petugasDitugaskan'])
            ->where('user_id', $request->user()->id)
            ->latest('updated_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            PengaduanResource::collection($paginator->getCollection()),
            'Daftar pengaduan Anda berhasil diambil.'
        );
    }

    public function store(SubmitPengaduanApiRequest $request): JsonResponse
    {
        $foto = $request->file('foto_bukti') ?? $request->file('foto_awal');

        $pengaduan = $this->pengaduanService->submitByCitizen(
            citizen: $request->user(),
            data: $request->validated(),
            fotoBukti: $foto,
            ip: $request->ip(),
        );

        return $this->successResponse(
            new PengaduanResource($pengaduan),
            'Pengaduan Anda berhasil dikirim dan menunggu penanganan Staf Desa.',
            201
        );
    }

    public function show(Request $request, Pengaduan $pengaduan): JsonResponse
    {
        if ((int) $pengaduan->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Anda tidak berhak melihat pengaduan milik warga lain.', 403);
        }

        $pengaduan->load([
            'pelapor',
            'petugasDitugaskan',
            'tanggapan' => fn ($q) => $q->with('user')->orderBy('created_at')->orderBy('id'),
        ]);

        return $this->successResponse(
            new PengaduanResource($pengaduan),
            'Detail pengaduan berhasil diambil.'
        );
    }

    public function rtIndex(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $status = trim((string) $request->query('status', ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        $aktifCount = Pengaduan::where('ditugaskan_ke', $userId)
            ->whereIn('status', [Pengaduan::STATUS_DIDISPOSISIKAN, Pengaduan::STATUS_DIPROSES])
            ->count();

        $selesaiCount = Pengaduan::where('ditugaskan_ke', $userId)
            ->where('status', Pengaduan::STATUS_SELESAI)
            ->count();

        $query = Pengaduan::with(['pelapor', 'petugasDitugaskan'])
            ->where('ditugaskan_ke', $userId)
            ->orderByRaw("CASE WHEN status = 'didisposisikan' THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END")
            ->latest('updated_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            PengaduanResource::collection($paginator->getCollection()),
            'Daftar disposisi pengaduan wilayah Anda berhasil diambil.',
            [
                'summary' => [
                    'aktif' => $aktifCount,
                    'selesai' => $selesaiCount,
                ],
            ]
        );
    }

    public function rtShow(Request $request, Pengaduan $pengaduan): JsonResponse
    {
        if ((int) $pengaduan->ditugaskan_ke !== (int) $request->user()->id) {
            return $this->errorResponse('Pengaduan ini tidak didisposisikan kepada akun Anda.', 403);
        }

        $pengaduan->load([
            'pelapor',
            'petugasDitugaskan',
            'tanggapan' => fn ($q) => $q->with('user')->orderBy('created_at')->orderBy('id'),
        ]);

        return $this->successResponse(
            new PengaduanResource($pengaduan),
            'Detail disposisi pengaduan berhasil diambil.'
        );
    }

    public function rtFollowUp(RtFollowUpApiRequest $request, Pengaduan $pengaduan): JsonResponse
    {
        $validated = $request->validated();
        $foto = $request->file('foto_penyelesaian') ?? $request->file('foto_bukti');

        $updated = $this->pengaduanService->followUpByRtKadus(
            pengaduan: $pengaduan,
            rtKadus: $request->user(),
            status: $validated['status'],
            isiTanggapan: $validated['isi_tanggapan'],
            fotoPenyelesaian: $foto,
            ip: $request->ip(),
        );

        return $this->successResponse(
            new PengaduanResource($updated),
            'Laporan tindak lanjut lapangan berhasil disimpan.'
        );
    }

    public function streamInitialPhoto(Request $request, Pengaduan $pengaduan): StreamedResponse|JsonResponse
    {
        $userId = (int) $request->user()->id;

        if ((int) $pengaduan->user_id !== $userId && (int) $pengaduan->ditugaskan_ke !== $userId) {
            return $this->errorResponse('Anda tidak berhak mengakses foto bukti pengaduan ini.', 403);
        }

        if (empty($pengaduan->foto_awal_path) || ! Storage::disk('local')->exists($pengaduan->foto_awal_path)) {
            return $this->errorResponse('Foto bukti awal pengaduan tidak ditemukan.', 404);
        }

        return Storage::disk('local')->response($pengaduan->foto_awal_path, basename($pengaduan->foto_awal_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function streamResponsePhoto(Request $request, TanggapanPengaduan $tanggapan): StreamedResponse|JsonResponse
    {
        $tanggapan->loadMissing('pengaduan');
        $pengaduan = $tanggapan->pengaduan;
        $userId = (int) $request->user()->id;

        if (! $pengaduan || ((int) $pengaduan->user_id !== $userId && (int) $pengaduan->ditugaskan_ke !== $userId)) {
            return $this->errorResponse('Anda tidak berhak mengakses foto bukti tindak lanjut ini.', 403);
        }

        if (empty($tanggapan->foto_penyelesaian_path) || ! Storage::disk('local')->exists($tanggapan->foto_penyelesaian_path)) {
            return $this->errorResponse('Foto bukti tindak lanjut tidak ditemukan.', 404);
        }

        return Storage::disk('local')->response($tanggapan->foto_penyelesaian_path, basename($tanggapan->foto_penyelesaian_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
