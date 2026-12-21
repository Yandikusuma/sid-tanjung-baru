@extends('layouts.admin')

@section('title', 'Data Penduduk & Verifikasi Akun')
@section('breadcrumb', 'Portal Admin / Data & Publikasi / Data Penduduk')
@section('page_title', 'Data Penduduk & Verifikasi Akun')

@section('content')
<div class="space-y-6">
    {{-- 3 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-[#6D7065]">Total Penduduk</span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EFECE3] text-[#263D2D]">
                    <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['total_penduduk'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Tercatat pada master kependudukan desa</p>
        </div>

        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-[#6D7065]">Akun Warga Aktif</span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EAF3EC] text-[#235334]">
                    <i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['warga_aktif'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Terhubung dengan aplikasi mobile warga</p>
        </div>

        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-[#6D7065]">Akun Menunggu Verifikasi</span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#FDF4E3] text-[#855712]">
                    <i data-lucide="clock" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['akun_menunggu'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Menunggu aktivasi oleh Staf Desa</p>
        </div>
    </div>

    {{-- Tab Bar & Primary Action --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB]" role="tablist">
            <a
                href="{{ route('admin.penduduk.index', ['tab' => 'penduduk']) }}"
                role="tab"
                aria-selected="{{ $tab === 'penduduk' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'penduduk' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
            >
                <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                <span>Data Penduduk</span>
            </a>
            <a
                href="{{ route('admin.penduduk.index', ['tab' => 'verifikasi']) }}"
                role="tab"
                aria-selected="{{ $tab === 'verifikasi' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'verifikasi' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
            >
                <i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
                <span>Verifikasi Akun Warga</span>
                @if ($kpi['akun_menunggu'] > 0)
                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-[6px] bg-[#83A65D] text-[#222A23] text-[11px] font-bold tabular-nums-strict">
                        {{ $kpi['akun_menunggu'] }}
                    </span>
                @endif
            </a>
        </div>

        <div class="flex items-center gap-2">
            @if ($isStaf && $tab === 'penduduk')
                <x-ui.button variant="primary" :href="route('admin.penduduk.create')" icon="user-plus">
                    Tambah Penduduk
                </x-ui.button>
            @elseif (! $isStaf)
                <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
            @endif
        </div>
    </div>

    {{-- TAB 1: Data Master Penduduk --}}
    @if ($tab === 'penduduk')
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('admin.penduduk.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <input type="hidden" name="tab" value="penduduk">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input
                        name="q"
                        label="Cari Penduduk"
                        :value="$search"
                        placeholder="Cari NIK, No. KK, atau nama lengkap..."
                    />
                </div>
                <div class="w-full sm:w-52">
                    <x-ui.select
                        name="dusun"
                        label="Filter Dusun"
                        placeholder="Semua Dusun"
                        :selected="$dusun"
                        :options="array_combine($dusunList, $dusunList)"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                    @if ($search !== '' || $dusun !== '')
                        <x-ui.button variant="outline" :href="route('admin.penduduk.index', ['tab' => 'penduduk'])">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            @if ($pendudukList->isEmpty())
                <x-ui.empty-state
                    icon="users"
                    title="Data penduduk tidak ditemukan"
                    description="Belum ada data penduduk yang cocok dengan pencarian atau filter yang dipilih."
                    :actionLabel="$isStaf ? 'Tambah Penduduk Baru' : null"
                    :actionHref="$isStaf ? route('admin.penduduk.create') : null"
                />
            @else
                <x-ui.table :headers="['NIK & No. KK', 'Nama', 'Wilayah', 'Status & Akun', 'Aksi']">
                    @foreach ($pendudukList as $row)
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->nik }}</p>
                                <p class="text-[12px] text-[#6D7065] tabular-nums-strict">KK: {{ $row->no_kk }}</p>
                            </td>
                            <td>
                                <p class="font-semibold text-[#222A23]">{{ $row->nama_lengkap }}</p>
                                <p class="text-[12px] text-[#6D7065]">
                                    {{ $row->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · {{ $row->pekerjaan ?: 'Belum diisi' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="font-medium text-[#222A23]">{{ $row->dusun }}</p>
                                <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                    RT {{ $row->rt }}{{ $row->rw ? ' / RW ' . $row->rw : '' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge :status="$row->status_penduduk === 'aktif' ? 'aktif' : 'nonaktif'" :label="ucfirst($row->status_penduduk)" />
                                    @if ($row->user)
                                        <x-ui.badge :status="$row->user->status_akun" />
                                    @else
                                        <x-ui.badge variant="neutral" label="Belum Ada Akun" />
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.button variant="outline" :href="route('admin.penduduk.show', $row)" icon="eye">
                                        Detail
                                    </x-ui.button>
                                    @if ($isStaf)
                                        <x-ui.button variant="outline" :href="route('admin.penduduk.edit', $row)" icon="pencil">
                                            Ubah
                                        </x-ui.button>
                                        <button
                                            type="button"
                                            data-modal-open="modal-delete-penduduk-{{ $row->id }}"
                                            class="inline-flex items-center justify-center min-h-[40px] px-3 rounded-[8px] border border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] text-[13px] font-semibold hover:bg-[#F9DCDA] transition-snappy cursor-pointer"
                                        >
                                            <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="mt-4">
                    {{ $pendudukList->links() }}
                </div>
            @endif
        </x-ui.card>

        @if ($isStaf)
            @foreach ($pendudukList as $row)
                <x-ui.modal-confirm
                    :id="'modal-delete-penduduk-' . $row->id"
                    title="Hapus Data Penduduk?"
                    :message="'Data penduduk atas nama ' . $row->nama_lengkap . ' (NIK ' . $row->nik . ') akan dihapus. Penghapusan ditolak bila sudah memiliki riwayat surat.'"
                    :action="route('admin.penduduk.destroy', $row)"
                    method="DELETE"
                    confirmText="Ya, Hapus"
                    variant="danger"
                    icon="trash-2"
                />
            @endforeach
        @endif
    @else
        {{-- TAB 2: Verifikasi Akun Warga --}}
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('admin.penduduk.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <input type="hidden" name="tab" value="verifikasi">
                <div class="flex-1 min-w-[240px]">
                    <x-ui.input
                        name="q"
                        label="Cari Akun Warga"
                        :value="$search"
                        placeholder="Cari nama, email, atau NIK pendaftar..."
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Cari</x-ui.button>
                    @if ($search !== '')
                        <x-ui.button variant="outline" :href="route('admin.penduduk.index', ['tab' => 'verifikasi'])">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            @if ($akunWarga->isEmpty())
                <x-ui.empty-state
                    icon="user-check"
                    title="Belum ada akun warga terdaftar"
                    description="Pendaftaran akun baru dari aplikasi mobile masyarakat akan muncul di sini untuk diverifikasi."
                />
            @else
                <x-ui.table :headers="$isStaf ? ['Akun Warga', 'NIK & Kecocokan Master', 'Status Akun', 'Tindakan'] : ['Akun Warga', 'NIK & Kecocokan Master', 'Status Akun']">
                    @foreach ($akunWarga as $akun)
                        @php
                            $matched = $akun->masyarakat ?? ($akun->nik ? ($matchedPendudukByNik[$akun->nik] ?? null) : null);
                        @endphp
                        <tr>
                            <td>
                                <p class="font-semibold text-[#222A23]">{{ $akun->nama }}</p>
                                <p class="text-[12px] text-[#6D7065]">{{ $akun->email }}{{ $akun->no_hp ? ' · ' . $akun->no_hp : '' }}</p>
                            </td>
                            <td>
                                <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $akun->nik ?? '-' }}</p>
                                @if ($matched)
                                    <p class="text-[12px] text-[#235334] font-medium">
                                        Cocok: {{ $matched->nama_lengkap }} ({{ $matched->dusun }} / RT {{ $matched->rt }})
                                    </p>
                                @else
                                    <p class="text-[12px] text-[#9A2E2A] font-medium">
                                        Belum ditemukan di master penduduk
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <x-ui.badge :status="$akun->status_akun" />
                            </td>
                            @if ($isStaf)
                                <td class="whitespace-nowrap">
                                    @if ($akun->status_akun !== \App\Models\User::STATUS_AKTIF)
                                        <button
                                            type="button"
                                            data-modal-open="modal-activate-akun-{{ $akun->id }}"
                                            class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 rounded-[8px] bg-[#263D2D] text-[#FFFDF7] text-[13px] font-semibold hover:bg-[#1D3023] transition-snappy cursor-pointer"
                                        >
                                            <i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
                                            <span>Aktifkan Akun</span>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            data-modal-open="modal-deactivate-akun-{{ $akun->id }}"
                                            class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 rounded-[8px] border border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] text-[13px] font-semibold hover:bg-[#F9DCDA] transition-snappy cursor-pointer"
                                        >
                                            <i data-lucide="user-x" class="w-4 h-4" aria-hidden="true"></i>
                                            <span>Nonaktifkan</span>
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="mt-4">
                    {{ $akunWarga->links() }}
                </div>
            @endif
        </x-ui.card>

        @if ($isStaf)
            @foreach ($akunWarga as $akun)
                @if ($akun->status_akun !== \App\Models\User::STATUS_AKTIF)
                    <x-ui.modal-confirm
                        :id="'modal-activate-akun-' . $akun->id"
                        title="Aktifkan Akun Warga?"
                        :message="'Akun ' . $akun->nama . ' (NIK ' . ($akun->nik ?? '-') . ') akan dihubungkan dengan data master penduduk dan diaktifkan agar dapat mengakses layanan mobile.'"
                        :action="route('admin.penduduk.akun.aktifkan', $akun)"
                        method="POST"
                        confirmText="Ya, Aktifkan Akun"
                        variant="primary"
                        icon="user-check"
                    />
                @else
                    <x-ui.modal-confirm
                        :id="'modal-deactivate-akun-' . $akun->id"
                        title="Nonaktifkan Akun Warga?"
                        :message="'Akun ' . $akun->nama . ' akan dinonaktifkan dan seluruh sesi login mobile-nya akan dicabut segera.'"
                        :action="route('admin.penduduk.akun.nonaktifkan', $akun)"
                        method="POST"
                        confirmText="Ya, Nonaktifkan"
                        variant="danger"
                        icon="user-x"
                    />
                @endif
            @endforeach
        @endif
    @endif
</div>
@endsection
