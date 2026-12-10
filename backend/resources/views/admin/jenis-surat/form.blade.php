@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Master Jenis Surat' : 'Tambah Master Jenis Surat')
@section('breadcrumb', 'Portal Admin / Master Jenis Surat / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Master Jenis Surat' : 'Tambah Master Jenis Surat')

@section('content')
<div class="max-w-3xl space-y-5">
    <div>
        <x-ui.button variant="outline" :href="route('admin.jenis-surat.index')" icon="arrow-left">
            Kembali ke Master Jenis Surat
        </x-ui.button>
    </div>

    <x-ui.card
        :title="$isEdit ? 'Perbarui Konfigurasi Jenis Surat' : 'Konfigurasi Jenis Surat Baru'"
        subtitle="Daftar syarat lampiran diisi satu syarat per baris."
    >
        @if ($errors->any())
            <div class="mb-5">
                <x-ui.error-banner
                    title="Validasi Formulir Gagal"
                    :message="$errors->first()"
                />
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.jenis-surat.update', $jenisSurat) : route('admin.jenis-surat.store') }}"
            class="space-y-5"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input
                    name="kode"
                    label="Kode Surat"
                    :value="$jenisSurat->kode"
                    placeholder="Contoh: SKD"
                    maxlength="10"
                    class="uppercase font-semibold"
                    required
                />

                <div class="md:col-span-2">
                    <x-ui.input
                        name="nama"
                        label="Nama Resmi Surat"
                        :value="$jenisSurat->nama"
                        placeholder="Contoh: Surat Keterangan Domisili"
                        required
                    />
                </div>
            </div>

            <x-ui.textarea
                name="deskripsi"
                label="Deskripsi Layanan"
                :value="$jenisSurat->deskripsi"
                rows="3"
                placeholder="Penjelasan singkat kegunaan surat untuk ditampilkan kepada warga."
            />

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <x-ui.input
                        name="format_nomor"
                        label="Format Penomoran Otomatis"
                        :value="$jenisSurat->format_nomor"
                        placeholder="470/{urutan}/SKD/TB/{bulan_romawi}/{tahun}"
                        helper="Placeholder tersedia: {urutan}, {kode}, {bulan_romawi}, {tahun}."
                        required
                    />
                </div>

                <x-ui.input
                    name="estimasi_hari"
                    label="Estimasi Hari Kerja"
                    type="number"
                    min="1"
                    max="30"
                    :value="$jenisSurat->estimasi_hari ?? 2"
                    class="tabular-nums-strict"
                    required
                />
            </div>

            <x-ui.input
                name="template_pdf"
                label="Kode Template PDF"
                :value="$jenisSurat->template_pdf"
                placeholder="pdf.surat-resmi"
                helper="Mengacu pada template surat resmi Pemerintah Desa Tanjung Baru."
                required
            />

            <x-ui.textarea
                name="persyaratan"
                label="Persyaratan Lampiran (1 Syarat per Baris)"
                :value="$persyaratanText"
                rows="5"
                placeholder="Foto/Scan KTP Pemohon&#10;Foto/Scan Kartu Keluarga (KK)"
                helper="Setiap baris otomatis tersimpan sebagai daftar syarat lampiran dinamis."
                required
            />

            <label class="inline-flex items-center gap-2.5 text-[14px] font-medium text-[#222A23] cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="aktif"
                    value="1"
                    @checked(old('aktif', $jenisSurat->aktif ?? true))
                    class="w-4 h-4 rounded border-[#DED9CB] accent-[#263D2D]"
                />
                <span>Aktifkan jenis surat ini agar dapat diajukan oleh masyarakat</span>
            </label>

            <div class="pt-3 border-t border-[#EFECE3] flex items-center justify-end gap-2.5">
                <x-ui.button variant="outline" :href="route('admin.jenis-surat.index')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jenis Surat' }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
