@extends('layouts.admin')

@section('title', 'Pengajuan Surat')
@section('breadcrumb', 'Portal Admin / Layanan Warga / Pengajuan Surat')
@section('page_title', 'Pengajuan Surat Warga')

@section('content')
<div class="space-y-6">
    {{-- 4 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Pengajuan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Seluruh permohonan tercatat</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Menunggu Verifikasi</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#855712] leading-none tabular-nums-strict">{{ $kpi['menunggu_verifikasi'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Perlu diperiksa Staf Desa</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Perlu Perbaikan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#855712] leading-none tabular-nums-strict">{{ $kpi['perlu_perbaikan'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Menunggu pembaruan berkas warga</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Disetujui &amp; Terbit</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['disetujui'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Siap unduh atau cetak cepat QR</p>
        </div>
    </div>

    <x-ui.card padding="p-5">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
            <form method="GET" action="{{ route('admin.surat.index') }}" class="flex flex-wrap items-end gap-3 flex-1">
                <div class="flex-1 min-w-[230px] max-w-md">
                    <x-ui.input
                        name="q"
                        label="Cari Pengajuan"
                        :value="$search"
                        placeholder="Kode pengajuan, nomor surat, nama, atau NIK..."
                    />
                </div>
                <div class="w-full sm:w-52">
                    <x-ui.select
                        name="status"
                        label="Filter Status"
                        placeholder="Semua Status"
                        :selected="$status"
                        :options="[
                            'menunggu_verifikasi' => 'Menunggu Verifikasi',
                            'perlu_perbaikan' => 'Perlu Perbaikan',
                            'menunggu_persetujuan' => 'Menunggu Persetujuan',
                            'disetujui' => 'Disetujui',
                            'ditolak' => 'Ditolak',
                        ]"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                    @if ($search !== '' || $status !== '')
                        <x-ui.button variant="outline" :href="route('admin.surat.index')">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            <x-ui.button variant="primary" :href="route('admin.cetak-cepat')" icon="qr-code">
                Cetak Cepat QR
            </x-ui.button>
        </div>

        @if ($suratList->isEmpty())
            <x-ui.empty-state
                icon="file-text"
                title="Tidak ada pengajuan surat"
                description="Belum ada pengajuan surat yang sesuai dengan filter atau kata kunci pencarian."
            />
        @else
            <x-ui.table :headers="['Kode & Nomor Surat', 'Pemohon', 'Jenis Surat', 'Status', 'Aksi']">
                @foreach ($suratList as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->kode_pengajuan }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                {{ $row->nomor_surat ?: $row->created_at?->format('d/m/Y H:i') }}
                            </p>
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $row->masyarakat?->nama_lengkap ?? $row->user?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                NIK: {{ $row->masyarakat?->nik ?? '-' }}
                            </p>
                        </td>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#222A23] text-[12px] font-bold mr-1.5">
                                {{ $row->jenisSurat?->kode ?? '-' }}
                            </span>
                            <span>{{ $row->jenisSurat?->nama ?? '-' }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$row->status" />
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.button variant="outline" :href="route('admin.surat.show', $row)" icon="eye">
                                Detail
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $suratList->links() }}
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
