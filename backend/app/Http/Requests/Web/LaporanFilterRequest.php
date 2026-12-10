<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class LaporanFilterRequest extends FormRequest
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
            'kategori' => ['required', 'in:surat,pengaduan,anggaran'],
            'mode' => ['nullable', 'in:preview,download'],
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_awal'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'status' => ['nullable', 'string', 'max:40'],
            'kategori_aduan' => ['nullable', 'string', 'max:60'],
            'status_publikasi' => ['nullable', 'in:draft,terbit'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori.required' => 'Kategori laporan wajib dipilih.',
            'kategori.in' => 'Kategori laporan harus Surat, Pengaduan, atau Anggaran.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
