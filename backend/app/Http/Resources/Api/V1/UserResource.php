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
            'nama' => $this->nama,
            'nik' => $this->nik,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'role' => $this->role,
            'wilayah_rt' => $this->wilayah_rt,
            'wilayah_dusun' => $this->wilayah_dusun,
            'status_akun' => $this->status_akun,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'penduduk' => $this->whenLoaded('penduduk', fn () => $this->penduduk ? [
                'id' => $this->penduduk->id,
                'nik' => $this->penduduk->nik,
                'no_kk' => $this->penduduk->no_kk,
                'nama_lengkap' => $this->penduduk->nama_lengkap,
                'jenis_kelamin' => $this->penduduk->jenis_kelamin,
                'tempat_lahir' => $this->penduduk->tempat_lahir,
                'tanggal_lahir' => $this->penduduk->tanggal_lahir?->toDateString(),
                'agama' => $this->penduduk->agama,
                'status_perkawinan' => $this->penduduk->status_perkawinan,
                'pekerjaan' => $this->penduduk->pekerjaan,
                'alamat' => $this->penduduk->alamat,
                'rt' => $this->penduduk->rt,
                'rw' => $this->penduduk->rw,
                'dusun' => $this->penduduk->dusun,
                'status_penduduk' => $this->penduduk->status_penduduk,
            ] : null),
        ];
    }
}
