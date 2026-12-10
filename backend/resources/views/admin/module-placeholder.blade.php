@extends('layouts.admin')

@section('title', $judul)
@section('breadcrumb', 'Portal Admin / ' . $judul)
@section('page_title', $judul)

@section('content')
<div class="max-w-2xl">
    <x-ui.card>
        <div class="flex items-start gap-4">
            <div class="flex items-center justify-center w-11 h-11 rounded-[10px] bg-[#EFECE3] text-[#263D2D] shrink-0">
                <i data-lucide="hammer" class="w-5 h-5" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-[18px] font-semibold text-[#222A23]">Modul Sedang Disiapkan ({{ $gelombang }})</h2>
                    <x-ui.badge variant="info" icon="calendar-clock" :label="'Dijadwalkan ' . $gelombang" />
                </div>

                <p class="mt-2 text-[14px] text-[#6D7065] leading-relaxed">
                    {{ $deskripsi }}
                </p>

                @if (! empty($kodeCetak))
                    <div class="mt-4 p-3.5 rounded-[8px] bg-[#F6F3EB] border border-[#DED9CB] text-[13px] text-[#222A23]">
                        Kode cetak yang Anda cari:
                        <strong class="font-bold tracking-widest uppercase tabular-nums-strict">{{ $kodeCetak }}</strong>.
                        Pencarian dan pencetakan otomatis PDF akan aktif pada Wave 3.
                    </div>
                @endif

                <div class="mt-5">
                    <x-ui.button variant="outline" :href="route('admin.dashboard')" icon="arrow-left">
                        Kembali ke Dashboard
                    </x-ui.button>
                </div>
            </div>
        </div>
    </x-ui.card>
</div>
@endsection
