@extends('layouts.admin')

@section('title', 'Pusat Laporan PDF')
@section('breadcrumb', 'Portal Admin / Administrasi / Laporan PDF')
@section('page_title', 'Pusat Laporan Rekapitulasi PDF')

@section('content')
<div class="space-y-6 max-w-5xl">
    @if ($errors->any())
        <x-ui.error-banner title="Parameter Laporan Tidak Valid" :message="$errors->first()" />
    @endif

    {{-- 3 Report Category Selector Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ([
            'surat' => ['title' => 'Pelayanan Surat', 'desc' => 'Rekap pengajuan, persetujuan, nomor surat & kode cetak.', 'icon' => 'file-text', 'count' => $counts['surat'] . ' berkas'],
            'pengaduan' => ['title' => 'Pengaduan Masyarakat', 'desc' => 'Rekap laporan warga, disposisi RT/Kadus & penyelesaian.', 'icon' => 'message-square-warning', 'count' => $counts['pengaduan'] . ' tiket'],
            'anggaran' => ['title' => 'Realisasi APBDes', 'desc' => 'Rekap pagu pendapatan, belanja & serapan anggaran tahunan.', 'icon' => 'wallet', 'count' => $counts['anggaran'] . ' pos'],
        ] as $key => $meta)
            @php($active = $kategori === $key)
            <a
                href="{{ route('admin.laporan.index', ['kategori' => $key]) }}"
                class="block p-5 rounded-[12px] border transition-snappy {{ $active ? 'bg-[#FFFDF7] border-[#263D2D] ring-1 ring-[#263D2D]' : 'bg-[#FFFDF7] border-[#DED9CB] hover:border-[#657B51]' }}"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="flex items-center justify-center w-9 h-9 rounded-[8px] {{ $active ? 'bg-[#263D2D] text-[#FFFDF7]' : 'bg-[#EFECE3] text-[#263D2D]' }}">
                        <i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                    <span class="text-[12px] font-semibold text-[#6D7065] tabular-nums-strict">{{ $meta['count'] }}</span>
                </div>
                <h2 class="mt-3 text-[15px] font-bold text-[#222A23]">{{ $meta['title'] }}</h2>
                <p class="mt-1 text-[12px] text-[#6D7065] leading-relaxed">{{ $meta['desc'] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Filter & Export Panel --}}
    <x-ui.card
        :title="match($kategori) {
            'pengaduan' => 'Filter Laporan Pengaduan Masyarakat',
            'anggaran' => 'Filter Laporan Transparansi APBDes',
            default => 'Filter Laporan Pelayanan Surat',
        }"
        subtitle="Pilih rentang tanggal atau tahun anggaran lalu pratinjau atau unduh berkas PDF resmi A4."
    >
        <form method="GET" action="{{ route('admin.laporan.cetak') }}" target="_blank" class="space-y-5">
            <input type="hidden" name="kategori" value="{{ $kategori }}">

            @if ($kategori === 'surat')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <x-ui.input name="tanggal_awal" label="Tanggal Awal" type="date" :value="old('tanggal_awal')" />
                    <x-ui.input name="tanggal_akhir" label="Tanggal Akhir" type="date" :value="old('tanggal_akhir')" />
                    <x-ui.select
                        name="status"
                        label="Filter Status (Opsional)"
                        placeholder="Semua Status"
                        :selected="old('status')"
                        :options="[
                            'menunggu_verifikasi' => 'Menunggu Verifikasi',
                            'perlu_perbaikan' => 'Perlu Perbaikan',
                            'menunggu_persetujuan' => 'Menunggu Persetujuan',
                            'disetujui' => 'Disetujui',
                            'ditolak' => 'Ditolak',
                        ]"
                    />
                </div>
            @elseif ($kategori === 'pengaduan')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <x-ui.input name="tanggal_awal" label="Tanggal Awal" type="date" :value="old('tanggal_awal')" />
                    <x-ui.input name="tanggal_akhir" label="Tanggal Akhir" type="date" :value="old('tanggal_akhir')" />
                    <x-ui.select
                        name="kategori_aduan"
                        label="Kategori Aduan"
                        placeholder="Semua Kategori"
                        :selected="old('kategori_aduan')"
                        :options="array_combine($kategoriAduanList, $kategoriAduanList)"
                    />
                    <x-ui.select
                        name="status"
                        label="Status Pengaduan"
                        placeholder="Semua Status"
                        :selected="old('status')"
                        :options="[
                            'baru' => 'Baru',
                            'didisposisikan' => 'Didisposisikan',
                            'diproses' => 'Diproses',
                            'selesai' => 'Selesai',
                            'ditolak' => 'Ditolak',
                        ]"
                    />
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.select
                        name="tahun"
                        label="Tahun Anggaran"
                        :selected="old('tahun', $availableYears[0] ?? now()->format('Y'))"
                        :options="array_combine($availableYears, $availableYears)"
                        required
                    />
                    <x-ui.select
                        name="status_publikasi"
                        label="Status Publikasi (Opsional)"
                        placeholder="Semua Pos"
                        :selected="old('status_publikasi')"
                        :options="['terbit' => 'Dipublikasikan', 'draft' => 'Draf']"
                    />
                </div>
            @endif

            <div class="pt-3 border-t border-[#EFECE3] flex flex-wrap items-center gap-3">
                <x-ui.button type="submit" name="mode" value="preview" variant="outline" icon="eye">
                    Pratinjau PDF
                </x-ui.button>
                <x-ui.button type="submit" name="mode" value="download" variant="primary" icon="download">
                    Unduh Laporan PDF
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
