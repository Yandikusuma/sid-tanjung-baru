@extends('layouts.admin')

@section('title', 'Layanan Cetak Cepat QR')
@section('breadcrumb', 'Portal Admin / Pengajuan Surat / Cetak Cepat QR')
@section('page_title', 'Layanan Cetak Cepat QR Kantor Desa')

@section('content')
<div class="max-w-4xl space-y-6">
    {{-- Form Pencarian Kode Cetak / QR --}}
    <x-ui.card
        title="Pencarian Dokumen Siap Cetak"
        subtitle="Pindai QR Code SIDTB dari layar ponsel warga atau ketik kode cetak 6 karakter (contoh: TB-XXXXXX atau TB26A1)."
    >
        <form method="GET" action="{{ route('admin.cetak-cepat') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
            <div class="flex-1">
                <x-ui.input
                    name="kode"
                    label="Kode Cetak atau Payload QR"
                    :value="$kode"
                    placeholder="Masukkan TB-XXXXXX atau SIDTB:uuid..."
                    class="font-semibold tracking-wider tabular-nums-strict"
                    autofocus
                />
            </div>
            <x-ui.button type="submit" variant="primary" icon="search">
                Cari Dokumen
            </x-ui.button>
            @if ($searched)
                <x-ui.button variant="outline" :href="route('admin.cetak-cepat')">
                    Reset
                </x-ui.button>
            @endif
        </form>
    </x-ui.card>

    {{-- Hasil Pencarian --}}
    @if ($searched && ! $surat)
        <x-ui.error-banner
            title="Dokumen Tidak Ditemukan atau Belum Disetujui"
            :message="'Kode \'' . $kode . '\' tidak cocok dengan surat berstatus Disetujui di sistem Desa Tanjung Baru. Periksa kembali penulisan kode cetak atau status pengajuan.'"
        />
    @elseif ($surat)
        <x-ui.card padding="p-6">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-[#EFECE3]">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge status="disetujui" label="Dokumen Valid & Siap Cetak" />
                        <span class="text-[12px] font-semibold text-[#6D7065] tabular-nums-strict">{{ $surat->kode_pengajuan }}</span>
                    </div>
                    <h2 class="mt-2 text-[20px] font-bold text-[#222A23]">
                        {{ $surat->jenisSurat?->nama ?? 'Surat Keterangan Desa' }}
                    </h2>
                    <p class="mt-0.5 text-[14px] font-semibold text-[#263D2D] tabular-nums-strict">
                        Nomor: {{ $surat->nomor_surat }}
                    </p>
                </div>

                @if ($qrSvg)
                    <div class="w-24 h-24 bg-[#FFFDF7] p-1.5 rounded-[10px] border border-[#DED9CB] shrink-0 [&>svg]:w-full [&>svg]:h-full">
                        {!! $qrSvg !!}
                    </div>
                @endif
            </div>

            <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                <div>
                    <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Pemohon</dt>
                    <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $surat->masyarakat?->nama_lengkap ?? $surat->user?->nama ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">NIK</dt>
                    <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">{{ $surat->masyarakat?->nik ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Kode Cetak &amp; Tanggal Terbit</dt>
                    <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                        <span class="px-2 py-0.5 rounded bg-[#EFECE3] font-bold tracking-wider mr-2">{{ $surat->kode_cetak }}</span>
                        {{ $surat->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                    </dd>
                </div>
                <div>
                    <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Riwayat Cetak Loket</dt>
                    <dd class="mt-0.5 font-semibold text-[#222A23] tabular-nums-strict">{{ $surat->dicetak_count }} kali dicetak</dd>
                </div>
            </dl>

            <div class="mt-6 pt-5 border-t border-[#EFECE3] flex flex-wrap items-center gap-3">
                <x-ui.button
                    variant="primary"
                    :href="route('admin.surat.pdf', ['surat' => $surat, 'print' => 1])"
                    target="_blank"
                    rel="noopener"
                    icon="printer"
                >
                    Buka &amp; Cetak PDF Resmi
                </x-ui.button>
                <x-ui.button
                    variant="outline"
                    :href="route('admin.surat.pdf', ['surat' => $surat, 'download' => 1])"
                    icon="download"
                >
                    Unduh PDF
                </x-ui.button>
                <x-ui.button
                    variant="outline"
                    :href="route('admin.surat.show', $surat)"
                    icon="file-text"
                >
                    Lihat Detail Pengajuan
                </x-ui.button>
            </div>
        </x-ui.card>
    @else
        <x-ui.card>
            <x-ui.empty-state
                icon="qr-code"
                title="Siap Melayani Cetak Cepat Loket Desa"
                description="Masukkan kode cetak dari warga atau pindai QR SIDTB menggunakan scanner untuk menampilkan dan mencetak surat resmi secara instan."
            />
        </x-ui.card>
    @endif
</div>
@endsection
