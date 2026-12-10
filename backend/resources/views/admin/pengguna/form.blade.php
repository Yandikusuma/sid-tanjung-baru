@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Akun Petugas' : 'Tambah Akun Petugas')
@section('breadcrumb', 'Portal Admin / Manajemen Pengguna / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Akun Petugas' : 'Tambah Akun Petugas')

@section('content')
<div class="max-w-3xl space-y-5">
    <div>
        <x-ui.button variant="outline" :href="route('admin.pengguna.index')" icon="arrow-left">
            Kembali ke Manajemen Pengguna
        </x-ui.button>
    </div>

    <x-ui.card
        :title="$isEdit ? 'Perbarui Data Petugas' : 'Buat Akun Petugas Baru'"
        subtitle="Kelola akun Staf Desa (Web Portal Admin) dan RT / Kepala Dusun (Aplikasi Mobile)."
    >
        @if ($errors->any())
            <div class="mb-5">
                <x-ui.error-banner title="Periksa Data Akun Petugas" :message="$errors->first()" />
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.pengguna.update', $pengguna) : route('admin.pengguna.store') }}"
            class="space-y-5"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input name="nama" label="Nama Lengkap" :value="$pengguna->nama" placeholder="Nama lengkap petugas" required />
                <x-ui.input name="email" label="Alamat Email Login" type="email" :value="$pengguna->email" placeholder="petugas@tanjungbaru.test" required />
                <x-ui.input name="no_hp" label="Nomor Telepon / WhatsApp" :value="$pengguna->no_hp" placeholder="0812xxxxxxxx" />
                <x-ui.select
                    name="role"
                    label="Peran Petugas"
                    :selected="$pengguna->role"
                    :options="[
                        'staf_desa' => 'Staf Desa (Web Admin)',
                        'rt_kadus' => 'RT / Kepala Dusun (Mobile)',
                    ]"
                    required
                />
                <x-ui.input name="wilayah_dusun" label="Wilayah Dusun (Wajib untuk RT/Kadus)" :value="$pengguna->wilayah_dusun" placeholder="Contoh: Dusun I" />
                <x-ui.input name="wilayah_rt" label="Wilayah RT (Opsional)" :value="$pengguna->wilayah_rt" placeholder="Contoh: 001" maxlength="5" class="tabular-nums-strict" />
            </div>

            <div class="w-full sm:w-56">
                <x-ui.select
                    name="status_akun"
                    label="Status Akun"
                    :selected="$pengguna->status_akun ?? 'aktif'"
                    :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                    required
                />
            </div>

            <div class="pt-4 border-t border-[#EFECE3] grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input
                    name="password"
                    :label="$isEdit ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi Awal'"
                    type="password"
                    placeholder="Minimal 8 karakter"
                    :passwordToggle="true"
                    :required="! $isEdit"
                />
                <x-ui.input
                    name="password_confirmation"
                    label="Konfirmasi Kata Sandi"
                    type="password"
                    placeholder="Ulangi kata sandi"
                    :passwordToggle="true"
                    :required="! $isEdit"
                />
            </div>

            <div class="pt-3 border-t border-[#EFECE3] flex items-center justify-end gap-2.5">
                <x-ui.button variant="outline" :href="route('admin.pengguna.index')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun Petugas' }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
