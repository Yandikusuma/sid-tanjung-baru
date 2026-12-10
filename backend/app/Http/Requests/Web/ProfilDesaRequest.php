<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class ProfilDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_desa' => ['required', 'string', 'max:120'],
            'kode_desa' => ['nullable', 'string', 'max:30'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'alamat_kantor' => ['required', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'jam_pelayanan' => ['nullable', 'string', 'max:160'],
            'nama_kepala_desa' => ['required', 'string', 'max:150'],
            'nip_kepala_desa' => ['nullable', 'string', 'max:40'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'misi' => ['nullable', 'string', 'max:3000'],
            'sejarah' => ['nullable', 'string', 'max:5000'],
            'luas_wilayah' => ['nullable', 'string', 'max:60'],
            'batas_utara' => ['nullable', 'string', 'max:150'],
            'batas_selatan' => ['nullable', 'string', 'max:150'],
            'batas_timur' => ['nullable', 'string', 'max:150'],
            'batas_barat' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_desa.required' => 'Nama desa wajib diisi.',
            'kecamatan.required' => 'Nama kecamatan wajib diisi.',
            'kabupaten.required' => 'Nama kabupaten wajib diisi.',
            'provinsi.required' => 'Nama provinsi wajib diisi.',
            'alamat_kantor.required' => 'Alamat kantor desa wajib diisi.',
            'nama_kepala_desa.required' => 'Nama Kepala Desa wajib diisi.',
        ];
    }
}
