@extends('layouts.admin')

@section('title', $informasi->judul)
@section('breadcrumb', 'Portal Admin / Informasi Publik / Detail')
@section('page_title', 'Detail Informasi Publik Desa')

@section('content')
<div class="max-w-4xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button variant="outline" :href="route('admin.informasi.index')" icon="arrow-left">
            Kembali ke Informasi Publik
        </x-ui.button>

        <div class="flex items-center gap-2">
            @if ($isStaf)
                <x-ui.button variant="primary" :href="route('admin.informasi.edit', $informasi)" icon="pencil">
                    Ubah Konten
                </x-ui.button>
            @else
                <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
            @endif
        </div>
    </div>

    <x-ui.card padding="p-6">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <x-ui.badge variant="neutral" :label="ucfirst($informasi->kategori)" />
            <x-ui.badge :status="$informasi->status" />
            @if ($informasi->published_at)
                <span class="text-[12px] text-[#6D7065] tabular-nums-strict">
                    Terbit: {{ $informasi->published_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                </span>
            @endif
        </div>

        <h2 class="text-[22px] font-bold text-[#222A23] leading-snug">
            {{ $informasi->judul }}
        </h2>

        <p class="mt-2 text-[13px] text-[#6D7065]">
            Penulis: <span class="font-semibold text-[#222A23]">{{ $informasi->penulis?->nama ?? '-' }}</span>
            @if ($informasi->tanggal_kegiatan)
                · Jadwal Kegiatan: <span class="font-semibold text-[#222A23] tabular-nums-strict">{{ $informasi->tanggal_kegiatan->format('d/m/Y') }}</span>
            @endif
            @if ($informasi->lokasi_kegiatan)
                · Lokasi: <span class="font-semibold text-[#222A23]">{{ $informasi->lokasi_kegiatan }}</span>
            @endif
        </p>

        @if ($informasi->gambar_path)
            <div class="mt-5">
                <img
                    src="{{ route('media.informasi.cover', $informasi) }}"
                    alt="{{ $informasi->judul }}"
                    class="w-full max-h-[380px] object-cover rounded-[12px] border border-[#DED9CB]"
                >
            </div>
        @endif

        @if ($informasi->ringkasan)
            <div class="mt-5 p-4 rounded-[10px] bg-[#F6F3EB] border border-[#DED9CB] text-[14px] text-[#222A23] font-medium leading-relaxed">
                {{ $informasi->ringkasan }}
            </div>
        @endif

        <div class="mt-5 prose max-w-none text-[14.5px] text-[#222A23] leading-relaxed whitespace-pre-line">
            {{ $informasi->konten }}
        </div>
    </x-ui.card>
</div>
@endsection
