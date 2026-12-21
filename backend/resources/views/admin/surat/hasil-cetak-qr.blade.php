@extends('layouts.admin')

@section('title', 'Hasil Cetak Cepat QR')
@section('breadcrumb', 'Portal Admin / Layanan Warga / Hasil Cetak Cepat QR')
@section('page_title', 'Hasil Cetak Cepat QR')

@section('content')
<div class="space-y-6">
    {{-- 3 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Surat Pernah Dicetak QR</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total_surat_dicetak'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Dokumen tercetak via loket Cetak Cepat QR</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Akumulasi Cetak</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['total_akumulasi_cetak'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Total pencetakan termasuk cetak ulang</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Terbit Belum Dicetak Loket</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#6D7065] leading-none tabular-nums-strict">{{ $kpi['belum_dicetak'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Surat disetujui yang belum dicetak staf</p>
        </div>
    </div>

    {{-- Sub-navigasi Persuratan --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB]">
            <a
                href="{{ route('admin.surat.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold text-[#6D7065] hover:text-[#222A23] transition-snappy"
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
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB] transition-snappy"
            >
                <i data-lucide="printer" class="w-4 h-4" aria-hidden="true"></i>
                <span>Hasil Cetak Cepat QR</span>
            </a>
        </div>

        @if ($isStaf)
            <x-ui.button variant="primary" :href="route('admin.cetak-cepat')" icon="qr-code">
                Buka Loket Cetak Cepat QR
            </x-ui.button>
        @else
            <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
        @endif
    </div>

    <x-ui.card
        title="Riwayat Hasil Cetak Cepat QR Kantor Desa"
        subtitle="Audit seluruh surat resmi yang dicetak melalui pemindaian QR Code SIDTB atau kode cetak 6 karakter."
        padding="p-5"
    >
        <form method="GET" action="{{ route('admin.surat.hasil-cetak-qr') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <div class="flex-1 min-w-[230px] max-w-md">
                <x-ui.input
                    name="q"
                    label="Cari Riwayat Cetak QR"
                    :value="$search"
                    placeholder="Nomor surat, kode cetak, nama pemohon, atau petugas..."
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="outline" icon="search">Cari</x-ui.button>
                @if ($search !== '')
                    <x-ui.button variant="outline" :href="route('admin.surat.hasil-cetak-qr')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($printedList->isEmpty())
            <x-ui.empty-state
                icon="printer"
                title="Belum ada riwayat Cetak Cepat QR"
                description="Surat resmi yang dicetak oleh Staf Desa melalui layanan Cetak Cepat QR akan tercatat otomatis di sini."
            />
        @else
            <x-ui.table :headers="['Nomor Surat & Kode Cetak', 'Pemohon & Jenis Surat', 'Dicetak Oleh (Staf)', 'Waktu Cetak Terakhir', 'Jumlah Cetak', 'Aksi']">
                @foreach ($printedList as $row)
                    @php
                        $totalPrint = max((int) $row->jumlah_cetak, (int) $row->dicetak_count);
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->nomor_surat ?: $row->kode_pengajuan }}</p>
                            <div class="mt-1 flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-[#EFECE3] text-[#222A23] text-[11px] font-bold tracking-wider tabular-nums-strict">
                                    {{ $row->kode_cetak ?: '-' }}
                                </span>
                                <span class="text-[11px] text-[#6D7065] tabular-nums-strict">{{ $row->kode_pengajuan }}</span>
                            </div>
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $row->masyarakat?->nama_lengkap ?? $row->user?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065]">
                                <span class="font-semibold text-[#222A23]">{{ $row->jenisSurat?->kode ?? '-' }}</span>
                                · {{ $row->jenisSurat?->nama ?? '-' }}
                            </p>
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="font-medium text-[#222A23]">{{ $row->pencetak?->nama ?? 'Staf Desa' }}</p>
                            <p class="text-[12px] text-[#6D7065]">Petugas Loket</p>
                        </td>
                        <td class="whitespace-nowrap tabular-nums-strict text-[13px] text-[#222A23]">
                            {{ $row->dicetak_pada?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ? $row->dicetak_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] bg-[#EAF3EC] text-[#235334] text-[12px] font-bold tabular-nums-strict">
                                {{ $totalPrint }} kali
                            </span>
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
                {{ $printedList->links() }}
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
