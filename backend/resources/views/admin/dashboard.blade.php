@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Portal Admin / Dashboard')
@section('page_title', 'Dashboard Operasional')

@section('content')
@php
    $kpi = $dashboard['kpi'];
    $fokus = $dashboard['fokus_hari_ini'];
    $suratRingkasan = $dashboard['surat_ringkasan'];
    $apbdesPerBidang = $dashboard['apbdes_per_bidang'];
    $antreanSurat = $dashboard['antrean_surat'];
    $pengaduanTerbaru = $dashboard['pengaduan_terbaru'];
    $apbdes = $kpi['apbdes'];
    $persenClamped = min(100, max(0, (float) $apbdes['persentase']));
    $isStaf = auth()->user()?->role === \App\Models\User::ROLE_STAF_DESA;

    $aduanBarColors = [
        \App\Models\Pengaduan::STATUS_BARU => 'bg-[#D98B48]',
        \App\Models\Pengaduan::STATUS_DIDISPOSISIKAN => 'bg-[#234B6E]',
        \App\Models\Pengaduan::STATUS_DIPROSES => 'bg-[#AE8546]',
        \App\Models\Pengaduan::STATUS_SELESAI => 'bg-[#235334]',
        \App\Models\Pengaduan::STATUS_DITOLAK => 'bg-[#9A2E2A]',
    ];
@endphp

