<?php

namespace App\Http\Requests\Web;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! in_array($user->role, [User::ROLE_STAF_DESA, User::ROLE_KEPALA_DESA], true)) {
            return false;
        }

        /** @var User|null $pengguna */
        $pengguna = $this->route('pengguna');
        if ($pengguna !== null && $pengguna->role === User::ROLE_KEPALA_DESA) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $pengguna */
        $pengguna = $this->route('pengguna');
        $isUpdate = $pengguna !== null;

        return [
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($pengguna?->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:staf_desa,rt_kadus'],
            'wilayah_dusun' => ['required_if:role,rt_kadus', 'nullable', 'string', 'max:60'],
            'wilayah_rt' => ['nullable', 'string', 'max:5'],
            'status_akun' => ['required', 'in:aktif,nonaktif'],
            'password' => $isUpdate
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap petugas wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email tersebut sudah terdaftar pada akun lain.',
            'role.required' => 'Peran petugas wajib dipilih.',
            'role.in' => 'Peran petugas harus Staf Desa atau RT / Kepala Dusun.',
            'wilayah_dusun.required_if' => 'Wilayah dusun wajib diisi untuk akun RT / Kepala Dusun.',
            'status_akun.required' => 'Status akun wajib dipilih.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
