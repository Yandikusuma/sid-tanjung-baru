<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PengajuanSurat;
use App\Services\QrVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengajuanSuratResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isApproved = $this->status === PengajuanSurat::STATUS_DISETUJUI;

        return [
            'id' => $this->id,
            'kode_pengajuan' => $this->kode_pengajuan,
            'status' => $this->status,
            'keperluan' => $this->keperluan,
            'data_isian' => $this->data_isian ?? [],
            'catatan_staf' => $this->catatan_staf,
            'catatan_kades' => $this->catatan_kades,
            'jenis_surat' => $this->whenLoaded('jenisSurat', fn () => $this->jenisSurat ? [
                'id' => $this->jenisSurat->id,
                'kode' => $this->jenisSurat->kode,
                'nama' => $this->jenisSurat->nama,
                'estimasi_hari' => (int) ($this->jenisSurat->estimasi_hari ?? 2),
            ] : null),
            'masyarakat_id' => $this->masyarakat_id,
            'masyarakat' => $this->whenLoaded('masyarakat', fn () => $this->masyarakat ? [
                'id' => $this->masyarakat->id,
                'nik' => $this->masyarakat->nik,
                'nama_lengkap' => $this->masyarakat->nama_lengkap,
                'rt' => $this->masyarakat->rt,
                'dusun' => $this->masyarakat->dusun,
            ] : null),
            'diverifikasi_oleh' => $this->whenLoaded('verifikator', fn () => $this->verifikator?->nama),
            'diverifikasi_at' => $this->diverifikasi_at?->toIso8601String(),
            'disetujui_oleh' => $this->whenLoaded('penyetuju', fn () => $this->penyetuju?->nama),
            'disetujui_at' => $this->disetujui_at?->toIso8601String(),
            'tanggal_terbit' => $isApproved ? $this->disetujui_at?->toIso8601String() : null,
            'nomor_surat' => $isApproved ? $this->nomor_surat : null,
            'qr_token' => $isApproved ? $this->qr_token : null,
            'qr_payload' => ($isApproved && $this->qr_token) ? QrVerificationService::QR_PREFIX.$this->qr_token : null,
            'kode_cetak' => $isApproved ? $this->kode_cetak : null,
            'pdf_available' => $isApproved,
            'pdf_url' => $isApproved ? url('/api/v1/surat/'.$this->id.'/pdf') : null,
            'dicetak_count' => (int) ($this->dicetak_count ?? 0),
            'lampiran' => $this->whenLoaded('lampiran', fn () => $this->lampiran->map(fn ($item) => [
                'id' => $item->id,
                'nama_syarat' => $item->nama_syarat,
                'nama_file_asli' => $item->nama_file_asli,
                'mime_type' => $item->mime_type,
                'ukuran_byte' => (int) $item->ukuran_byte,
                'url' => url('/api/v1/surat/lampiran/'.$item->id),
                'created_at' => $item->created_at?->toIso8601String(),
            ])->values()),
            'riwayat_status' => $this->whenLoaded('riwayatStatus', fn () => $this->riwayatStatus->map(fn ($item) => [
                'id' => $item->id,
                'status_lama' => $item->status_lama,
                'status_baru' => $item->status_baru,
                'catatan' => $item->catatan,
                'aktor_nama' => $item->aktor?->nama,
                'aktor_role' => $item->aktor?->role,
                'created_at' => $item->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
