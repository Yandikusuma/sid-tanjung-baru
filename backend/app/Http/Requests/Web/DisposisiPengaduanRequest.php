<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class DisposisiPengaduanRequest extends FormRequest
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
            'ditugaskan_ke' => ['required', 'integer', 'exists:users,id'],
            'instruksi' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ditugaskan_ke.required' => 'Pilih petugas RT / Kepala Dusun tujuan disposisi.',
            'ditugaskan_ke.exists' => 'Akun petugas tujuan disposisi tidak ditemukan.',
            'instruksi.required' => 'Instruksi tindak lanjut untuk petugas wajib diisi.',
            'instruksi.min' => 'Instruksi disposisi minimal 5 karakter.',
        ];
    }
}
