@props([
    'title' => 'Terjadi Kendala Memuat Data',
    'message' => 'Silakan periksa kembali isian atau coba muat ulang halaman ini.',
    'retryHref' => null,
    'retryLabel' => 'Coba Lagi',
])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-start justify-between gap-4 p-4 rounded-[12px] bg-[#FCECEB] border border-[#F3CBC9] text-[#9A2E2A]']) }} role="alert">
    <div class="flex items-start gap-3 min-w-0 flex-1">
        <i data-lucide="alert-octagon" class="w-5 h-5 shrink-0 mt-0.5" aria-hidden="true"></i>
        <div class="min-w-0">
            <p class="text-[14px] font-semibold leading-snug">{{ $title }}</p>
            <p class="mt-0.5 text-[13px] text-[#9A2E2A]/90 leading-relaxed">{{ $message }}</p>
        </div>
    </div>

    @if ($retryHref)
        <a
            href="{{ $retryHref }}"
            class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-[8px] bg-[#FFFDF7] border border-[#F3CBC9] text-[13px] font-semibold text-[#9A2E2A] hover:bg-[#FBE2E0] transition-snappy shrink-0"
        >
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span>{{ $retryLabel }}</span>
        </a>
    @endif
</div>
