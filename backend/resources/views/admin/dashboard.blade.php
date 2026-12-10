@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Portal Admin / Dashboard')
@section('page_title', 'Dashboard Operasional')

@section('content')
@php
    $kpi = $dashboard['kpi'];
    $antreanSurat = $dashboard['antrean_surat'];
    $pengaduanTerbaru = $dashboard['pengaduan_terbaru'];
    $apbdes = $kpi['apbdes'];
    $persenClamped = min(100, max(0, (float) $apbdes['persentase']));
@endphp

<div class="space-y-6">
    {{-- 4 Live MySQL KPI Cards (No giant welcome hero banner) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Antrean Utama sesuai Role --}}
        <a
            href="{{ $kpi['antrean_utama']['rute'] }}"
            class="block bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5 hover:border-[#657B51] transition-snappy"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['antrean_utama']['label'] }}
                </span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EFECE3] text-[#263D2D]">
                    <i data-lucide="{{ $kpi['antrean_utama']['ikon'] }}" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['antrean_utama']['nilai'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065] tabular-nums-strict">
                {{ $kpi['antrean_utama']['keterangan'] }}
            </p>
        </a>

        {{-- KPI 2: Pengaduan Aktif --}}
        <a
            href="{{ $kpi['pengaduan_aktif']['rute'] }}"
            class="block bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5 hover:border-[#657B51] transition-snappy"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['pengaduan_aktif']['label'] }}
                </span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EFECE3] text-[#263D2D]">
                    <i data-lucide="{{ $kpi['pengaduan_aktif']['ikon'] }}" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['pengaduan_aktif']['nilai'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065] tabular-nums-strict">
                {{ $kpi['pengaduan_aktif']['keterangan'] }}
            </p>
        </a>

        {{-- KPI 3: Akun Menunggu Verifikasi --}}
        <a
            href="{{ $kpi['akun_menunggu']['rute'] }}"
            class="block bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5 hover:border-[#657B51] transition-snappy"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['akun_menunggu']['label'] }}
                </span>
                <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EFECE3] text-[#263D2D]">
                    <i data-lucide="{{ $kpi['akun_menunggu']['ikon'] }}" class="w-4 h-4" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($kpi['akun_menunggu']['nilai'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[12px] text-[#6D7065] tabular-nums-strict">
                {{ $kpi['akun_menunggu']['keterangan'] }}
            </p>
        </a>

        {{-- KPI 4: Realisasi APBDes 2026 (%) — #83A65D progress bar + #222A23 text --}}
        <a
            href="{{ $apbdes['rute'] }}"
            class="block bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5 hover:border-[#657B51] transition-snappy"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    Realisasi APBDes {{ $apbdes['tahun'] }}
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#83A65D] text-[#222A23] text-[11px] font-bold tabular-nums-strict">
                    TA {{ $apbdes['tahun'] }}
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($apbdes['persentase'], 1, ',', '.') }}%
            </p>
            <div class="mt-2.5 w-full h-2 rounded-full bg-[#EFECE3] overflow-hidden" role="progressbar" aria-valuenow="{{ $persenClamped }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-[#83A65D]" style="width: {{ $persenClamped }}%"></div>
            </div>
            <p class="mt-1.5 text-[11px] text-[#6D7065] tabular-nums-strict truncate">
                Rp {{ number_format($apbdes['total_realisasi'], 0, ',', '.') }} / Rp {{ number_format($apbdes['total_anggaran'], 0, ',', '.') }}
            </p>
        </a>
    </div>

    {{-- Asymmetric 8:4 Operational Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left (8 cols): Latest Pengajuan Surat Queue --}}
        <div class="xl:col-span-8">
            <x-ui.card
                title="Antrean Pengajuan Surat Terbaru"
                subtitle="Data operasional langsung dari basis data layanan persuratan Desa Tanjung Baru."
                padding="p-0"
            >
                <x-slot:actions>
                    <x-ui.button
                        variant="outline"
                        :href="$dashboard['is_kades'] ? route('admin.persetujuan.index') : route('admin.surat.index')"
                        icon="arrow-right"
                    >
                        Lihat Semua
                    </x-ui.button>
                </x-slot:actions>

                @if ($antreanSurat->isEmpty())
                    <x-ui.empty-state
                        icon="file-text"
                        title="Belum ada pengajuan surat"
                        description="Pengajuan surat yang masuk dari aplikasi warga akan tampil otomatis di antrean ini."
                    />
                @else
                    <div class="p-4 sm:p-5">
                        <x-ui.table :headers="['Kode & Tanggal', 'Pemohon', 'Jenis Surat', 'Status', 'Aksi']">
                            @foreach ($antreanSurat as $surat)
                                @php
                                    $detailRoute = $dashboard['is_kades'] && $surat->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN
                                        ? route('admin.persetujuan.show', $surat)
                                        : route('admin.surat.show', $surat);
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <p class="font-semibold text-[#222A23] tabular-nums-strict">
                                            {{ $surat->kode_pengajuan }}
                                        </p>
                                        <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                            {{ $surat->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <p class="font-medium text-[#222A23]">
                                            {{ $surat->penduduk?->nama_lengkap ?? $surat->user?->nama ?? '-' }}
                                        </p>
                                        <p class="text-[12px] text-[#6D7065]">
                                            {{ $surat->penduduk ? 'RT ' . $surat->penduduk->rt . ' · ' . $surat->penduduk->dusun : 'Warga Desa' }}
                                        </p>
                                    </td>
                                    <td>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#222A23] text-[12px] font-semibold mr-1.5">
                                            {{ $surat->jenisSurat?->kode ?? '-' }}
                                        </span>
                                        <span class="text-[#222A23]">{{ $surat->jenisSurat?->nama ?? '-' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-ui.badge :status="$surat->status" />
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ $detailRoute }}" class="text-[13px] font-semibold text-[#263D2D] hover:underline">
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        {{-- Right (4 cols): Quick Print QR + Latest Pengaduan Disposition Summary --}}
        <div class="xl:col-span-4 space-y-6">
            {{-- Aksi Cepat Cetak QR (Single Primary CTA on Dashboard) --}}
            <x-ui.card
                title="Aksi Cepat Cetak QR"
                subtitle="Masukkan kode cetak 6 karakter dari aplikasi warga untuk layanan loket."
            >
                <form method="GET" action="{{ route('admin.cetak-cepat') }}" class="space-y-4">
                    <x-ui.input
                        name="kode"
                        label="Kode Cetak Surat"
                        placeholder="Contoh: TB26A1"
                        maxlength="10"
                        helper="Atau pindai QR SIDTB pada modul Cetak Cepat (diaktifkan penuh di Wave 3)."
                        class="uppercase tracking-widest font-semibold tabular-nums-strict"
                    />
                    <x-ui.button type="submit" variant="primary" icon="printer" :fullWidth="true">
                        Cari &amp; Siapkan Cetak
                    </x-ui.button>
                </form>
            </x-ui.card>

            {{-- Ringkasan Pengaduan Terbaru --}}
            <x-ui.card
                title="Disposisi Pengaduan Terbaru"
                subtitle="Ringkasan tindak lanjut staf dan RT/Kepala Dusun."
                padding="p-0"
            >
                <x-slot:actions>
                    <a
                        href="{{ route('admin.pengaduan.index') }}"
                        class="text-[13px] font-semibold text-[#263D2D] hover:text-[#1D3023] transition-snappy"
                    >
                        Semua
                    </a>
                </x-slot:actions>

                @if ($pengaduanTerbaru->isEmpty())
                    <x-ui.empty-state
                        icon="message-square-warning"
                        title="Belum ada pengaduan"
                        description="Laporan warga beserta progres disposisi lapangan akan muncul di sini."
                    />
                @else
                    <ul class="divide-y divide-[#EFECE3]">
                        @foreach ($pengaduanTerbaru as $aduan)
                            <li class="hover:bg-[#F6F3EB]/70 transition-snappy">
                                <a href="{{ route('admin.pengaduan.show', $aduan) }}" class="block px-5 py-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-[12px] font-semibold text-[#6D7065] tabular-nums-strict">
                                            {{ $aduan->kode_pengaduan }}
                                        </span>
                                        <x-ui.badge :status="$aduan->status" />
                                    </div>
                                    <p class="mt-1.5 text-[14px] font-semibold text-[#222A23] leading-snug">
                                        {{ $aduan->judul }}
                                    </p>
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-[#6D7065]">
                                        <span class="inline-flex items-center gap-1">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#938572]" aria-hidden="true"></i>
                                            <span>{{ $aduan->dusun ?? 'Desa Tanjung Baru' }}{{ $aduan->rt ? ' / RT ' . $aduan->rt : '' }}</span>
                                        </span>
                                        @if ($aduan->petugasDitugaskan)
                                            <span class="inline-flex items-center gap-1">
                                                <i data-lucide="user-check" class="w-3.5 h-3.5 text-[#938572]" aria-hidden="true"></i>
                                                <span class="truncate max-w-[180px]">{{ $aduan->petugasDitugaskan->nama }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
@endsection
