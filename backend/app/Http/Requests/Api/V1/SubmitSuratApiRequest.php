<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitSuratApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('data_isian'))) {
            $decoded = json_decode($this->input('data_isian'), true);
            if (is_array($decoded)) {
                $this->merge(['data_isian' => $decoded]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis_surat_id' => ['required', 'integer', 'exists:jenis_surat,id'],
            'keperluan' => ['required', 'string', 'min:5', 'max:1000'],
            'data_isian' => ['nullable', 'array'],
            'lampiran' => ['nullable', 'array', 'max:6'],
            'lampiran.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'],
            'nama_syarat' => ['nullable', 'array'],
            'nama_syarat.*' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak ditemukan.',
            'keperluan.required' => 'Keperluan pengajuan surat wajib diisi.',
            'keperluan.min' => 'Keperluan surat minimal 5 karakter.',
            'lampiran.*.mimes' => 'Lampiran hanya boleh berformat JPG, PNG, atau PDF.',
            'lampiran.*.mimetypes' => 'Format berkas lampiran tidak valid (harus JPG, PNG, atau PDF).',
            'lampiran.*.max' => 'Ukuran setiap berkas lampiran maksimal 5 MB.',
        ];
    }
}
