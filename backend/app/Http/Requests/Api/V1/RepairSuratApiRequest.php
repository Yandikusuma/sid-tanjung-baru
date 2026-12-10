<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RepairSuratApiRequest extends FormRequest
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
            'keperluan' => ['nullable', 'string', 'min:5', 'max:1000'],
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
            'lampiran.*.mimes' => 'Lampiran perbaikan harus berformat JPG, PNG, atau PDF.',
            'lampiran.*.mimetypes' => 'Berkas lampiran perbaikan tidak valid (JPG/PNG/PDF).',
            'lampiran.*.max' => 'Ukuran setiap berkas lampiran maksimal 5 MB.',
        ];
    }
}
