@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => '',
    'required' => false,
    'helper' => null,
    'icon' => null,
    'passwordToggle' => false,
    'autocomplete' => null,
    'disabled' => false,
])

@php
    $inputId = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $inputValue = $type === 'password' ? null : old($name, $value);
    $inputClasses = 'w-full min-h-[42px] px-3.5 py-2.5 rounded-[8px] text-[14px] text-[#222A23] placeholder-[#938572] transition-snappy '
        . ($disabled ? 'bg-[#EFECE3] text-[#6D7065] cursor-not-allowed ' : 'bg-[#FFFDF7] ')
        . ($icon ? 'pl-10 ' : '')
        . ($passwordToggle ? 'pr-11 ' : '')
        . ($hasError
            ? 'border border-[#9A2E2A] focus:outline-none focus:border-[#9A2E2A] focus:ring-2 focus:ring-[#9A2E2A]/15'
            : 'border border-[#DED9CB] focus:outline-none focus:border-[#263D2D] focus:ring-2 focus:ring-[#263D2D]/15');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="block text-[14px] font-medium text-[#222A23]">
            {{ $label }}
            @if ($required)
                <span class="text-[#9A2E2A] ml-0.5" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#938572]">
                <i data-lucide="{{ $icon }}" class="w-4 h-4" aria-hidden="true"></i>
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if (! is_null($inputValue)) value="{{ $inputValue }}" @endif
            placeholder="{{ $placeholder }}"
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @required($required)
            @disabled($disabled)
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}
        />

        @if ($passwordToggle && $type === 'password')
            <button
                type="button"
                data-password-toggle="{{ $inputId }}"
                aria-label="Tampilkan kata sandi"
                class="absolute inset-y-0 right-0 flex items-center justify-center w-10 text-[#6D7065] hover:text-[#222A23] transition-snappy cursor-pointer"
            >
                <i data-lucide="eye" data-icon-show class="w-4 h-4" aria-hidden="true"></i>
                <i data-lucide="eye-off" data-icon-hide class="w-4 h-4 hidden" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @if ($hasError)
        <p id="{{ $inputId }}-error" class="flex items-start gap-1.5 text-[12px] font-medium text-[#9A2E2A]" role="alert">
            <i data-lucide="alert-circle" class="w-3.5 h-3.5 mt-0.5 shrink-0" aria-hidden="true"></i>
            <span>{{ $errors->first($name) }}</span>
        </p>
    @elseif ($helper)
        <p class="text-[12px] text-[#6D7065]">{{ $helper }}</p>
    @endif
</div>
