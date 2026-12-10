@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Data Penduduk' : 'Tambah Data Penduduk')
@section('breadcrumb', 'Portal Admin / Data Penduduk / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Data Penduduk' : 'Tambah Data Penduduk')

@section('content')
<div class="max-w-4xl space-y-5">
    <div>
        <x-ui.button variant="outline" :href="route('admin.penduduk.index')" icon="arrow-left">
            Kembali ke Daftar Penduduk
        </x-ui.button>
    </div>

    <x-ui.card
        :title="$isEdit ? 'Formulir Pembaruan Data Penduduk' : 'Formulir Data Penduduk Baru'"
        subtitle="Pastikan NIK dan Nomor KK tepat 16 digit sesuai dokumen kependudukan."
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
            class="space-y-5"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input
                    name="nik"
                    label="Nomor Induk Kependudukan (NIK)"
                    :value="$penduduk->nik"
                    placeholder="16 digit angka NIK"
                    maxlength="16"
                    class="tabular-nums-strict"
                    required
                />

                <x-ui.input
                    name="no_kk"
                    label="Nomor Kartu Keluarga (KK)"
                    :value="$penduduk->no_kk"
                    placeholder="16 digit angka No. KK"
                    maxlength="16"
                    class="tabular-nums-strict"
                    required
                />

                <x-ui.input
                    name="nama_lengkap"
                    label="Nama Lengkap"
                    :value="$penduduk->nama_lengkap"
                    placeholder="Nama lengkap sesuai KTP/KK"
                    required
                />

                <x-ui.select
                    name="jenis_kelamin"
                    label="Jenis Kelamin"
                    :selected="$penduduk->jenis_kelamin"
                    placeholder="Pilih jenis kelamin"
                    :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"
                    required
                />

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

                <x-ui.input
                    name="pekerjaan"
                    label="Pekerjaan"
                    :value="$penduduk->pekerjaan"
                    placeholder="Contoh: Petani / Wiraswasta / Pelajar"
                />

                <x-ui.input
                    name="pendidikan"
                    label="Pendidikan Terakhir"
                    :value="$penduduk->pendidikan"
                    placeholder="Contoh: SMA/Sederajat, D3/S1"
                />
            </div>

            <x-ui.textarea
                name="alamat"
                label="Alamat Lengkap"
                :value="$penduduk->alamat"
                rows="3"
                placeholder="Nama jalan, nomor rumah, dan keterangan domisili"
                required
            />

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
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

                <x-ui.input
                    name="dusun"
                    label="Dusun"
                    :value="$penduduk->dusun"
                    placeholder="Dusun I"
                    required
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
