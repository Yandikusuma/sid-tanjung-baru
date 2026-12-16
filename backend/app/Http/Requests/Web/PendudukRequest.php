<?php

namespace App\Http\Requests\Web;

use App\Models\Masyarakat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendudukRequest extends FormRequest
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
        /** @var Masyarakat|null $penduduk */
        $penduduk = $this->route('penduduk');

        return [
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('masyarakat', 'nik')->ignore($penduduk?->id),
            ],
            'no_kk' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:150'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'agama' => ['required', 'string', 'max:30'],
            'status_perkawinan' => ['required', 'string', 'max:40'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'pendidikan' => ['nullable', 'string', 'max:80'],
            'alamat' => ['required', 'string', 'max:1000'],
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['nullable', 'string', 'max:5'],
            'dusun' => ['required', 'string', 'max:60'],
            'status_penduduk' => ['required', 'in:aktif,pindah,meninggal'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada data penduduk.',
            'no_kk.required' => 'Nomor KK wajib diisi.',
            'no_kk.digits' => 'Nomor KK harus tepat 16 digit angka.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki (L) atau Perempuan (P).',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'agama.required' => 'Agama wajib diisi.',
            'status_perkawinan.required' => 'Status perkawinan wajib diisi.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'rt.required' => 'Nomor RT wajib diisi.',
            'dusun.required' => 'Nama dusun wajib diisi.',
            'status_penduduk.required' => 'Status penduduk wajib dipilih.',
        ];
    }
}
