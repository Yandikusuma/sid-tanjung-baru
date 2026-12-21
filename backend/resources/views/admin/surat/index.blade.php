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

    {{-- Sub-navigasi Alur Pengajuan -> Verifikasi & Cetak Cepat QR --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB]">
            <a
                href="{{ route('admin.surat.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB] transition-snappy"
            >
                <i data-lucide="file-text" class="w-4 h-4" aria-hidden="true"></i>
                <span>Semua Pengajuan</span>
            </a>
            <a
                href="{{ route('admin.surat.hasil-verifikasi') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold text-[#6D7065] hover:text-[#222A23] transition-snappy"
            >
                <i data-lucide="clipboard-check" class="w-4 h-4" aria-hidden="true"></i>
                <span>Hasil Verifikasi Surat</span>
            </a>
            <a
                href="{{ route('admin.surat.hasil-cetak-qr') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold text-[#6D7065] hover:text-[#222A23] transition-snappy"
            >
                <i data-lucide="printer" class="w-4 h-4" aria-hidden="true"></i>
                <span>Hasil Cetak Cepat QR</span>
            </a>
        </div>

        @if ($isStaf)
            <x-ui.button variant="primary" :href="route('admin.cetak-cepat')" icon="qr-code">
                Cetak Cepat QR
            </x-ui.button>
        @else
            <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
        @endif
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
                            <div class="flex items-center gap-2">
                                @if ($isStaf && $row->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)
                                    <x-ui.button variant="outline" :href="route('admin.surat.show', $row)" icon="clipboard-check">
                                        Verifikasi
                                    </x-ui.button>
                                @elseif ($isStaf && $row->status === \App\Models\PengajuanSurat::STATUS_DISETUJUI && $row->kode_cetak)
                                    <x-ui.button variant="outline" :href="route('admin.surat.show', $row)" icon="eye">
                                        Detail
                                    </x-ui.button>
                                    <x-ui.button variant="outline" :href="route('admin.cetak-cepat', ['kode' => $row->kode_cetak])" icon="qr-code">
                                        Cetak QR
                                    </x-ui.button>
                                @else
                                    <x-ui.button variant="outline" :href="route('admin.surat.show', $row)" icon="eye">
                                        Detail
                                    </x-ui.button>
                                @endif
                            </div>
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
