<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class TanggapanPengaduanRequest extends FormRequest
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
            'status' => ['required', 'in:diproses,selesai,ditolak'],
            'pesan' => ['required', 'string', 'min:5', 'max:2000'],
            'foto_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status tindak lanjut harus Diproses, Selesai, atau Ditolak.',
            'pesan.required' => 'Isi tanggapan resmi wajib diisi.',
            'pesan.min' => 'Isi tanggapan minimal 5 karakter.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_bukti.mimetypes' => 'File foto bukti bukan gambar JPG/PNG yang valid.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
