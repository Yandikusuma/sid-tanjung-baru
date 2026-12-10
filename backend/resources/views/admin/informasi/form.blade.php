@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Informasi Publik' : 'Tambah Informasi Publik')
@section('breadcrumb', 'Portal Admin / Informasi Publik / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Informasi Publik' : 'Tambah Informasi Publik')

@section('content')
<div class="max-w-3xl space-y-5">
    <div>
        <x-ui.button variant="outline" :href="route('admin.informasi.index')" icon="arrow-left">
            Kembali ke Daftar Informasi
        </x-ui.button>
    </div>

    <x-ui.card :title="$isEdit ? 'Perbarui Konten Publikasi' : 'Buat Konten Publikasi Baru'">
        @if ($errors->any())
            <div class="mb-5">
                <x-ui.error-banner title="Periksa Isian Konten" :message="$errors->first()" />
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.informasi.update', $informasi) : route('admin.informasi.store') }}"
            enctype="multipart/form-data"
            class="space-y-5"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-ui.input name="judul" label="Judul Informasi" :value="$informasi->judul" placeholder="Judul berita, pengumuman, atau kegiatan desa" required />

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.select
                    name="kategori"
                    label="Jenis Konten"
                    :selected="$informasi->kategori"
                    :options="[
                        'berita' => 'Berita',
                        'pengumuman' => 'Pengumuman',
                        'kegiatan' => 'Kegiatan',
                    ]"
                    required
                />

                <x-ui.select
                    name="status"
                    label="Status Publikasi"
                    :selected="$informasi->status"
                    :options="[
                        'terbit' => 'Dipublikasikan',
                        'draft' => 'Draf',
                        'arsip' => 'Arsip',
                    ]"
                    required
                />

                <x-ui.input
                    name="tanggal_kegiatan"
                    label="Tanggal Kegiatan (Opsional)"
                    type="date"
                    :value="$informasi->tanggal_kegiatan?->format('Y-m-d')"
                />
            </div>

            <x-ui.textarea
                name="ringkasan"
                label="Ringkasan Singkat (Opsional)"
                :value="$informasi->ringkasan"
                rows="2"
                placeholder="Ringkasan 1–2 kalimat yang muncul di daftar informasi mobile."
            />

            <x-ui.textarea
                name="konten"
                label="Isi Konten Lengkap"
                :value="$informasi->konten"
                rows="7"
                placeholder="Tulis uraian lengkap informasi publik desa..."
                required
            />

            <div class="space-y-2">
                <label for="gambar" class="block text-[14px] font-medium text-[#222A23]">
                    Gambar Sampul (Opsional, JPG/PNG maks 5 MB)
                </label>

                @if ($isEdit && $informasi->gambar_path)
                    <div class="flex flex-wrap items-center gap-4 p-3 rounded-[8px] bg-[#F6F3EB] border border-[#DED9CB]">
                        <img src="{{ route('media.informasi.cover', $informasi) }}" alt="Sampul" class="w-28 h-20 object-cover rounded-[6px] border border-[#DED9CB]">
                        <label class="inline-flex items-center gap-2 text-[13px] text-[#9A2E2A] font-medium cursor-pointer">
                            <input type="checkbox" name="hapus_gambar" value="1" class="w-4 h-4 accent-[#9A2E2A]">
                            <span>Hapus gambar sampul saat ini</span>
                        </label>
                    </div>
                @endif

                <input
                    id="gambar"
                    name="gambar"
                    type="file"
                    accept=".jpg,.jpeg,.png"
                    class="w-full px-3 py-2 rounded-[8px] border border-[#DED9CB] bg-[#FFFDF7] text-[13px] text-[#222A23]"
                />
            </div>

            <div class="pt-3 border-t border-[#EFECE3] flex items-center justify-end gap-2.5">
                <x-ui.button variant="outline" :href="route('admin.informasi.index')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Informasi' }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
