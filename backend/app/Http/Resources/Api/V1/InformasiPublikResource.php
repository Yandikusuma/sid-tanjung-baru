<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InformasiPublikResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'slug' => $this->slug,
            'kategori' => $this->kategori,
            'ringkasan' => $this->ringkasan,
            'konten' => $this->konten,
            'gambar_url' => ! empty($this->gambar_path)
                ? url('/media/informasi/'.$this->id)
                : null,
            'status' => $this->status,
            'tanggal_kegiatan' => $this->tanggal_kegiatan?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
            'penulis_nama' => $this->whenLoaded('penulis', fn () => $this->penulis?->nama),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
