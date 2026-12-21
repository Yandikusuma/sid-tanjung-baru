@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Data Penduduk' : 'Tambah Data Penduduk')
@section('breadcrumb', 'Portal Admin / Data Penduduk / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Data Penduduk' : 'Tambah Data Penduduk')

@section('content')
<div class="max-w-4xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-ui.button variant="outline" :href="route('admin.penduduk.index')" icon="arrow-left">
            Kembali ke Daftar Penduduk
        </x-ui.button>
        @if ($isEdit)
            <x-ui.button variant="outline" :href="route('admin.penduduk.show', $penduduk)" icon="eye">
                Lihat Detail Penduduk
            </x-ui.button>
        @endif
    </div>

    <x-ui.card
        :title="$isEdit ? 'Formulir Pembaruan Data Penduduk' : 'Formulir Data Penduduk Baru'"
        subtitle="Susunan kolom identitas utama mengikuti format e-KTP Republik Indonesia untuk memudahkan pencocokan berkas."
    >
        @if ($errors->any())
            <div class="mb-5">
                <x-ui.error-banner
                    title="Periksa Kembali Isian Formulir"
                    :message="$errors->first()"
                />
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.penduduk.update', $penduduk) : route('admin.penduduk.store') }}"
            class="space-y-6"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Bagian 1: Identitas Sesuai Urutan e-KTP Indonesia --}}
            <div class="space-y-4">
                <div class="pb-2 border-b border-[#EFECE3]">
                    <h3 class="text-[14px] font-bold text-[#222A23]">Identitas Sesuai e-KTP</h3>
                    <p class="text-[12px] text-[#6D7065]">Isikan data penduduk persis sesuai kartu tanda penduduk elektronik.</p>
                </div>

                {{-- 1. NIK --}}
                <x-ui.input
                    name="nik"
                    label="NIK"
                    :value="$penduduk->nik"
                    placeholder="16 digit angka NIK"
                    maxlength="16"
                    class="tabular-nums-strict"
                    required
                />

                {{-- 2. Nama (input name="nama_lengkap" untuk kompatibilitas DB/API) --}}
                <x-ui.input
                    name="nama_lengkap"
                    label="Nama"
                    :value="$penduduk->nama_lengkap"
                    placeholder="Nama sesuai e-KTP"
                    required
                />

                {{-- 3. Tempat Lahir & Tanggal Lahir (side-by-side) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input
                        name="tempat_lahir"
                        label="Tempat Lahir"
                        :value="$penduduk->tempat_lahir"
                        placeholder="Contoh: Muaro Jambi"
                        required
                    />

                    <x-ui.input
                        name="tanggal_lahir"
                        label="Tanggal Lahir"
                        type="date"
                        :value="$penduduk->tanggal_lahir?->format('Y-m-d')"
                        required
                    />
                </div>

                {{-- 4. Jenis Kelamin --}}
                <x-ui.select
                    name="jenis_kelamin"
                    label="Jenis Kelamin"
                    :selected="$penduduk->jenis_kelamin"
                    placeholder="Pilih jenis kelamin"
                    :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"
                    required
                />

                {{-- 5. Alamat --}}
                <x-ui.textarea
                    name="alamat"
                    label="Alamat"
                    :value="$penduduk->alamat"
                    rows="3"
                    placeholder="Nama jalan, nomor rumah, dan keterangan domisili sesuai e-KTP"
                    required
                />

                {{-- 6. RT & RW (Opsional) + 7. Kel/Desa (sub-baris menjorok langsung di bawah Alamat) --}}
                <div class="ml-1 sm:ml-5 pl-4 sm:pl-5 border-l-2 border-[#DED9CB] space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input
                            name="rt"
                            label="RT"
                            :value="$penduduk->rt"
                            placeholder="001"
                            maxlength="5"
                            class="tabular-nums-strict"
                            required
                        />

                        <x-ui.input
                            name="rw"
                            label="RW (Opsional)"
                            :value="$penduduk->rw"
                            placeholder="001"
                            maxlength="5"
                            class="tabular-nums-strict"
                        />
                    </div>

                    <x-ui.input
                        name="kel_desa"
                        label="Kel/Desa"
                        :value="$penduduk->kel_desa ?: 'Tanjung Baru'"
                        placeholder="Tanjung Baru"
                        maxlength="100"
                        required
                    />
                </div>

                {{-- 8. Agama --}}
                <x-ui.select
                    name="agama"
                    label="Agama"
                    :selected="$penduduk->agama"
                    :options="[
                        'Islam' => 'Islam',
                        'Kristen Protestan' => 'Kristen Protestan',
                        'Katolik' => 'Katolik',
                        'Hindu' => 'Hindu',
                        'Buddha' => 'Buddha',
                        'Konghucu' => 'Konghucu',
                    ]"
                    required
                />

                {{-- 9. Status Perkawinan --}}
                <x-ui.select
                    name="status_perkawinan"
                    label="Status Perkawinan"
                    :selected="$penduduk->status_perkawinan"
                    placeholder="Pilih status perkawinan"
                    :options="[
                        'Belum Kawin' => 'Belum Kawin',
                        'Kawin' => 'Kawin',
                        'Cerai Hidup' => 'Cerai Hidup',
                        'Cerai Mati' => 'Cerai Mati',
                    ]"
                    required
                />

                {{-- 10. Pekerjaan --}}
                <x-ui.input
                    name="pekerjaan"
                    label="Pekerjaan"
                    :value="$penduduk->pekerjaan"
                    placeholder="Contoh: Petani / Wiraswasta / Pelajar"
                />

                {{-- 11. Kewarganegaraan --}}
                <x-ui.select
                    name="kewarganegaraan"
                    label="Kewarganegaraan"
                    :selected="$penduduk->kewarganegaraan ?: 'WNI'"
                    :options="[
                        'WNI' => 'WNI (Warga Negara Indonesia)',
                        'WNA' => 'WNA (Warga Negara Asing)',
                    ]"
                    required
                />
            </div>

            {{-- Bagian 2: Data Administrasi Desa (Non-KTP) --}}
            <div class="pt-5 border-t border-[#DED9CB] space-y-4">
                <div class="pb-2 border-b border-[#EFECE3]">
                    <h3 class="text-[14px] font-bold text-[#222A23]">Data Administrasi Desa</h3>
                    <p class="text-[12px] text-[#6D7065]">Kelengkapan data kartu keluarga, wilayah dusun, pendidikan, dan status kependudukan desa.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input
                        name="no_kk"
                        label="No. KK"
                        :value="$penduduk->no_kk"
                        placeholder="16 digit angka No. KK"
                        maxlength="16"
                        class="tabular-nums-strict"
                        required
                    />

                    <x-ui.input
                        name="dusun"
                        label="Dusun"
                        :value="$penduduk->dusun"
                        placeholder="Dusun I"
                        required
                    />

                    <x-ui.input
                        name="pendidikan"
                        label="Pendidikan Terakhir"
                        :value="$penduduk->pendidikan"
                        placeholder="Contoh: SMA/Sederajat, D3/S1"
                    />

                    <x-ui.select
                        name="status_penduduk"
                        label="Status Penduduk"
                        :selected="$penduduk->status_penduduk"
                        :options="[
                            'aktif' => 'Aktif',
                            'pindah' => 'Pindah',
                            'meninggal' => 'Meninggal',
                        ]"
                        required
                    />
                </div>
            </div>

            <div class="pt-3 border-t border-[#EFECE3] flex items-center justify-end gap-2.5">
                <x-ui.button variant="outline" :href="route('admin.penduduk.index')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data Penduduk' }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
