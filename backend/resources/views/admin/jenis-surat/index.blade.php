@extends('layouts.admin')

@section('title', 'Master Jenis Surat')
@section('breadcrumb', 'Portal Admin / Data & Publikasi / Master Jenis Surat')
@section('page_title', 'Master Jenis Surat')

@section('content')
<div class="space-y-6">
    {{-- Live Counts --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Jenis Surat</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Layanan persuratan terdaftar</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Layanan Aktif</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['aktif'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Tersedia untuk diajukan warga</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Nonaktif</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#6D7065] leading-none tabular-nums-strict">{{ $kpi['nonaktif'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Disembunyikan dari katalog mobile</p>
        </div>
    </div>

    <x-ui.card padding="p-5">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
            <form method="GET" action="{{ route('admin.jenis-surat.index') }}" class="flex flex-wrap items-end gap-3 flex-1">
                <div class="flex-1 min-w-[220px] max-w-sm">
                    <x-ui.input
                        name="q"
                        label="Cari Jenis Surat"
                        :value="$search"
                        placeholder="Cari kode (SKD, SKU) atau nama..."
                    />
                </div>
                <div class="w-full sm:w-44">
                    <x-ui.select
                        name="status"
                        label="Status"
                        placeholder="Semua Status"
                        :selected="$statusFilter"
                        :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                    @if ($search !== '' || $statusFilter !== '')
                        <x-ui.button variant="outline" :href="route('admin.jenis-surat.index')">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            @if ($isStaf)
                <x-ui.button variant="primary" :href="route('admin.jenis-surat.create')" icon="plus">
                    Tambah Jenis Surat
                </x-ui.button>
            @else
                <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
            @endif
        </div>

        @if ($jenisSuratList->isEmpty())
            <x-ui.empty-state
                icon="folder-cog"
                title="Jenis surat tidak ditemukan"
                description="Belum ada konfigurasi jenis surat yang cocok dengan filter pencarian."
                :actionLabel="$isStaf ? 'Tambah Jenis Surat' : null"
                :actionHref="$isStaf ? route('admin.jenis-surat.create') : null"
            />
        @else
            <x-ui.table :headers="$isStaf ? ['Kode & Nama Surat', 'Persyaratan Lampiran', 'Estimasi & Status', 'Pengajuan', 'Aksi'] : ['Kode & Nama Surat', 'Persyaratan Lampiran', 'Estimasi & Status', 'Pengajuan']">
                @foreach ($jenisSuratList as $jenis)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#222A23] text-[12px] font-bold tracking-wide">
                                    {{ $jenis->kode }}
                                </span>
                                <span class="font-semibold text-[#222A23]">{{ $jenis->nama }}</span>
                            </div>
                            <p class="mt-1 text-[12px] text-[#6D7065] line-clamp-2">
                                {{ $jenis->deskripsi ?: 'Format: ' . $jenis->format_nomor }}
                            </p>
                        </td>
                        <td>
                            <ul class="space-y-0.5 text-[12px] text-[#222A23]">
                                @foreach (array_slice($jenis->syarat_lampiran ?? [], 0, 3) as $syarat)
                                    <li class="flex items-center gap-1.5">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-[#657B51] shrink-0" aria-hidden="true"></i>
                                        <span>{{ is_array($syarat) ? ($syarat['nama'] ?? '-') : $syarat }}</span>
                                    </li>
                                @endforeach
                                @if (count($jenis->syarat_lampiran ?? []) > 3)
                                    <li class="text-[#6D7065]">+{{ count($jenis->syarat_lampiran) - 3 }} syarat lainnya</li>
                                @endif
                            </ul>
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="text-[13px] font-medium text-[#222A23] tabular-nums-strict mb-1">
                                {{ $jenis->estimasi_hari }} hari kerja
                            </p>
                            <x-ui.badge :status="$jenis->aktif ? 'aktif' : 'nonaktif'" />
                        </td>
                        <td class="whitespace-nowrap tabular-nums-strict font-semibold text-[#222A23]">
                            {{ $jenis->pengajuan_surat_count }} berkas
                        </td>
                        @if ($isStaf)
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.button variant="outline" :href="route('admin.jenis-surat.edit', $jenis)" icon="pencil">
                                        Ubah
                                    </x-ui.button>
                                    <button
                                        type="button"
                                        data-modal-open="modal-delete-jenis-{{ $jenis->id }}"
                                        class="inline-flex items-center justify-center min-h-[40px] px-3 rounded-[8px] border border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] text-[13px] font-semibold hover:bg-[#F9DCDA] transition-snappy cursor-pointer"
                                    >
                                        <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @if ($isStaf)
        @foreach ($jenisSuratList as $jenis)
            <x-ui.modal-confirm
                :id="'modal-delete-jenis-' . $jenis->id"
                title="Hapus Jenis Surat?"
                :message="'Jenis surat ' . $jenis->nama . ' (' . $jenis->kode . ') akan dihapus. Penghapusan ditolak bila sudah pernah digunakan oleh warga.'"
                :action="route('admin.jenis-surat.destroy', $jenis)"
                method="DELETE"
                confirmText="Ya, Hapus"
                variant="danger"
                icon="trash-2"
            />
        @endforeach
    @endif
</div>
@endsection
