<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\QrVerificationService;
use Illuminate\Http\JsonResponse;

class VerifikasiApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly QrVerificationService $qrVerificationService,
    ) {}

    public function verify(string $kode): JsonResponse
    {
        $result = $this->qrVerificationService->verifyDocument($kode);

        if (! $result['valid']) {
            return $this->successResponse([
                'valid' => false,
                'dokumen' => null,
            ], $result['message']);
        }

        $dok = $result['dokumen'];

        return $this->successResponse([
            'valid' => true,
            'status' => $dok['status'],
            'nomor_surat' => $dok['nomor_surat'],
            'kode_cetak' => $dok['kode_cetak'],
            'kode_surat' => $dok['kode_surat'],
            'nama_surat' => $dok['nama_surat'],
            'nama_pemohon_masked' => $dok['nama_pemohon_masked'],
            'nik_masked' => $dok['nik_masked'],
            'tanggal_terbit' => $dok['tanggal_terbit']?->toIso8601String(),
            'penandatangan_jabatan' => $dok['penandatangan_jabatan'],
            'penandatangan_nama' => $dok['penandatangan_nama'],
            'instansi' => $dok['instansi'],
        ], $result['message']);
    }
}
