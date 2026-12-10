@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'loading' => false,
    'loadingText' => 'Memproses...',
    'fullWidth' => false,
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-[#263D2D] text-[#FFFDF7] border border-[#263D2D] hover:bg-[#1D3023] hover:border-[#1D3023]',
        'secondary' => 'bg-[#657B51] text-[#FFFDF7] border border-[#657B51] hover:bg-[#566A44] hover:border-[#566A44]',
        'outline' => 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB] hover:bg-[#EFECE3] hover:border-[#CFC8B6]',
        'danger' => 'bg-[#9A2E2A] text-[#FFFDF7] border border-[#9A2E2A] hover:bg-[#7F2421] hover:border-[#7F2421]',
        default => 'bg-[#263D2D] text-[#FFFDF7] border border-[#263D2D] hover:bg-[#1D3023]',
    };

    $baseClasses = 'inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-[8px] text-[14px] font-semibold leading-5 transition-snappy cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed';
    if ($fullWidth) {
        $baseClasses .= ' w-full';
    }
    $classes = trim($baseClasses . ' ' . $variantClasses);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button
        type="{{ $type }}"
        data-loading-text="{{ $loadingText }}"
        @disabled($loading)
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <i
            data-lucide="loader-2"
            data-btn-spinner
            class="w-4 h-4 shrink-0 animate-spin {{ $loading ? '' : 'hidden' }}"
            aria-hidden="true"
        ></i>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
        @endif
        <span data-btn-label>{{ $loading ? $loadingText : $slot }}</span>
    </button>
@endif
