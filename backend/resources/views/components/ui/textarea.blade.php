@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 4,
    'placeholder' => '',
    'required' => false,
    'helper' => null,
    'disabled' => false,
])

@php
    $textareaId = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $textareaValue = old($name, $value);
    $textareaClasses = 'w-full px-3.5 py-2.5 rounded-[8px] text-[14px] text-[#222A23] placeholder-[#938572] transition-snappy '
        . ($disabled ? 'bg-[#EFECE3] text-[#6D7065] cursor-not-allowed ' : 'bg-[#FFFDF7] ')
        . ($hasError
            ? 'border border-[#9A2E2A] focus:outline-none focus:border-[#9A2E2A] focus:ring-2 focus:ring-[#9A2E2A]/15'
            : 'border border-[#DED9CB] focus:outline-none focus:border-[#263D2D] focus:ring-2 focus:ring-[#263D2D]/15');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $textareaId }}" class="block text-[14px] font-medium text-[#222A23]">
            {{ $label }}
            @if ($required)
                <span class="text-[#9A2E2A] ml-0.5" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @required($required)
        @disabled($disabled)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $textareaId }}-error" @endif
        {{ $attributes->merge(['class' => $textareaClasses]) }}
    >{{ $textareaValue }}</textarea>

    @if ($hasError)
        <p id="{{ $textareaId }}-error" class="flex items-start gap-1.5 text-[12px] font-medium text-[#9A2E2A]" role="alert">
            <i data-lucide="alert-circle" class="w-3.5 h-3.5 mt-0.5 shrink-0" aria-hidden="true"></i>
            <span>{{ $errors->first($name) }}</span>
        </p>
    @elseif ($helper)
        <p class="text-[12px] text-[#6D7065]">{{ $helper }}</p>
    @endif
</div>
