<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class AnggaranDesaRequest extends FormRequest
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
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'jenis' => ['required', 'in:pendapatan,belanja,pembiayaan'],
            'bidang' => ['required', 'string', 'max:150'],
            'uraian' => ['required', 'string', 'max:255'],
            'anggaran' => ['required', 'numeric', 'min:0'],
            'realisasi' => ['required', 'numeric', 'min:0'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status_publikasi' => ['required', 'in:draft,terbit'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun anggaran wajib diisi.',
            'jenis.required' => 'Jenis pos anggaran wajib dipilih.',
            'bidang.required' => 'Nama bidang wajib diisi.',
            'uraian.required' => 'Uraian kegiatan/pos wajib diisi.',
            'anggaran.required' => 'Jumlah pagu anggaran wajib diisi.',
            'anggaran.min' => 'Jumlah anggaran tidak boleh bernilai negatif.',
            'realisasi.required' => 'Jumlah realisasi wajib diisi.',
            'realisasi.min' => 'Jumlah realisasi tidak boleh bernilai negatif.',
            'status_publikasi.required' => 'Status publikasi wajib dipilih.',
        ];
    }
}
