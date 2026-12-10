<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — SID Desa Tanjung Baru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F3EB] text-[#222A23]">
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    {{-- Left Institutional Panel (Solid #263D2D, no gradients or illustrations) --}}
    <aside class="lg:col-span-5 bg-[#263D2D] text-[#F6F3EB] px-8 py-10 sm:px-12 lg:py-14 flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-3.5">
                <div class="flex items-center justify-center w-11 h-11 rounded-[10px] bg-[#FFFDF7]/12 border border-[#FFFDF7]/25 text-[#FFFDF7] text-[14px] font-bold tracking-wider">
                    SID
                </div>
                <div>
                    <p class="text-[12px] font-semibold uppercase tracking-wider text-[#F6F3EB]/70">
                        Pemerintah Desa Tanjung Baru
                    </p>
                    <p class="text-[15px] font-bold text-[#FFFDF7]">
                        Kec. Bahar Selatan · Kab. Muaro Jambi
                    </p>
                </div>
            </div>

            <div class="mt-10 lg:mt-14">
                <span class="inline-block w-10 h-[3px] bg-[#AE8546] mb-5" aria-hidden="true"></span>
                <h1 class="text-[26px] sm:text-[30px] font-bold text-[#FFFDF7] leading-snug">
                    Sistem Informasi Desa Terintegrasi
                </h1>
                <p class="mt-3 text-[14px] text-[#F6F3EB]/80 leading-relaxed max-w-md">
                    Portal layanan administrasi resmi bagi Staf Desa dan Kepala Desa untuk memverifikasi persuratan, mendisposisikan pengaduan, dan mempublikasikan transparansi desa.
                </p>
            </div>

            <ul class="mt-10 space-y-4 max-w-md">
                <li class="flex items-start gap-3">
                    <div class="flex items-center justify-center w-8 h-8 rounded-[8px] bg-[#FFFDF7]/10 text-[#F6F3EB] shrink-0 mt-0.5">
                        <i data-lucide="file-check-2" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Verifikasi & Persetujuan Surat Terukur</p>
                        <p class="text-[13px] text-[#F6F3EB]/75 leading-relaxed">
                            Penerbitan nomor surat otomatis, PDF resmi, dan kode QR verifikasi portabel untuk cetak cepat di loket desa.
                        </p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <div class="flex items-center justify-center w-8 h-8 rounded-[8px] bg-[#FFFDF7]/10 text-[#F6F3EB] shrink-0 mt-0.5">
                        <i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Disposisi Pengaduan ke RT & Kepala Dusun</p>
                        <p class="text-[13px] text-[#F6F3EB]/75 leading-relaxed">
                            Pemantauan tindak lanjut lapangan secara terstruktur lengkap dengan dokumentasi bukti penyelesaian.
                        </p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <div class="flex items-center justify-center w-8 h-8 rounded-[8px] bg-[#FFFDF7]/10 text-[#F6F3EB] shrink-0 mt-0.5">
                        <i data-lucide="wallet" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Keterbukaan Informasi & APBDes</p>
                        <p class="text-[13px] text-[#F6F3EB]/75 leading-relaxed">
                            Publikasi berita, pengumuman, agenda desa, serta serapan anggaran desa secara akuntabel.
                        </p>
                    </div>
                </li>
            </ul>
        </div>

        <div class="mt-10 pt-6 border-t border-[#FFFDF7]/12 flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#F6F3EB]/65">
            <p>Desa Tanjung Baru, Kec. Bahar Selatan, Kab. Muaro Jambi</p>
            <a href="{{ route('verifikasi.public') }}" class="font-semibold text-[#F6F3EB]/90 hover:text-[#FFFDF7] underline underline-offset-4">
                Verifikasi Surat Publik
            </a>
        </div>
    </aside>

    {{-- Right Login Form Area --}}
    <main class="lg:col-span-7 flex items-center justify-center p-6 sm:p-10 lg:p-16">
        <div class="w-full max-w-[440px]">
            <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-7 sm:p-8">
                <div class="mb-6">
                    <h2 class="text-[22px] font-bold text-[#222A23]">Masuk ke Portal Admin</h2>
                    <p class="mt-1 text-[14px] text-[#6D7065]">
                        Gunakan akun resmi Staf Desa atau Kepala Desa Tanjung Baru.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mb-5">
                        <x-ui.error-banner
                            title="Gagal Masuk"
                            :message="$errors->first()"
                        />
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-5" data-disable-on-submit novalidate>
                    @csrf

                    <x-ui.input
                        name="email"
                        label="Alamat Email"
                        type="email"
                        placeholder="staf@tanjungbaru.test"
                        autocomplete="username"
                        required
                    />

                    <x-ui.input
                        name="password"
                        label="Kata Sandi"
                        type="password"
                        placeholder="Masukkan kata sandi Anda"
                        autocomplete="current-password"
                        :passwordToggle="true"
                        required
                    />

                    <div class="flex items-center justify-between gap-2">
                        <label for="remember" class="inline-flex items-center gap-2 text-[13px] text-[#6D7065] cursor-pointer select-none">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="w-4 h-4 rounded border-[#DED9CB] accent-[#263D2D]"
                            />
                            <span>Ingat sesi saya di perangkat ini</span>
                        </label>
                    </div>

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        icon="log-in"
                        loadingText="Memverifikasi..."
                        :fullWidth="true"
                    >
                        Masuk ke Portal Admin
                    </x-ui.button>
                </form>

                <div class="mt-6 pt-5 border-t border-[#EFECE3] flex items-start gap-2.5 text-[12px] text-[#6D7065] leading-relaxed">
                    <i data-lucide="smartphone" class="w-4 h-4 text-[#938572] shrink-0 mt-0.5" aria-hidden="true"></i>
                    <p>
                        <strong class="font-semibold text-[#222A23]">Untuk Masyarakat &amp; RT/Kepala Dusun:</strong>
                        Pengajuan surat, laporan pengaduan, dan tindak lanjut disposisi lapangan diakses melalui Aplikasi Mobile Android SID Desa Tanjung Baru.
                    </p>
                </div>
            </div>
        </div>
    </main>
</div>

<x-ui.toast />
</body>
</html>
