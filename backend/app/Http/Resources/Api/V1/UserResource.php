<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'masyarakat_id' => $this->masyarakat_id,
            'nama' => $this->nama,
            'nik' => $this->nik,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'role' => $this->role,
            'wilayah_rt' => $this->wilayah_rt,
            'wilayah_dusun' => $this->wilayah_dusun,
            'status_akun' => $this->status_akun,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'masyarakat' => $this->whenLoaded('masyarakat', fn () => $this->masyarakat ? [
                'id' => $this->masyarakat->id,
                'nik' => $this->masyarakat->nik,
                'no_kk' => $this->masyarakat->no_kk,
                'nama_lengkap' => $this->masyarakat->nama_lengkap,
                'jenis_kelamin' => $this->masyarakat->jenis_kelamin,
                'tempat_lahir' => $this->masyarakat->tempat_lahir,
                'tanggal_lahir' => $this->masyarakat->tanggal_lahir?->toDateString(),
                'agama' => $this->masyarakat->agama,
                'status_perkawinan' => $this->masyarakat->status_perkawinan,
                'pekerjaan' => $this->masyarakat->pekerjaan,
                'kewarganegaraan' => $this->masyarakat->kewarganegaraan ?? 'WNI',
                'alamat' => $this->masyarakat->alamat,
                'rt' => $this->masyarakat->rt,
                'rw' => $this->masyarakat->rw,
                'kel_desa' => $this->masyarakat->kel_desa ?? 'Tanjung Baru',
                'dusun' => $this->masyarakat->dusun,
                'status_penduduk' => $this->masyarakat->status_penduduk,
            ] : null),
        ];
    }
}
