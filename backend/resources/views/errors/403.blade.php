<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak — SID Desa Tanjung Baru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F3EB] text-[#222A23] flex items-center justify-center p-6">
<main class="w-full max-w-lg bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-8 text-center">
    <div class="mx-auto flex items-center justify-center w-12 h-12 rounded-[12px] bg-[#FCECEB] text-[#9A2E2A]">
        <i data-lucide="shield-alert" class="w-6 h-6" aria-hidden="true"></i>
    </div>

    <p class="mt-4 text-[12px] font-bold uppercase tracking-wider text-[#9A2E2A] tabular-nums-strict">
        Kesalahan 403 · Akses Terbatas
    </p>
    <h1 class="mt-1.5 text-[22px] font-bold text-[#222A23]">
        Anda Tidak Memiliki Hak Akses
    </h1>
    <p class="mt-2.5 text-[14px] text-[#6D7065] leading-relaxed">
        {{ $exception?->getMessage() ?: 'Halaman ini dibatasi berdasarkan peran akun pada Sistem Informasi Desa Tanjung Baru.' }}
    </p>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        @auth
            <x-ui.button variant="primary" :href="route('admin.dashboard')" icon="layout-dashboard">
                Kembali ke Dashboard
            </x-ui.button>
        @else
            <x-ui.button variant="primary" :href="route('login')" icon="log-in">
                Ke Halaman Masuk
            </x-ui.button>
        @endauth
    </div>
</main>
</body>
</html>
