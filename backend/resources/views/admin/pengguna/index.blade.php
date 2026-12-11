@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('breadcrumb', 'Portal Admin / Administrasi / Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna Petugas')

@section('content')
<div class="space-y-6">
    {{-- 3 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Petugas</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total_petugas'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Akun Staf Desa &amp; RT/Kadus</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Staf Desa</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#234B6E] leading-none tabular-nums-strict">{{ $kpi['staf_desa'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Operator Portal Web Admin</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">RT / Kepala Dusun</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['rt_kadus'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Petugas disposisi lapangan mobile</p>
        </div>
    </div>

    <x-ui.card padding="p-5">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
            <form method="GET" action="{{ route('admin.pengguna.index') }}" class="flex flex-wrap items-end gap-3 flex-1">
                <div class="flex-1 min-w-[200px] max-w-sm">
                    <x-ui.input name="q" label="Cari Petugas" :value="$search" placeholder="Nama, email, atau dusun..." />
                </div>
                <div class="w-44">
                    <x-ui.select
                        name="role"
                        label="Peran"
                        placeholder="Semua Peran"
                        :selected="$role"
                        :options="['staf_desa' => 'Staf Desa', 'rt_kadus' => 'RT / Kepala Dusun']"
                    />
                </div>
                <div class="w-40">
                    <x-ui.select
                        name="status"
                        label="Status"
                        placeholder="Semua"
                        :selected="$status"
                        :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                    @if ($search !== '' || $role !== '' || $status !== '')
                        <x-ui.button variant="outline" :href="route('admin.pengguna.index')">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            <x-ui.button variant="primary" :href="route('admin.pengguna.create')" icon="user-plus">
                Tambah Petugas
            </x-ui.button>
        </div>

        @if ($penggunaList->isEmpty())
            <x-ui.empty-state
                icon="users"
                title="Tidak ada akun petugas ditemukan"
                description="Tambahkan akun Staf Desa atau RT / Kepala Dusun untuk mengoperasikan layanan desa."
                actionLabel="Tambah Petugas Baru"
                :actionHref="route('admin.pengguna.create')"
            />
        @else
            <x-ui.table :headers="['Nama & Kontak', 'Peran & Wilayah', 'Status Akun', 'Login Terakhir', 'Aksi']">
                @foreach ($penggunaList as $akun)
                    <tr>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $akun->nama }}</p>
                            <p class="text-[12px] text-[#6D7065]">{{ $akun->email }}{{ $akun->no_hp ? ' · ' . $akun->no_hp : '' }}</p>
                        </td>
                        <td>
                            <x-ui.badge :status="$akun->role" />
                            @if ($akun->wilayah_dusun)
                                <p class="mt-1 text-[12px] text-[#6D7065]">
                                    {{ $akun->wilayah_dusun }}{{ $akun->wilayah_rt ? ' / RT ' . $akun->wilayah_rt : '' }}
                                </p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$akun->status_akun" />
                        </td>
                        <td class="whitespace-nowrap text-[13px] text-[#6D7065] tabular-nums-strict">
                            {{ $akun->last_login_at ? $akun->last_login_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'Belum pernah' }}
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <x-ui.button variant="outline" :href="route('admin.pengguna.edit', $akun)" icon="pencil">Ubah</x-ui.button>
                                @if ((int) $akun->id === (int) auth()->id())
                                    <x-ui.badge variant="neutral" icon="user-check" label="Akun Anda" />
                                @else
                                    <button
                                        type="button"
                                        data-modal-open="modal-toggle-user-{{ $akun->id }}"
                                        class="inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-[8px] border text-[13px] font-semibold transition-snappy cursor-pointer {{ $akun->status_akun === \App\Models\User::STATUS_AKTIF ? 'border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] hover:bg-[#F9DCDA]' : 'border-[#C9E2CF] bg-[#EAF3EC] text-[#235334] hover:bg-[#D9ECDD]' }}"
                                    >
                                        <i data-lucide="{{ $akun->status_akun === \App\Models\User::STATUS_AKTIF ? 'user-x' : 'user-check' }}" class="w-4 h-4" aria-hidden="true"></i>
                                        <span>{{ $akun->status_akun === \App\Models\User::STATUS_AKTIF ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $penggunaList->links() }}
            </div>
        @endif
    </x-ui.card>

    @foreach ($penggunaList as $akun)
        @if ((int) $akun->id !== (int) auth()->id())
            @php($isAktif = $akun->status_akun === \App\Models\User::STATUS_AKTIF)
            <x-ui.modal-confirm
                :id="'modal-toggle-user-' . $akun->id"
                :title="$isAktif ? 'Nonaktifkan Akun Petugas?' : 'Aktifkan Kembali Akun Petugas?'"
                :message="$isAktif
                    ? 'Akun ' . $akun->nama . ' akan dinonaktifkan dan seluruh sesi API-nya segera dicabut.'
                    : 'Akun ' . $akun->nama . ' akan diaktifkan kembali sesuai perannya.'"
                :action="route('admin.pengguna.toggle-status', $akun)"
                method="POST"
                :confirmText="$isAktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                :variant="$isAktif ? 'danger' : 'primary'"
                :icon="$isAktif ? 'user-x' : 'user-check'"
            />
        @endif
    @endforeach
</div>
@endsection
