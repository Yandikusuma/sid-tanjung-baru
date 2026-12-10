@props([
    'status' => null,
    'variant' => null,
    'icon' => null,
    'label' => null,
])

@php
    $statusMap = [
        // Akun
        'aktif' => ['variant' => 'success', 'label' => 'Aktif', 'icon' => 'check-circle-2'],
        'menunggu' => ['variant' => 'warning', 'label' => 'Menunggu Verifikasi', 'icon' => 'clock'],
        'nonaktif' => ['variant' => 'danger', 'label' => 'Nonaktif', 'icon' => 'ban'],

        // Pengajuan Surat
        'menunggu_verifikasi' => ['variant' => 'warning', 'label' => 'Menunggu Verifikasi', 'icon' => 'clock'],
        'perlu_perbaikan' => ['variant' => 'warning', 'label' => 'Perlu Perbaikan', 'icon' => 'file-warning'],
        'menunggu_persetujuan' => ['variant' => 'info', 'label' => 'Menunggu Persetujuan', 'icon' => 'file-check-2'],
        'disetujui' => ['variant' => 'success', 'label' => 'Disetujui', 'icon' => 'check-circle-2'],
        'ditolak' => ['variant' => 'danger', 'label' => 'Ditolak', 'icon' => 'x-circle'],

        // Pengaduan
        'baru' => ['variant' => 'warning', 'label' => 'Baru', 'icon' => 'alert-circle'],
        'didisposisikan' => ['variant' => 'info', 'label' => 'Didisposisikan', 'icon' => 'send'],
        'diproses' => ['variant' => 'info', 'label' => 'Diproses', 'icon' => 'loader'],
        'selesai' => ['variant' => 'success', 'label' => 'Selesai', 'icon' => 'check-circle-2'],

        // Informasi Publik
        'terbit' => ['variant' => 'success', 'label' => 'Terbit', 'icon' => 'globe'],
        'draft' => ['variant' => 'neutral', 'label' => 'Draf', 'icon' => 'file-edit'],
        'arsip' => ['variant' => 'neutral', 'label' => 'Arsip', 'icon' => 'archive'],

        // Roles
        'kepala_desa' => ['variant' => 'success', 'label' => 'Kepala Desa', 'icon' => 'shield-check'],
        'staf_desa' => ['variant' => 'info', 'label' => 'Staf Desa', 'icon' => 'user-cog'],
        'rt_kadus' => ['variant' => 'neutral', 'label' => 'RT / Kepala Dusun', 'icon' => 'map-pin'],
        'masyarakat' => ['variant' => 'neutral', 'label' => 'Masyarakat', 'icon' => 'user'],
    ];

    $mapped = $status && isset($statusMap[$status]) ? $statusMap[$status] : null;
    $resolvedVariant = $variant ?? ($mapped['variant'] ?? 'neutral');
    $resolvedIcon = $icon ?? ($mapped['icon'] ?? null);
    $resolvedLabel = $label ?? ($mapped['label'] ?? ($slot->isNotEmpty() ? null : ($status ? ucfirst(str_replace('_', ' ', $status)) : '')));

    $palette = match ($resolvedVariant) {
        'success' => 'bg-[#EAF3EC] text-[#235334] border-[#C9E2CF]',
        'warning' => 'bg-[#FDF4E3] text-[#855712] border-[#F0DCBA]',
        'danger' => 'bg-[#FCECEB] text-[#9A2E2A] border-[#F3CBC9]',
        'info' => 'bg-[#EBF3FA] text-[#234B6E] border-[#C8DFEF]',
        default => 'bg-[#EFECE3] text-[#52574C] border-[#DED9CB]',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[8px] border text-[12px] font-semibold leading-4 whitespace-nowrap ' . $palette]) }}>
    @if ($resolvedIcon)
        <i data-lucide="{{ $resolvedIcon }}" class="w-3.5 h-3.5 shrink-0" aria-hidden="true"></i>
    @endif
    <span>{{ $resolvedLabel !== null ? $resolvedLabel : $slot }}</span>
</span>
