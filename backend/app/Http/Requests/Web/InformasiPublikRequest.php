<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class InformasiPublikRequest extends FormRequest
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
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'kategori' => ['required', 'in:berita,pengumuman,kegiatan,agenda,layanan'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'konten' => ['required', 'string', 'min:10'],
            'status' => ['required', 'in:draft,terbit,arsip'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul informasi publik wajib diisi.',
            'judul.min' => 'Judul minimal 5 karakter.',
            'kategori.required' => 'Jenis/kategori informasi wajib dipilih.',
            'konten.required' => 'Isi konten informasi wajib diisi.',
            'konten.min' => 'Isi konten minimal 10 karakter.',
            'status.required' => 'Status publikasi wajib dipilih.',
            'gambar.mimes' => 'Gambar sampul harus berformat JPG atau PNG.',
            'gambar.mimetypes' => 'Gambar sampul harus berupa berkas JPG/PNG valid.',
            'gambar.max' => 'Ukuran gambar sampul maksimal 5 MB.',
        ];
    }
}
