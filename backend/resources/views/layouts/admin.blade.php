<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SID Desa Tanjung Baru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F3EB] text-[#222A23]">
@php
    $currentUser = auth()->user();
    $isKades = $currentUser?->role === \App\Models\User::ROLE_KEPALA_DESA;
    $isStaf = $currentUser?->role === \App\Models\User::ROLE_STAF_DESA;
    $roleLabel = $isKades ? 'Kepala Desa' : 'Staf Desa';
    $counts = $sidebarCounts ?? [
        'surat_menunggu_verifikasi' => 0,
        'surat_menunggu_persetujuan' => 0,
        'pengaduan_aktif' => 0,
    ];

    $nowWib = now('Asia/Jakarta');
    $hariMap = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanMap = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggalHariIni = sprintf(
        '%s, %d %s %d',
        $hariMap[(int) $nowWib->format('w')],
        (int) $nowWib->format('j'),
        $bulanMap[(int) $nowWib->format('n')],
        (int) $nowWib->format('Y')
    );

    $cleanNameForInitials = trim((string) preg_replace('/\[[^\]]*\]/', '', (string) ($currentUser?->nama ?? '')));
    $nameTokens = array_values(array_filter(preg_split('/\s+/', $cleanNameForInitials) ?: []));
    $userInitials = count($nameTokens) >= 2
        ? mb_strtoupper(mb_substr($nameTokens[0], 0, 1) . mb_substr($nameTokens[1], 0, 1))
        : mb_strtoupper(mb_substr($cleanNameForInitials ?: 'AD', 0, 2));

    $navGroups = [
        [
            'label' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'admin.dashboard',
                    'icon' => 'layout-dashboard',
                    'badge' => null,
                    'visible' => true,
                ],
            ],
        ],
        [
            'label' => 'Layanan Warga',
            'items' => [
                [
                    'label' => 'Pengajuan Surat',
                    'route' => 'admin.surat.index',
                    'pattern' => ['admin.surat.index', 'admin.surat.show'],
                    'icon' => 'file-text',
                    'badge' => $counts['surat_menunggu_verifikasi'],
                    'visible' => true,
                ],
                [
                    'label' => 'Cetak Cepat QR',
                    'route' => 'admin.cetak-cepat',
                    'pattern' => 'admin.cetak-cepat',
                    'icon' => 'qr-code',
                    'badge' => null,
                    'visible' => $isStaf,
                ],
                [
                    'label' => 'Persetujuan Surat',
                    'route' => 'admin.persetujuan.index',
                    'pattern' => 'admin.persetujuan.*',
                    'icon' => 'file-check-2',
                    'badge' => $counts['surat_menunggu_persetujuan'],
                    'visible' => $isKades,
                ],
                [
                    'label' => 'Hasil Verifikasi Surat',
                    'route' => 'admin.surat.hasil-verifikasi',
                    'pattern' => 'admin.surat.hasil-verifikasi',
                    'icon' => 'clipboard-check',
                    'badge' => null,
                    'visible' => $isKades,
                ],
                [
                    'label' => 'Hasil Cetak Cepat QR',
                    'route' => 'admin.surat.hasil-cetak-qr',
                    'pattern' => 'admin.surat.hasil-cetak-qr',
                    'icon' => 'printer',
                    'badge' => null,
                    'visible' => $isKades,
                ],
                [
                    'label' => 'Pengaduan Warga',
                    'route' => 'admin.pengaduan.index',
                    'pattern' => 'admin.pengaduan.*',
                    'icon' => 'message-square-warning',
                    'badge' => $counts['pengaduan_aktif'],
                    'visible' => true,
                ],
            ],
        ],
        [
            'label' => 'Data & Publikasi',
            'items' => [
                [
                    'label' => 'Data Penduduk',
                    'route' => 'admin.penduduk.index',
                    'pattern' => 'admin.penduduk.*',
                    'icon' => 'users',
                    'badge' => null,
                    'visible' => true,
                ],
                [
                    'label' => 'Master Jenis Surat',
                    'route' => 'admin.jenis-surat.index',
                    'pattern' => 'admin.jenis-surat.*',
                    'icon' => 'folder-cog',
                    'badge' => null,
                    'visible' => true,
                ],
                [
                    'label' => 'Informasi Publik',
                    'route' => 'admin.informasi.index',
                    'pattern' => 'admin.informasi.*',
                    'icon' => 'newspaper',
                    'badge' => null,
                    'visible' => true,
                ],
                [
                    'label' => 'Transparansi APBDes',
                    'route' => 'admin.anggaran.index',
                    'pattern' => 'admin.anggaran.*',
                    'icon' => 'wallet',
                    'badge' => null,
                    'visible' => true,
                ],
            ],
        ],
        [
            'label' => 'Administrasi',
            'items' => [
                [
                    'label' => 'Laporan PDF',
                    'route' => 'admin.laporan.index',
                    'pattern' => 'admin.laporan.*',
                    'icon' => 'file-bar-chart-2',
                    'badge' => null,
                    'visible' => true,
                ],
                [
                    'label' => 'Manajemen Pengguna',
                    'route' => 'admin.pengguna.index',
                    'pattern' => 'admin.pengguna.*',
                    'icon' => 'shield-check',
                    'badge' => null,
                    'visible' => true,
                ],
                [
                    'label' => 'Log Aktivitas',
                    'route' => 'admin.log-aktivitas.index',
                    'pattern' => 'admin.log-aktivitas.*',
                    'icon' => 'scroll-text',
                    'badge' => null,
                    'visible' => $isKades,
                ],
                [
                    'label' => 'Pengaturan Profil',
                    'route' => 'admin.profil.edit',
                    'icon' => 'user-cog',
                    'badge' => null,
                    'visible' => true,
                ],
            ],
        ],
    ];
