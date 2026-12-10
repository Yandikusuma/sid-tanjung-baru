<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class VerifySuratRequest extends FormRequest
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
            'decision' => ['required', 'in:teruskan,perbaikan'],
            'catatan_staf' => ['required_if:decision,perbaikan', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Pilih keputusan verifikasi terlebih dahulu.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'catatan_staf.required_if' => 'Catatan perbaikan untuk warga wajib diisi saat mengembalikan pengajuan.',
        ];
    }
}
