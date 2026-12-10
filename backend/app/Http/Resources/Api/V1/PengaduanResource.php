<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengaduanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_pengaduan' => $this->kode_pengaduan,
            'kategori' => $this->kategori,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'lokasi' => $this->lokasi,
            'rt' => $this->rt,
            'dusun' => $this->dusun,
            'status' => $this->status,
            'catatan_disposisi' => $this->catatan_disposisi,
            'catatan_penolakan' => $this->catatan_penolakan,
            'didisposisikan_at' => $this->didisposisikan_at?->toIso8601String(),
            'selesai_at' => $this->selesai_at?->toIso8601String(),
            'has_foto_awal' => ! empty($this->foto_awal_path),
            'foto_awal_url' => ! empty($this->foto_awal_path)
                ? url('/api/v1/pengaduan/'.$this->id.'/foto-bukti')
                : null,
            'pelapor' => $this->whenLoaded('pelapor', fn () => $this->pelapor ? [
                'id' => $this->pelapor->id,
                'nama' => $this->pelapor->nama,
                'no_hp' => $this->pelapor->no_hp,
            ] : null),
            'petugas_ditugaskan' => $this->whenLoaded('petugasDitugaskan', fn () => $this->petugasDitugaskan ? [
                'id' => $this->petugasDitugaskan->id,
                'nama' => $this->petugasDitugaskan->nama,
                'wilayah_dusun' => $this->petugasDitugaskan->wilayah_dusun,
                'wilayah_rt' => $this->petugasDitugaskan->wilayah_rt,
            ] : null),
            'tanggapan' => $this->whenLoaded('tanggapan', fn () => $this->tanggapan->map(fn ($item) => [
                'id' => $item->id,
                'status_tujuan' => $item->status_tujuan,
                'pesan' => $item->pesan,
                'user_nama' => $item->user?->nama,
                'user_role' => $item->user?->role,
                'has_foto_penyelesaian' => ! empty($item->foto_penyelesaian_path),
                'foto_penyelesaian_url' => ! empty($item->foto_penyelesaian_path)
                    ? url('/api/v1/pengaduan/tanggapan/'.$item->id.'/foto')
                    : null,
                'created_at' => $item->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
