@extends('layouts.admin')

@section('title', 'Hasil Verifikasi Surat')
@section('breadcrumb', 'Portal Admin / Layanan Warga / Hasil Verifikasi Surat')
@section('page_title', 'Hasil Verifikasi Surat')

@section('content')
<div class="space-y-6">
    {{-- 4 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Sudah Diverifikasi</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total_diverifikasi'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Surat telah diperiksa Staf Desa</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Diteruskan ke Kades</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#234B6E] leading-none tabular-nums-strict">{{ $kpi['diteruskan'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Menunggu persetujuan Kepala Desa</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Dikembalikan Perbaikan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#855712] leading-none tabular-nums-strict">{{ $kpi['perlu_perbaikan'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Memerlukan pembaruan berkas warga</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Sudah Diputuskan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['selesai_keputusan'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Disetujui atau ditolak Kepala Desa</p>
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
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-[8px] text-[13px] font-semibold bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB] transition-snappy"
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

        @if ($isKades)
            <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
        @endif
    </div>

    <x-ui.card
        title="Daftar Hasil Verifikasi Berkas oleh Staf Desa"
        subtitle="Menampilkan rekam jejak surat yang telah diperiksa Staf Desa beserta nama verifikator, waktu verifikasi, catatan, dan status terkini."
        padding="p-5"
    >
        <form method="GET" action="{{ route('admin.surat.hasil-verifikasi') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <div class="flex-1 min-w-[230px] max-w-md">
                <x-ui.input
                    name="q"
                    label="Cari Hasil Verifikasi"
                    :value="$search"
                    placeholder="Kode pengajuan, pemohon, verifikator, atau catatan..."
                />
            </div>
            <div class="w-full sm:w-52">
                <x-ui.select
                    name="status"
                    label="Filter Status"
                    placeholder="Semua Status"
                    :selected="$status"
                    :options="[
                        'menunggu_persetujuan' => 'Menunggu Persetujuan',
                        'perlu_perbaikan' => 'Perlu Perbaikan',
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                    ]"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                @if ($search !== '' || $status !== '')
                    <x-ui.button variant="outline" :href="route('admin.surat.hasil-verifikasi')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($suratList->isEmpty())
            <x-ui.empty-state
                icon="clipboard-check"
                title="Belum ada hasil verifikasi surat"
                description="Pengajuan surat yang telah diverifikasi oleh Staf Desa akan tercatat di halaman ini."
            />
        @else
            <x-ui.table :headers="['Kode & Jenis Surat', 'Pemohon', 'Verifikator & Waktu', 'Catatan Verifikasi Staf', 'Status', 'Aksi']">
                @foreach ($suratList as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->kode_pengajuan }}</p>
                            <p class="text-[12px] text-[#6D7065]">
                                <span class="font-bold text-[#222A23]">{{ $row->jenisSurat?->kode ?? '-' }}</span>
                                · {{ $row->jenisSurat?->nama ?? '-' }}
                            </p>
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $row->masyarakat?->nama_lengkap ?? $row->user?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">NIK: {{ $row->masyarakat?->nik ?? '-' }}</p>
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="font-medium text-[#222A23]">{{ $row->verifikator?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                {{ $row->diverifikasi_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ? $row->diverifikasi_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                            </p>
                        </td>
                        <td>
                            <p class="text-[13px] text-[#222A23] max-w-xs line-clamp-2">
                                {{ $row->catatan_staf ?: 'Berkas dinyatakan lengkap oleh Staf Desa.' }}
                            </p>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$row->status" />
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <x-ui.button variant="outline" :href="route('admin.surat.show', $row)" icon="eye">
                                    Detail
                                </x-ui.button>
                                @if ($isKades && $row->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)
                                    <x-ui.button variant="primary" :href="route('admin.persetujuan.show', $row)" icon="file-check-2">
                                        Persetujuan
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
