@extends('layouts.admin')

@section('title', 'Pengaduan Masyarakat')
@section('breadcrumb', 'Portal Admin / Layanan Warga / Pengaduan Masyarakat')
@section('page_title', 'Pengaduan Masyarakat & Disposisi')

@section('content')
<div class="space-y-6">
    {{-- 4 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Aduan Baru</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#855712] leading-none tabular-nums-strict">{{ $kpi['baru'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Belum ditanggapi atau didisposisikan</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Didisposisikan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#234B6E] leading-none tabular-nums-strict">{{ $kpi['didisposisikan'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Ditugaskan ke RT / Kepala Dusun</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Sedang Diproses</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#234B6E] leading-none tabular-nums-strict">{{ $kpi['diproses'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Dalam penanganan lapangan / staf</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Selesai</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['selesai'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Tuntas disertai tanggapan resmi</p>
        </div>
    </div>

    <x-ui.card padding="p-5">
        <form method="GET" action="{{ route('admin.pengaduan.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <div class="flex-1 min-w-[220px]">
                <x-ui.input
                    name="q"
                    label="Cari Pengaduan"
                    :value="$search"
                    placeholder="Nomor tiket, judul aduan, lokasi, atau pelapor..."
                />
            </div>
            <div class="w-full sm:w-44">
                <x-ui.select
                    name="kategori"
                    label="Kategori"
                    placeholder="Semua Kategori"
                    :selected="$kategori"
                    :options="array_combine($kategoriList, $kategoriList)"
                />
            </div>
            <div class="w-full sm:w-44">
                <x-ui.select
                    name="status"
                    label="Status"
                    placeholder="Semua Status"
                    :selected="$status"
                    :options="[
                        'baru' => 'Baru',
                        'didisposisikan' => 'Didisposisikan',
                        'diproses' => 'Diproses',
                        'selesai' => 'Selesai',
                        'ditolak' => 'Ditolak',
                    ]"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                @if ($search !== '' || $kategori !== '' || $status !== '')
                    <x-ui.button variant="outline" :href="route('admin.pengaduan.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($pengaduanList->isEmpty())
            <x-ui.empty-state
                icon="message-square-warning"
                title="Tidak ada pengaduan masyarakat"
                description="Belum ada laporan pengaduan warga yang sesuai dengan filter pencarian Anda."
            />
        @else
            <x-ui.table :headers="['Tiket & Tanggal', 'Judul & Lokasi', 'Pelapor', 'Penanggung Jawab', 'Status', 'Aksi']">
                @foreach ($pengaduanList as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#222A23] tabular-nums-strict">{{ $row->kode_pengaduan }}</p>
                            <p class="text-[12px] text-[#6D7065] tabular-nums-strict">{{ $row->created_at?->format('d/m/Y H:i') }}</p>
                        </td>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#52574C] text-[11px] font-semibold mb-1">
                                {{ $row->kategori }}
                            </span>
                            <p class="font-semibold text-[#222A23]">{{ $row->judul }}</p>
                            <p class="text-[12px] text-[#6D7065]">{{ $row->lokasi }}</p>
                        </td>
                        <td>
                            <p class="font-medium text-[#222A23]">{{ $row->pelapor?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-[#6D7065]">{{ $row->dusun ?? '-' }}{{ $row->rt ? ' / RT ' . $row->rt : '' }}</p>
                        </td>
                        <td>
                            @if ($row->petugasDitugaskan)
                                <p class="font-medium text-[#222A23]">{{ $row->petugasDitugaskan->nama }}</p>
                                <p class="text-[12px] text-[#6D7065]">{{ $row->petugasDitugaskan->wilayah_dusun ?: 'RT / Kepala Dusun' }}</p>
                            @else
                                <span class="text-[13px] text-[#6D7065]">Staf Desa</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$row->status" />
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.button variant="outline" :href="route('admin.pengaduan.show', $row)" icon="eye">
                                Detail
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $pengaduanList->links() }}
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
