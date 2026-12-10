<?php

namespace App\Http\Requests\Web;

use App\Models\JenisSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenisSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode')) {
            $this->merge([
                'kode' => strtoupper(trim((string) $this->input('kode'))),
            ]);
        }

        $this->merge([
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var JenisSurat|null $jenisSurat */
        $jenisSurat = $this->route('jenisSurat');

        return [
            'kode' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('jenis_surat', 'kode')->ignore($jenisSurat?->id),
            ],
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'format_nomor' => ['required', 'string', 'max:120'],
            'persyaratan' => ['required', 'string', 'min:3'],
            'template_pdf' => ['required', 'string', 'max:100'],
            'estimasi_hari' => ['required', 'integer', 'min:1', 'max:30'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode surat wajib diisi.',
            'kode.max' => 'Kode surat maksimal 10 karakter.',
            'kode.regex' => 'Kode surat hanya boleh berisi huruf kapital, angka, tanda hubung, atau garis bawah.',
            'kode.unique' => 'Kode surat tersebut sudah digunakan.',
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'format_nomor.required' => 'Format nomor surat wajib diisi.',
            'persyaratan.required' => 'Daftar persyaratan lampiran wajib diisi (minimal satu baris).',
            'template_pdf.required' => 'Kode template PDF wajib diisi.',
            'estimasi_hari.required' => 'Estimasi hari layanan wajib diisi.',
            'estimasi_hari.min' => 'Estimasi hari minimal 1 hari kerja.',
            'estimasi_hari.max' => 'Estimasi hari maksimal 30 hari kerja.',
        ];
    }
}
