@props([
    'timeout' => 4000,
])

@php
    $successMessage = session('toast_success') ?? session('success');
    $errorMessage = session('toast_error') ?? session('error');
@endphp

@if ($successMessage || $errorMessage)
    <div class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)]" aria-live="polite">
        @if ($successMessage)
            <div
                data-toast
                data-toast-timeout="{{ $timeout }}"
                role="status"
                class="flex items-start gap-3 px-4 py-3.5 rounded-[12px] bg-[#EAF3EC] border border-[#C9E2CF] text-[#235334] elevation-popover transition-snappy"
            >
                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0 mt-0.5" aria-hidden="true"></i>
                <p class="flex-1 text-[14px] font-medium leading-snug">{{ $successMessage }}</p>
                <button
                    type="button"
                    data-toast-close
                    aria-label="Tutup notifikasi"
                    class="text-[#235334]/75 hover:text-[#235334] transition-snappy cursor-pointer"
                >
                    <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>
        @endif

        @if ($errorMessage)
            <div
                data-toast
                data-toast-timeout="{{ $timeout }}"
                role="alert"
                class="flex items-start gap-3 px-4 py-3.5 rounded-[12px] bg-[#FCECEB] border border-[#F3CBC9] text-[#9A2E2A] elevation-popover transition-snappy"
            >
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5" aria-hidden="true"></i>
                <p class="flex-1 text-[14px] font-medium leading-snug">{{ $errorMessage }}</p>
                <button
                    type="button"
                    data-toast-close
                    aria-label="Tutup notifikasi"
                    class="text-[#9A2E2A]/75 hover:text-[#9A2E2A] transition-snappy cursor-pointer"
                >
                    <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </div>
@endif
