<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPengaduanApiRequest extends FormRequest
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
            'kategori' => ['required', 'string', 'max:60'],
            'judul' => ['required', 'string', 'min:5', 'max:160'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:3000'],
            'lokasi' => ['required', 'string', 'min:3', 'max:255'],
            'rt' => ['nullable', 'string', 'max:5'],
            'dusun' => ['nullable', 'string', 'max:60'],
            'foto_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
            'foto_awal' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori.required' => 'Kategori pengaduan wajib dipilih.',
            'judul.required' => 'Judul pengaduan wajib diisi.',
            'judul.min' => 'Judul pengaduan minimal 5 karakter.',
            'deskripsi.required' => 'Uraian pengaduan wajib diisi.',
            'deskripsi.min' => 'Uraian pengaduan minimal 10 karakter.',
            'lokasi.required' => 'Lokasi kejadian wajib diisi.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_bukti.mimetypes' => 'Foto bukti harus gambar JPG atau PNG yang valid.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
            'foto_awal.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_awal.mimetypes' => 'Foto bukti harus gambar JPG atau PNG yang valid.',
            'foto_awal.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
