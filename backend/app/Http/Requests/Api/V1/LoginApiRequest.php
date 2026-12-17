<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LoginApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawIdentifier = null;
        foreach (['identifier', 'email', 'login', 'nik'] as $key) {
            $value = $this->input($key);
            if ($value !== null && trim((string) $value) !== '') {
                $rawIdentifier = (string) $value;
                break;
            }
        }

        if ($rawIdentifier !== null) {
            // Hapus spasi tepi, non-breaking space (\u00A0), dan zero-width/BOM dari clipboard Android
            $cleaned = preg_replace('/[\x{00A0}\x{200B}\x{FEFF}]/u', ' ', $rawIdentifier) ?? $rawIdentifier;
            $cleaned = trim($cleaned);

            // Jika format email atau angka NIK, hapus spasi sisipan keyboard Android (mis. spasi otomatis setelah titik)
            if (str_contains($cleaned, '@') || preg_match('/^[\d\s\-]+$/', $cleaned) === 1) {
                $cleaned = preg_replace('/[\s\-]+/u', '', $cleaned) ?? $cleaned;
            }

            $this->merge([
                'identifier' => $cleaned,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Email atau NIK wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }
}
