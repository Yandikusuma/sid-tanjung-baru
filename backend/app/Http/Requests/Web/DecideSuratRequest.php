<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class DecideSuratRequest extends FormRequest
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
            'decision' => ['required', 'in:setujui,tolak'],
            'catatan_kades' => ['required_if:decision,tolak', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan persetujuan wajib dipilih.',
            'decision.in' => 'Keputusan persetujuan tidak valid.',
            'catatan_kades.required_if' => 'Alasan penolakan (catatan Kepala Desa) wajib diisi saat menolak pengajuan surat.',
        ];
    }
}