@endphp

<div class="min-h-screen flex">
    {{-- Mobile Backdrop --}}
    <div
        id="admin-sidebar-overlay"
        class="hidden fixed inset-0 z-30 bg-[#222A23]/45 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Sidebar (256px desktop, collapsible drawer mobile) --}}
    <aside
        id="admin-sidebar"
        class="fixed inset-y-0 left-0 z-40 w-[256px] shrink-0 bg-[#263D2D] text-[#F6F3EB] flex flex-col transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200 ease-out border-r border-[#1D3023]"
        aria-label="Navigasi Portal Admin"
    >
        {{-- Brand Header with Subtle Gold Hairline Ring --}}
        <div class="h-[64px] px-4 flex items-center justify-between border-b border-[#FFFDF7]/10 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="group flex items-center gap-3 min-w-0">
                <div class="p-[2px] rounded-[10px] border border-[#AE8546]/55 bg-[#FFFDF7]/[0.04] shrink-0 transition-snappy group-hover:border-[#AE8546]">
                    <div class="flex items-center justify-center w-8 h-8 rounded-[7px] bg-[#FFFDF7]/[0.11] border border-[#FFFDF7]/15 text-[#FFFDF7] text-[11px] font-bold tracking-[0.09em]">
                        SID
                    </div>
                </div>
                <div class="min-w-0">
                    <p class="text-[14px] font-bold text-[#FFFDF7] leading-tight truncate">Desa Tanjung Baru</p>
                    <p class="text-[11px] text-[#E5C98F]/85 leading-tight truncate">Kec. Bahar Selatan</p>
                </div>
            </a>

            <button
                id="admin-sidebar-close"
                type="button"
                aria-label="Tutup navigasi"
                class="lg:hidden p-1.5 rounded-[8px] text-[#F6F3EB]/80 hover:text-[#FFFDF7] hover:bg-[#FFFDF7]/10 transition-snappy cursor-pointer"
            >
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        {{-- Navigation Groups --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @foreach ($navGroups as $group)
                @php
                    $visibleItems = array_values(array_filter($group['items'], fn ($item) => $item['visible']));
                @endphp
                @if (count($visibleItems) > 0)
                    <div>
                        <p class="px-3 mb-2 text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#F6F3EB]/45">
                            {{ $group['label'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($visibleItems as $item)
                                @php
                                    $routePattern = $item['pattern'] ?? $item['route'];
                                    $isActive = is_array($routePattern)
                                        ? request()->routeIs(...$routePattern)
                                        : request()->routeIs($routePattern);
                                @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="group relative flex items-center justify-between gap-2 pl-3 pr-2.5 py-2.5 rounded-[9px] text-[13.5px] transition-snappy {{ $isActive ? 'bg-[#FFFDF7]/[0.12] text-[#FFFDF7] font-semibold' : 'text-[#F6F3EB]/80 hover:bg-[#FFFDF7]/[0.07] hover:text-[#FFFDF7] font-medium' }}"
                                    >
                                        @if ($isActive)
                                            <span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r bg-[#AE8546]" aria-hidden="true"></span>
                                        @endif
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <i data-lucide="{{ $item['icon'] }}" class="w-[17px] h-[17px] shrink-0 transition-snappy {{ $isActive ? 'text-[#E5C98F]' : 'text-[#F6F3EB]/65 group-hover:text-[#FFFDF7]' }}" aria-hidden="true"></i>
                                            <span class="whitespace-nowrap truncate">{{ $item['label'] }}</span>
                                        </span>
                                        @if (! is_null($item['badge']) && $item['badge'] > 0)
                                            <span class="inline-flex items-center justify-center min-w-[22px] h-5 px-1.5 rounded-[6px] bg-[#83A65D] text-[#222A23] text-[11px] font-semibold tabular-nums-strict shrink-0">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        {{-- Sidebar Footer --}}
        <div class="px-4 py-3.5 border-t border-[#FFFDF7]/10 text-[11px] text-[#F6F3EB]/60 space-y-2.5">
            <a
                href="{{ route('verifikasi.public') }}"
                target="_blank"
                rel="noopener"
                class="group flex items-center justify-between gap-2 px-2.5 py-2 rounded-[8px] bg-[#FFFDF7]/[0.05] border border-[#FFFDF7]/10 hover:border-[#AE8546]/45 hover:bg-[#FFFDF7]/[0.09] text-[12px] font-medium text-[#F6F3EB]/90 hover:text-[#FFFDF7] transition-snappy"
            >
                <span class="flex items-center gap-2 min-w-0">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#83A65D] shrink-0" aria-hidden="true"></i>
                    <span class="truncate">Verifikasi Publik</span>
                </span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-[#F6F3EB]/55 group-hover:text-[#FFFDF7] shrink-0" aria-hidden="true"></i>
            </a>
            <div class="px-0.5">
                <p class="font-medium text-[#F6F3EB]/80">Portal Administrasi Desa</p>
                <p>Kab. Muaro Jambi · Provinsi Jambi</p>
            </div>
        </div>
    </aside>

    {{-- Main Area --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Topbar (64px) --}}
        <header class="sticky top-0 z-20 h-[64px] bg-[#FFFDF7] border-b border-[#DED9CB] px-4 sm:px-6 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    id="admin-sidebar-open"
                    type="button"
                    aria-label="Buka navigasi"
                    class="lg:hidden flex items-center justify-center w-9 h-9 rounded-[8px] border border-[#DED9CB] bg-[#FFFDF7] text-[#222A23] hover:bg-[#EFECE3] transition-snappy cursor-pointer"
                >
                    <i data-lucide="menu" class="w-4 h-4" aria-hidden="true"></i>
                </button>

                <div class="min-w-0">
                    <div class="flex items-center gap-2 text-[11px] font-medium text-[#6D7065] leading-tight">
                        <span class="truncate">@yield('breadcrumb', 'Portal Admin / Dashboard')</span>
                        <span class="hidden md:inline-block text-[#DED9CB]" aria-hidden="true">|</span>
                        <span class="hidden md:inline-flex items-center gap-1 text-[#6D7065] shrink-0 tabular-nums-strict">
                            <i data-lucide="calendar" class="w-3 h-3 text-[#938572]" aria-hidden="true"></i>
                            <span>{{ $tanggalHariIni }}</span>
                        </span>
                    </div>
                    <h1 class="mt-0.5 text-[19px] sm:text-[22px] font-bold text-[#222A23] leading-tight tracking-[-0.01em] truncate">
                        @yield('page_title', 'Dashboard')
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                @if ($isStaf)
                    <a
                        href="{{ route('admin.cetak-cepat') }}"
                        class="hidden sm:inline-flex items-center gap-2 min-h-[38px] px-3.5 py-1.5 rounded-[9px] bg-[#FFFDF7] border border-[#DED9CB] text-[13px] font-semibold text-[#222A23] hover:bg-[#EFECE3] hover:border-[#C9C0AD] transition-snappy"
                    >
                        <i data-lucide="qr-code" class="w-4 h-4 text-[#263D2D]" aria-hidden="true"></i>
                        <span>Cetak Cepat QR</span>
                    </a>
                @endif

                {{-- User Dropdown (Monogram Avatar + Name + Single Role Pill) --}}
                <div class="relative" data-dropdown-container>
                    <button
                        type="button"
                        data-dropdown-toggle="user-menu-dropdown"
                        aria-expanded="false"
                        aria-haspopup="true"
                        title="{{ $currentUser?->nama }}"
                        class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1.5 rounded-[10px] border border-[#DED9CB] bg-[#FFFDF7] hover:bg-[#EFECE3]/75 hover:border-[#C9C0AD] transition-snappy cursor-pointer"
                    >
                        <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#263D2D] text-[#FFFDF7] text-[11px] font-bold tracking-wider shrink-0">
                            {{ $userInitials }}
                        </span>
                        <span class="hidden md:inline-block max-w-[220px] text-[13px] font-semibold text-[#222A23] truncate">
                            {{ $currentUser?->nama }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11px] font-semibold shrink-0 {{ $isKades ? 'bg-[#EAF3EC] text-[#235334]' : 'bg-[#EBF3FA] text-[#234B6E]' }}">
                            {{ $roleLabel }}
                        </span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-[#6D7065] shrink-0" aria-hidden="true"></i>
                    </button>

                    <div
                        id="user-menu-dropdown"
                        class="hidden absolute right-0 mt-2 w-60 rounded-[12px] bg-[#FFFDF7] border border-[#DED9CB] py-1.5 elevation-popover z-30 anim-fade-up"
                        role="menu"
                    >
                        <div class="px-3.5 py-2.5 border-b border-[#EFECE3]">
                            <p class="text-[13px] font-semibold text-[#222A23] truncate">{{ $currentUser?->nama }}</p>
                            <p class="text-[12px] text-[#6D7065] truncate">{{ $currentUser?->email }}</p>
                        </div>

                        <a
                            href="{{ route('admin.profil.edit') }}"
                            role="menuitem"
                            class="flex items-center gap-2.5 px-3.5 py-2.5 text-[13.5px] font-medium text-[#222A23] hover:bg-[#F6F3EB] transition-snappy"
                        >
                            <i data-lucide="user-cog" class="w-4 h-4 text-[#6D7065]" aria-hidden="true"></i>
                            <span>Pengaturan Profil</span>
                        </a>

                        <button
                            type="button"
                            role="menuitem"
                            data-modal-open="modal-logout-confirm"
                            class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-[13.5px] font-medium text-[#9A2E2A] hover:bg-[#FCECEB] transition-snappy text-left cursor-pointer"
                        >
                            <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                            <span>Keluar</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto">
            @yield('content')
        </main>
    </div>
</div>

{{-- Logout Confirmation Modal --}}
<x-ui.modal-confirm
    id="modal-logout-confirm"
    title="Keluar dari Portal Admin?"
    message="Sesi Anda saat ini akan diakhiri dan aktivitas keluar akan dicatat pada log sistem."
    :action="route('logout')"
    method="POST"
    confirmText="Ya, Keluar"
    cancelText="Batal"
    variant="danger"
    icon="log-out"
/>

{{-- Flash Toasts --}}
<x-ui.toast />
</body>
</html>
