@extends('layouts.admin')

@section('title', 'Pengaturan Profil')
@section('breadcrumb', 'Portal Admin / Administrasi / Pengaturan Profil')
@section('page_title', 'Pengaturan Profil Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start max-w-5xl">
    {{-- Card 1: Informasi Profil --}}
    <div class="lg:col-span-7">
        <x-ui.card
            title="Informasi Akun"
            subtitle="Perbarui nama tampilan dan nomor telepon aktif Anda."
        >
            <div class="mb-6 pb-5 border-b border-[#EFECE3] grid grid-cols-1 sm:grid-cols-2 gap-4 text-[13px]">
                <div>
                    <p class="text-[#6D7065]">Alamat Email</p>
                    <p class="mt-0.5 font-semibold text-[#222A23]">{{ $user->email }}</p>
                </div>
                <div>
                    <p class="text-[#6D7065]">Peran &amp; Status Akun</p>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <x-ui.badge :status="$user->role" />
                        <x-ui.badge :status="$user->status_akun" />
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-[#6D7065]">Login Terakhir</p>
                    <p class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                        {{ $user->last_login_at ? $user->last_login_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : 'Belum tercatat' }}
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profil.update') }}" class="space-y-4" data-disable-on-submit novalidate>
                @csrf
                @method('PUT')

                <x-ui.input
                    name="nama"
                    label="Nama Lengkap"
                    :value="$user->nama"
                    placeholder="Masukkan nama lengkap"
                    required
                />

                <x-ui.input
                    name="no_hp"
                    label="Nomor Telepon / WhatsApp"
                    :value="$user->no_hp"
                    placeholder="Contoh: 081234567890"
                    helper="Opsional, digunakan untuk koordinasi internal perangkat desa."
                />

                <div class="pt-2 flex justify-end">
                    <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                        Simpan Perubahan Profil
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- Card 2: Ubah Kata Sandi --}}
    <div class="lg:col-span-5">
        <x-ui.card
            title="Keamanan &amp; Kata Sandi"
            subtitle="Gunakan kata sandi baru minimal 8 karakter."
        >
            <form method="POST" action="{{ route('admin.profil.password') }}" class="space-y-4" data-disable-on-submit novalidate>
                @csrf
                @method('PUT')

                <x-ui.input
                    name="current_password"
                    label="Kata Sandi Saat Ini"
                    type="password"
                    placeholder="Masukkan kata sandi saat ini"
                    autocomplete="current-password"
                    :passwordToggle="true"
                    required
                />

                <x-ui.input
                    name="password"
                    label="Kata Sandi Baru"
                    type="password"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    :passwordToggle="true"
                    required
                />

                <x-ui.input
                    name="password_confirmation"
                    label="Konfirmasi Kata Sandi Baru"
                    type="password"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    :passwordToggle="true"
                    required
                />

                <div class="pt-2">
                    <x-ui.button type="submit" variant="outline" icon="key-round" loadingText="Memperbarui..." :fullWidth="true">
                        Perbarui Kata Sandi
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</div>
@endsection