<div class="space-y-6">
    {{-- Compact Executive Context Strip (Not a giant welcome hero banner) --}}
    <div class="anim-fade-up flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 sm:px-5 rounded-[12px] bg-[#FFFDF7] border border-[#DED9CB]">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <span class="mt-1 sm:mt-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#EFECE3] text-[#263D2D] text-[11px] font-semibold tracking-wide shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-[#83A65D] anim-pulse-dot" aria-hidden="true"></span>
                <span>Fokus Hari Ini</span>
            </span>
            <p class="text-[13px] text-[#222A23] leading-snug tabular-nums-strict">
                @if ($dashboard['is_kades'])
                    @if ($fokus['surat_menunggu'] > 0)
                        <span class="font-semibold text-[#263D2D]">{{ number_format($fokus['surat_menunggu'], 0, ',', '.') }} pengajuan surat</span>
                        menunggu persetujuan Kepala Desa dan
                        <span class="font-semibold">{{ number_format($kpi['pengaduan_aktif']['nilai'], 0, ',', '.') }} pengaduan aktif</span>
                        dalam pemantauan.
                    @else
                        Antrean persetujuan surat telah diproses. Saat ini terdapat
                        <span class="font-semibold">{{ number_format($kpi['pengaduan_aktif']['nilai'], 0, ',', '.') }} pengaduan aktif</span>
                        dalam pemantauan.
                    @endif
                @else
                    @if ($fokus['total_tindakan'] > 0)
                        <span class="font-semibold text-[#263D2D]">{{ number_format($fokus['surat_menunggu'], 0, ',', '.') }} surat</span>
                        menunggu verifikasi,
                        <span class="font-semibold">{{ number_format($fokus['pengaduan_baru'], 0, ',', '.') }} pengaduan baru</span>,
                        dan
                        <span class="font-semibold">{{ number_format($fokus['akun_menunggu'], 0, ',', '.') }} akun warga</span>
                        menunggu aktivasi.
                    @else
                        Antrean verifikasi awal sedang bersih. Pantau progres disposisi RT/Kepala Dusun dan serapan APBDes TA {{ $apbdes['tahun'] }}.
                    @endif
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ $kpi['antrean_utama']['rute'] }}"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-[8px] border border-[#DED9CB] bg-[#FFFDF7] hover:bg-[#EFECE3] text-[12.5px] font-semibold text-[#222A23] transition-snappy"
            >
                <i data-lucide="{{ $kpi['antrean_utama']['ikon'] }}" class="w-3.5 h-3.5 text-[#263D2D]" aria-hidden="true"></i>
                <span>{{ $dashboard['is_kades'] ? 'Antrean Persetujuan' : 'Kelola Surat' }}</span>
            </a>
            <a
                href="{{ route('admin.laporan.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-[8px] border border-[#DED9CB] bg-[#FFFDF7] hover:bg-[#EFECE3] text-[12.5px] font-semibold text-[#222A23] transition-snappy"
            >
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-[#657B51]" aria-hidden="true"></i>
                <span>Laporan PDF</span>
            </a>
        </div>
    </div>

    {{-- 4 Live MySQL Executive KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Antrean Utama sesuai Role --}}
        <a
            href="{{ $kpi['antrean_utama']['rute'] }}"
            class="group block card-elevated-luxury card-interactive-luxury rounded-[14px] p-5 anim-fade-up anim-delay-1"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['antrean_utama']['label'] }}
                </span>
                <span class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#EAF3EC] text-[#263D2D] group-hover:bg-[#263D2D] group-hover:text-[#FFFDF7] transition-snappy shrink-0">
                    <i data-lucide="{{ $kpi['antrean_utama']['ikon'] }}" class="w-4.5 h-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <p
                class="mt-3.5 text-[30px] font-bold text-[#222A23] leading-none tracking-[-0.02em] tabular-nums-strict"
                data-countup
                data-countup-target="{{ (int) $kpi['antrean_utama']['nilai'] }}"
            >
                {{ number_format($kpi['antrean_utama']['nilai'], 0, ',', '.') }}
            </p>
            <div class="mt-3 pt-3 border-t border-[#EFECE3] flex items-center justify-between gap-2">
                <span class="text-[12px] text-[#6D7065] tabular-nums-strict truncate">
                    {{ $kpi['antrean_utama']['keterangan'] }}
                </span>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#938572] group-hover:text-[#263D2D] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
            </div>
        </a>

        {{-- KPI 2: Pengaduan Aktif --}}
        <a
            href="{{ $kpi['pengaduan_aktif']['rute'] }}"
            class="group block card-elevated-luxury card-interactive-luxury rounded-[14px] p-5 anim-fade-up anim-delay-2"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['pengaduan_aktif']['label'] }}
                </span>
                <span class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#FDF4E3] text-[#855712] group-hover:bg-[#263D2D] group-hover:text-[#FFFDF7] transition-snappy shrink-0">
                    <i data-lucide="{{ $kpi['pengaduan_aktif']['ikon'] }}" class="w-4.5 h-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <p
                class="mt-3.5 text-[30px] font-bold text-[#222A23] leading-none tracking-[-0.02em] tabular-nums-strict"
                data-countup
                data-countup-target="{{ (int) $kpi['pengaduan_aktif']['nilai'] }}"
            >
                {{ number_format($kpi['pengaduan_aktif']['nilai'], 0, ',', '.') }}
            </p>
            <div class="mt-3 pt-3 border-t border-[#EFECE3] flex items-center justify-between gap-2">
                <span class="text-[12px] text-[#6D7065] tabular-nums-strict truncate">
                    {{ $kpi['pengaduan_aktif']['keterangan'] }}
                </span>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#938572] group-hover:text-[#263D2D] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
            </div>
        </a>

        {{-- KPI 3: Akun Menunggu Verifikasi --}}
        <a
            href="{{ $kpi['akun_menunggu']['rute'] }}"
            class="group block card-elevated-luxury card-interactive-luxury rounded-[14px] p-5 anim-fade-up anim-delay-3"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    {{ $kpi['akun_menunggu']['label'] }}
                </span>
                <span class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#EBF3FA] text-[#234B6E] group-hover:bg-[#263D2D] group-hover:text-[#FFFDF7] transition-snappy shrink-0">
                    <i data-lucide="{{ $kpi['akun_menunggu']['ikon'] }}" class="w-4.5 h-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <p
                class="mt-3.5 text-[30px] font-bold text-[#222A23] leading-none tracking-[-0.02em] tabular-nums-strict"
                data-countup
                data-countup-target="{{ (int) $kpi['akun_menunggu']['nilai'] }}"
            >
                {{ number_format($kpi['akun_menunggu']['nilai'], 0, ',', '.') }}
            </p>
            <div class="mt-3 pt-3 border-t border-[#EFECE3] flex items-center justify-between gap-2">
                <span class="text-[12px] text-[#6D7065] tabular-nums-strict truncate">
                    {{ $kpi['akun_menunggu']['keterangan'] }}
                </span>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#938572] group-hover:text-[#263D2D] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
            </div>
        </a>

        {{-- KPI 4: Realisasi APBDes (%) — #83A65D pill & bar with strictly #222A23 text --}}
        <a
            href="{{ $apbdes['rute'] }}"
            class="group block card-elevated-luxury card-interactive-luxury rounded-[14px] p-5 anim-fade-up anim-delay-4"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6D7065]">
                    Realisasi APBDes {{ $apbdes['tahun'] }}
                </span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-[8px] bg-[#83A65D] text-[#222A23] text-[11px] font-bold tabular-nums-strict shrink-0">
                    TA {{ $apbdes['tahun'] }}
                </span>
            </div>
            <p
                class="mt-3.5 text-[30px] font-bold text-[#222A23] leading-none tracking-[-0.02em] tabular-nums-strict"
                data-countup
                data-countup-target="{{ number_format((float) $apbdes['persentase'], 1, '.', '') }}"
                data-countup-decimals="1"
                data-countup-suffix="%"
            >
                {{ number_format($apbdes['persentase'], 1, ',', '.') }}%
            </p>
            <div class="mt-3 w-full h-2 rounded-full bg-[#EFECE3] overflow-hidden" role="progressbar" aria-valuenow="{{ $persenClamped }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-[#83A65D] anim-bar-grow" style="width: {{ $persenClamped }}%"></div>
            </div>
            <div class="mt-2 flex items-center justify-between gap-2">
                <span class="text-[11.5px] text-[#6D7065] tabular-nums-strict truncate">
                    Rp {{ number_format($apbdes['total_realisasi'], 0, ',', '.') }} / Rp {{ number_format($apbdes['total_anggaran'], 0, ',', '.') }}
                </span>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#938572] group-hover:text-[#263D2D] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
            </div>
        </a>
    </div>

    {{-- Balanced Asymmetric 8:4 Operational Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left Column (8 cols): Latest Letter Queue + Real APBDes Breakdown per Bidang --}}
        <div class="xl:col-span-8 space-y-6">
            {{-- 1. Antrean Pengajuan Surat Terbaru --}}
            <section class="card-elevated-luxury rounded-[14px] overflow-hidden anim-fade-up anim-delay-3">
                <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 sm:px-6 border-b border-[#EFECE3]">
                    <div>
                        <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">
                            Antrean Pengajuan Surat Terbaru
                        </h2>
                        <p class="mt-0.5 text-[12px] text-[#6D7065]">
                            Data operasional langsung dari basis data layanan persuratan Desa Tanjung Baru.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.button
                            variant="outline"
                            :href="$dashboard['is_kades'] ? route('admin.persetujuan.index') : route('admin.surat.index')"
                            icon="arrow-right"
                        >
                            Lihat Semua
                        </x-ui.button>
                    </div>
                </div>

                {{-- Compact Live Status Summary Strip --}}
                <div class="px-5 py-2.5 sm:px-6 bg-[#F6F3EB]/75 border-b border-[#EFECE3] flex flex-wrap items-center gap-2 text-[12px] tabular-nums-strict">
                    <span class="text-[#6D7065] font-medium mr-1">Ringkasan:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#FDF4E3] text-[#855712] font-semibold">
                        <span>Verifikasi</span>
                        <span>{{ number_format($suratRingkasan['menunggu_verifikasi'], 0, ',', '.') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#FCECEB] text-[#9A2E2A] font-semibold">
                        <span>Perbaikan</span>
                        <span>{{ number_format($suratRingkasan['perlu_perbaikan'], 0, ',', '.') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#EBF3FA] text-[#234B6E] font-semibold">
                        <span>Persetujuan</span>
                        <span>{{ number_format($suratRingkasan['menunggu_persetujuan'], 0, ',', '.') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#EAF3EC] text-[#235334] font-semibold">
                        <span>Disetujui</span>
                        <span>{{ number_format($suratRingkasan['disetujui'], 0, ',', '.') }}</span>
                    </span>
                </div>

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
                                    $pemohonNama = $surat->masyarakat?->nama_lengkap ?? $surat->user?->nama ?? '-';
                                    $pemohonInisial = collect(preg_split('/\s+/', trim($pemohonNama)) ?: [])
                                        ->filter(fn ($part) => $part !== '' && ! str_starts_with($part, '['))
                                        ->take(2)
                                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('') ?: 'W';
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <p class="font-semibold text-[#222A23] tabular-nums-strict">
                                            {{ $surat->kode_pengajuan }}
                                        </p>
                                        <p class="mt-0.5 text-[12px] text-[#6D7065] tabular-nums-strict">
                                            {{ $surat->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-8 h-8 rounded-full bg-[#EFECE3] border border-[#DED9CB] text-[#263D2D] text-[11px] font-bold flex items-center justify-center shrink-0">
                                                {{ $pemohonInisial }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-medium text-[#222A23] leading-snug">
                                                    {{ $pemohonNama }}
                                                </p>
                                                <p class="text-[12px] text-[#6D7065]">
                                                    {{ $surat->masyarakat ? 'RT ' . $surat->masyarakat->rt . ' · ' . $surat->masyarakat->dusun : 'Warga Desa' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] border border-[#DED9CB] text-[#222A23] text-[11.5px] font-semibold whitespace-nowrap shrink-0">
                                                {{ $surat->jenisSurat?->kode ?? '-' }}
                                            </span>
                                            <span class="text-[#222A23] leading-snug">{{ $surat->jenisSurat?->nama ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-ui.badge :status="$surat->status" />
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <a
                                            href="{{ $detailRoute }}"
                                            class="group inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] bg-[#EFECE3] text-[#263D2D] text-[12.5px] font-semibold hover:bg-[#263D2D] hover:text-[#FFFDF7] transition-snappy"
                                        >
                                            <span>Tinjau</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform duration-150" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>
                @endif
            </section>

            {{-- 2. Ringkasan Serapan APBDes per Bidang (Real DB Breakdown — balances left column height) --}}
            <section class="card-elevated-luxury rounded-[14px] overflow-hidden anim-fade-up anim-delay-4">
                <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 sm:px-6 border-b border-[#EFECE3]">
                    <div>
                        <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">
                            Ringkasan Serapan APBDes TA {{ $apbdes['tahun'] }}
                        </h2>
                        <p class="mt-0.5 text-[12px] text-[#6D7065]">
                            Realisasi pos belanja desa per bidang berdasarkan data anggaran aktif.
                        </p>
                    </div>
                    <a
                        href="{{ $apbdes['rute'] }}"
                        class="group inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#263D2D] hover:text-[#1D3023] transition-snappy shrink-0"
                    >
                        <span>Kelola APBDes</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform duration-150" aria-hidden="true"></i>
                    </a>
                </div>

                @if (count($apbdesPerBidang) === 0)
                    <x-ui.empty-state
                        icon="landmark"
                        title="Belum ada rincian belanja APBDes"
                        description="Data realisasi belanja per bidang akan tampil otomatis setelah pos anggaran ditambahkan."
                    />
                @else
                    <div class="p-5 sm:p-6 space-y-4">
                        @foreach ($apbdesPerBidang as $item)
                            @php
                                $itemPersenClamped = min(100, max(0, (float) $item['persentase']));
                                $isTinggi = $itemPersenClamped >= 50;
                            @endphp
                            <div class="p-3.5 rounded-[10px] bg-[#F6F3EB]/65 border border-[#EFECE3]">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-[13.5px] font-semibold text-[#222A23] leading-snug">
                                            {{ $item['bidang'] }}
                                        </p>
                                        <p class="text-[11.5px] text-[#6D7065] tabular-nums-strict">
                                            {{ $item['jumlah_pos'] }} pos belanja terdaftar
                                        </p>
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[12px] font-bold tabular-nums-strict {{ $isTinggi ? 'bg-[#83A65D] text-[#222A23]' : 'bg-[#EFECE3] text-[#222A23]' }}">
                                        {{ number_format($item['persentase'], 1, ',', '.') }}%
                                    </span>
                                </div>

                                <div class="mt-2.5 w-full h-2 rounded-full bg-[#EFECE3] overflow-hidden" role="progressbar" aria-valuenow="{{ $itemPersenClamped }}" aria-valuemin="0" aria-valuemax="100">
                                    <div
                                        class="h-full rounded-full {{ $isTinggi ? 'bg-[#83A65D]' : 'bg-[#657B51]' }} anim-bar-grow"
                                        style="width: {{ $itemPersenClamped }}%"
                                    ></div>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[12px] tabular-nums-strict">
                                    <span class="text-[#222A23] font-medium">
                                        Realisasi: Rp {{ number_format($item['total_realisasi'], 0, ',', '.') }}
                                    </span>
                                    <span class="text-[#6D7065]">
                                        Pagu: Rp {{ number_format($item['total_anggaran'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column (4 cols): Fast-Print QR Card + Latest Pengaduan Disposition Feed --}}
        <div class="xl:col-span-4 space-y-6">
            @if ($isStaf)
                {{-- Aksi Cepat Cetak QR (Khusus Staf Desa — UC-27) --}}
                <section class="card-elevated-luxury rounded-[14px] overflow-hidden anim-fade-up anim-delay-3">
                    {{-- Quiet-luxury 3px solid institutional accent hairline (zero gradients) --}}
                    <div class="flex h-[3px] w-full" aria-hidden="true">
                        <span class="flex-1 bg-[#263D2D]"></span>
                        <span class="w-16 bg-[#AE8546]"></span>
                        <span class="flex-1 bg-[#263D2D]"></span>
                    </div>

                    <div class="px-5 py-4 border-b border-[#EFECE3] flex items-start gap-3">
                        <span class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB] text-[#263D2D] shrink-0">
                            <i data-lucide="qr-code" class="w-5 h-5" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">
                                Aksi Cepat Cetak QR
                            </h2>
                            <p class="mt-0.5 text-[12px] text-[#6D7065]">
                                Layanan cepat cetak surat terbit di loket kantor desa.
                            </p>
                        </div>
                    </div>

                    <div class="p-5">
                        <form method="GET" action="{{ route('admin.cetak-cepat') }}" class="space-y-4">
                            <x-ui.input
                                name="kode"
                                icon="scan-line"
                                label="Kode Cetak Surat"
                                placeholder="Contoh: TB-26A1"
                                maxlength="64"
                                helper="Masukkan kode cetak 6 karakter atau tempel hasil pindai QR SIDTB untuk langsung membuka pratinjau cetak."
                                class="uppercase tracking-[0.12em] font-mono font-semibold tabular-nums-strict"
                            />

                            <button
                                type="submit"
                                class="btn-luxury-primary group w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 rounded-[10px] text-[14px] font-semibold cursor-pointer"
                            >
                                <i data-lucide="printer" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                                <span>Cari &amp; Siapkan Cetak</span>
                                <i data-lucide="arrow-right" class="w-4 h-4 shrink-0 group-hover:translate-x-0.5 transition-transform duration-150" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </section>
            @else
                {{-- Pantauan Verifikasi & Cetak Cepat QR (Khusus Kepala Desa — UC-23 & UC-24) --}}
                <section class="card-elevated-luxury rounded-[14px] overflow-hidden anim-fade-up anim-delay-3">
                    <div class="flex h-[3px] w-full" aria-hidden="true">
                        <span class="flex-1 bg-[#263D2D]"></span>
                        <span class="w-16 bg-[#AE8546]"></span>
                        <span class="flex-1 bg-[#263D2D]"></span>
                    </div>

                    <div class="px-5 py-4 border-b border-[#EFECE3] flex items-start gap-3">
                        <span class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB] text-[#263D2D] shrink-0">
                            <i data-lucide="clipboard-check" class="w-5 h-5" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">
                                Pantauan Persuratan Desa
                            </h2>
                            <p class="mt-0.5 text-[12px] text-[#6D7065]">
                                Akses cepat hasil verifikasi staf dan riwayat cetak cepat QR.
                            </p>
                        </div>
                    </div>

                    <div class="p-5 space-y-2.5">
                        <a
                            href="{{ route('admin.surat.hasil-verifikasi') }}"
                            class="group flex items-center justify-between gap-3 p-3.5 rounded-[10px] bg-[#F6F3EB] border border-[#DED9CB] hover:border-[#263D2D]/40 transition-snappy"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i data-lucide="clipboard-check" class="w-4 h-4 text-[#263D2D] shrink-0" aria-hidden="true"></i>
                                <span class="text-[13.5px] font-semibold text-[#222A23] truncate">Hasil Verifikasi Surat</span>
                            </span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-[#6D7065] group-hover:translate-x-0.5 transition-transform duration-150 shrink-0" aria-hidden="true"></i>
                        </a>
                        <a
                            href="{{ route('admin.surat.hasil-cetak-qr') }}"
                            class="group flex items-center justify-between gap-3 p-3.5 rounded-[10px] bg-[#F6F3EB] border border-[#DED9CB] hover:border-[#263D2D]/40 transition-snappy"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i data-lucide="printer" class="w-4 h-4 text-[#263D2D] shrink-0" aria-hidden="true"></i>
                                <span class="text-[13.5px] font-semibold text-[#222A23] truncate">Hasil Cetak Cepat QR</span>
                            </span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-[#6D7065] group-hover:translate-x-0.5 transition-transform duration-150 shrink-0" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>
            @endif

            {{-- Ringkasan Pengaduan Terbaru --}}
            <section class="card-elevated-luxury rounded-[14px] overflow-hidden anim-fade-up anim-delay-4">
                <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-[#EFECE3]">
                    <div>
                        <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">
                            Disposisi Pengaduan Terbaru
                        </h2>
                        <p class="mt-0.5 text-[12px] text-[#6D7065]">
                            Ringkasan tindak lanjut staf dan RT/Kepala Dusun.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.pengaduan.index') }}"
                        class="group inline-flex items-center gap-1 text-[13px] font-semibold text-[#263D2D] hover:text-[#1D3023] transition-snappy shrink-0"
                    >
                        <span>Semua</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform duration-150" aria-hidden="true"></i>
                    </a>
                </div>

                @if ($pengaduanTerbaru->isEmpty())
                    <x-ui.empty-state
                        icon="message-square-warning"
                        title="Belum ada pengaduan"
                        description="Laporan warga beserta progres disposisi lapangan akan muncul di sini."
                    />
                @else
                    <ul class="divide-y divide-[#EFECE3]">
                        @foreach ($pengaduanTerbaru as $aduan)
                            @php
                                $barColor = $aduanBarColors[$aduan->status] ?? 'bg-[#938572]';
                            @endphp
                            <li class="hover:bg-[#F6F3EB]/80 transition-snappy">
                                <a href="{{ route('admin.pengaduan.show', $aduan) }}" class="group flex items-stretch gap-3.5 px-5 py-4">
                                    <span class="w-1 rounded-full {{ $barColor }} shrink-0" aria-hidden="true"></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#EFECE3] text-[#52574C] text-[11.5px] font-semibold tabular-nums-strict">
                                                {{ $aduan->kode_pengaduan }}
                                            </span>
                                            <x-ui.badge :status="$aduan->status" />
                                        </div>
                                        <p class="mt-2 text-[14px] font-semibold text-[#222A23] group-hover:text-[#263D2D] leading-snug transition-snappy">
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
                                                    <span class="truncate max-w-[170px]">{{ $aduan->petugasDitugaskan->nama }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
