@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia saat ini.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-6']) }}>
    <div class="flex items-center justify-center w-12 h-12 rounded-[12px] bg-[#EFECE3] text-[#938572] mb-3.5">
        <i data-lucide="{{ $icon }}" class="w-6 h-6" aria-hidden="true"></i>
    </div>
    <h3 class="text-[15px] font-semibold text-[#222A23]">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-[14px] text-[#6D7065] leading-relaxed">{{ $description }}</p>

    @if ($actionLabel && $actionHref)
        <div class="mt-4">
            <x-ui.button variant="outline" :href="$actionHref">
                {{ $actionLabel }}
            </x-ui.button>
        </div>
    @elseif ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
