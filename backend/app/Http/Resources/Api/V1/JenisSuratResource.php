<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JenisSuratResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'format_nomor' => $this->format_nomor,
            'syarat_lampiran' => $this->syarat_lampiran ?? [],
            'skema_form' => $this->skema_form ?? [],
            'estimasi_hari' => (int) ($this->estimasi_hari ?? 2),
            'aktif' => (bool) $this->aktif,
            'urutan' => (int) ($this->urutan ?? 0),
        ];
    }
}
