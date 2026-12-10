@props([
    'id',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'action' => '#',
    'method' => 'POST',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'variant' => 'danger',
    'icon' => 'alert-triangle',
])

@php
    $normalizedMethod = strtoupper($method);
    $iconSurface = $variant === 'danger'
        ? 'bg-[#FCECEB] text-[#9A2E2A]'
        : 'bg-[#FDF4E3] text-[#855712]';
@endphp

<div
    id="{{ $id }}"
    data-modal-dialog
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="{{ $id }}-title"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#222A23]/45"
>
    <div class="w-full max-w-md bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-6 elevation-popover">
        <div class="flex items-start gap-4">
            <div class="flex items-center justify-center w-10 h-10 rounded-[10px] shrink-0 {{ $iconSurface }}">
                <i data-lucide="{{ $icon }}" class="w-5 h-5" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 flex-1">
                <h3 id="{{ $id }}-title" class="text-[16px] font-semibold text-[#222A23]">
                    {{ $title }}
                </h3>
                <p class="mt-1.5 text-[14px] text-[#6D7065] leading-relaxed">
                    {{ $message }}
                </p>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2.5">
            <x-ui.button type="button" variant="outline" data-modal-close data-modal-cancel>
                {{ $cancelText }}
            </x-ui.button>

            <form method="POST" action="{{ $action }}" data-disable-on-submit>
                @csrf
                @if (! in_array($normalizedMethod, ['GET', 'POST'], true))
                    @method($normalizedMethod)
                @endif
                {{ $slot }}
                <x-ui.button type="submit" :variant="$variant" loadingText="Memproses...">
                    {{ $confirmText }}
                </x-ui.button>
            </form>
        </div>
    </div>
</div>
