<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RtFollowUpApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status') ?? $this->input('status_tujuan');
        $pesan = $this->input('isi_tanggapan') ?? $this->input('pesan');

        $merge = [];
        if ($status !== null) {
            $merge['status'] = trim((string) $status);
        }
        if ($pesan !== null) {
            $merge['isi_tanggapan'] = trim((string) $pesan);
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasFotoBukti = $this->hasFile('foto_bukti');

        return [
            'status' => ['required', 'in:diproses,selesai'],
            'isi_tanggapan' => ['required', 'string', 'min:5', 'max:2000'],
            'foto_penyelesaian' => [
                $hasFotoBukti ? 'nullable' : 'required_if:status,selesai',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:5120',
            ],
            'foto_bukti' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status tindak lanjut hanya boleh Diproses atau Selesai.',
            'isi_tanggapan.required' => 'Laporan / catatan tindak lanjut lapangan wajib diisi.',
            'isi_tanggapan.min' => 'Catatan tindak lanjut minimal 5 karakter.',
            'foto_penyelesaian.required_if' => 'Foto bukti penyelesaian lapangan wajib diunggah saat menyelesaikan pengaduan.',
            'foto_penyelesaian.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_penyelesaian.mimetypes' => 'Foto bukti harus gambar JPG/PNG yang valid.',
            'foto_penyelesaian.max' => 'Ukuran foto bukti maksimal 5 MB.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_bukti.mimetypes' => 'Foto bukti harus gambar JPG/PNG yang valid.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
