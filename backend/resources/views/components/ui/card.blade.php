@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5 sm:p-6',
])

<section {{ $attributes->merge(['class' => 'bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px]']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 sm:px-6 border-b border-[#EFECE3]">
            <div>
                @if ($title)
                    <h2 class="text-[16px] font-semibold text-[#222A23] leading-snug">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-[12px] text-[#6D7065]">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</section>
