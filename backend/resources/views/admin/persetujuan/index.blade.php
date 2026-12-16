@extends('layouts.admin')

@section('title', 'Persetujuan Surat Kepala Desa')
@section('breadcrumb', 'Portal Admin / Layanan Warga / Persetujuan Surat')
@section('page_title', 'Persetujuan Surat Kepala Desa')

@section('content')
<div class="space-y-6">
    {{-- Tab Bar --}}
    <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB]" role="tablist">
        <a
            href="{{ route('admin.persetujuan.index', ['tab' => 'menunggu_persetujuan']) }}"
            role="tab"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'menunggu_persetujuan' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
        >
            <i data-lucide="file-check-2" class="w-4 h-4" aria-hidden="true"></i>
            <span>Menunggu Persetujuan</span>
            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-[6px] bg-[#83A65D] text-[#222A23] text-[11px] font-bold tabular-nums-strict">
                {{ $counts['menunggu_persetujuan'] }}
            </span>
        </a>
        <a
            href="{{ route('admin.persetujuan.index', ['tab' => 'disetujui']) }}"
            role="tab"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'disetujui' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
        >
            <i data-lucide="check-circle-2" class="w-4 h-4" aria-hidden="true"></i>
            <span>Disetujui ({{ $counts['disetujui'] }})</span>
        </a>
        <a
            href="{{ route('admin.persetujuan.index', ['tab' => 'ditolak']) }}"
            role="tab"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'ditolak' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
        >
            <i data-lucide="x-circle" class="w-4 h-4" aria-hidden="true"></i>
            <span>Ditolak ({{ $counts['ditolak'] }})</span>
        </a>
    </div>

    <x-ui.card padding="p-5">
        @if ($suratList->isEmpty())
            <x-ui.empty-state
                icon="file-check-2"
                title="Tidak ada surat pada antrean ini"
                description="Pengajuan surat yang telah diverifikasi Staf Desa akan tampil di sini untuk persetujuan Kepala Desa."
            />
        @else
            <x-ui.table :headers="['Kode & Nomor Surat', 'Pemohon', 'Jenis Surat', 'Diverifikasi Staf', 'Status', 'Aksi']">
                @foreach ($suratList as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->kode_pengajuan }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">{{ $row->nomor_surat ?: 'Belum terbit' }}</p>
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $row->masyarakat?->nama_lengkap ?? $row->user?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065]">{{ $row->masyarakat ? $row->masyarakat->dusun . ' · RT ' . $row->masyarakat->rt : '-' }}</p>
                        </td>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#222A23] text-[12px] font-bold mr-1.5">
                                {{ $row->jenisSurat?->kode ?? '-' }}
                            </span>
                            <span>{{ $row->jenisSurat?->nama ?? '-' }}</span>
                        </td>
                        <td>
                            <p class="text-[13px] font-medium text-[#222A23]">{{ $row->verifikator?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">{{ $row->diverifikasi_at?->format('d/m/Y H:i') }}</p>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$row->status" />
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.button
                                :variant="$row->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN ? 'primary' : 'outline'"
                                :href="route('admin.persetujuan.show', $row)"
                                icon="file-check-2"
                            >
                                {{ $row->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN ? 'Tinjau & Putuskan' : 'Detail' }}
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
