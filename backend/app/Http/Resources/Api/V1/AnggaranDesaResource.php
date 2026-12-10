<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnggaranDesaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pagu = (float) $this->anggaran;
        $realisasi = (float) $this->realisasi;

        return [
            'id' => $this->id,
            'tahun' => (int) $this->tahun,
            'jenis' => $this->jenis,
            'bidang' => $this->bidang,
            'uraian' => $this->uraian,
            'anggaran' => $pagu,
            'realisasi' => $realisasi,
            'persentase' => $pagu > 0 ? round(($realisasi / $pagu) * 100, 1) : 0.0,
            'sumber_dana' => $this->sumber_dana,
            'keterangan' => $this->keterangan,
            'status_publikasi' => $this->status_publikasi,
        ];
    }
}
