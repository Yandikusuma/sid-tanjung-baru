@props([
    'rows' => 3,
    'height' => 'h-4',
])

<div {{ $attributes->merge(['class' => 'space-y-3']) }} aria-hidden="true">
    @for ($i = 0; $i < $rows; $i++)
        <div class="sid-skeleton rounded-[8px] {{ $height }} {{ $i === $rows - 1 ? 'w-2/3' : 'w-full' }}"></div>
    @endfor
</div>
