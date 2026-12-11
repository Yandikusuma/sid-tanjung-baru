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
    {{-- Left Institutional Showcase Panel (Solid #263D2D + Architectural SVG Contours) --}}
    <aside class="relative overflow-hidden lg:col-span-5 bg-[#263D2D] text-[#F6F3EB] px-8 py-10 sm:px-12 lg:py-12 flex flex-col justify-between">
        {{-- Subtle Offline Architectural Contour & Hairline Grid SVG --}}
        <div class="pointer-events-none select-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <svg
                class="anim-contour-drift absolute -top-12 -left-12 w-[122%] h-[122%]"
                viewBox="0 0 720 960"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                preserveAspectRatio="xMidYMid slice"
            >
                {{-- Hairline architectural grid --}}
                <g stroke="#FFFDF7" stroke-opacity="0.045" stroke-width="1">
                    <line x1="90" y1="0" x2="90" y2="960" />
                    <line x1="270" y1="0" x2="270" y2="960" />
                    <line x1="450" y1="0" x2="450" y2="960" />
                    <line x1="630" y1="0" x2="630" y2="960" />
                    <line x1="0" y1="160" x2="720" y2="160" />
                    <line x1="0" y1="420" x2="720" y2="420" />
                    <line x1="0" y1="680" x2="720" y2="680" />
                </g>

                {{-- Topographic contour arcs in muted gold --}}
                <g stroke="#AE8546" stroke-opacity="0.11" stroke-width="1.25">
                    <path d="M-40 210 C 120 155, 250 260, 420 205 C 555 162, 645 105, 760 130" />
                    <path d="M-40 265 C 135 210, 270 320, 445 260 C 575 215, 655 160, 760 185" />
                    <path d="M-40 320 C 155 268, 290 375, 470 315 C 595 274, 670 220, 760 245" />
                    <path d="M-40 725 C 110 665, 285 745, 440 685 C 575 632, 665 660, 760 615" />
                    <path d="M-40 785 C 130 725, 305 805, 465 745 C 595 696, 675 720, 760 680" />
                </g>

                {{-- Minimal corner registration frame --}}
                <g stroke="#AE8546" stroke-opacity="0.18" stroke-width="1">
                    <rect x="44" y="44" width="632" height="872" rx="16" stroke-dasharray="4 8" />
                </g>
            </svg>
        </div>

        <div class="relative z-10">
            {{-- Top Institutional Header & Live Status Pill --}}
            <div class="anim-fade-up flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="p-[3px] rounded-[12px] border border-[#AE8546]/55 bg-[#FFFDF7]/[0.04] shrink-0">
                        <div class="flex items-center justify-center w-10 h-10 rounded-[8px] bg-[#FFFDF7]/[0.11] border border-[#FFFDF7]/20 text-[#FFFDF7] text-[13px] font-bold tracking-[0.1em]">
                            SID
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.11em] text-[#E5C98F]">
                            Pemerintah Desa Tanjung Baru
                        </p>
                        <p class="text-[14px] font-semibold text-[#FFFDF7] truncate">
                            Kec. Bahar Selatan · Kab. Muaro Jambi
                        </p>
                    </div>
                </div>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FFFDF7]/[0.07] border border-[#FFFDF7]/[0.14] text-[11.5px] font-semibold text-[#F6F3EB]">
                    <span class="w-2 h-2 rounded-full bg-[#83A65D] anim-pulse-dot" aria-hidden="true"></span>
                    <span>Portal Aktif</span>
                </span>
            </div>

            {{-- Hero Typography --}}
            <div class="mt-10 lg:mt-14 anim-fade-up anim-delay-1">
                <span class="inline-block w-14 h-[2px] bg-[#AE8546] mb-5" aria-hidden="true"></span>
                <h1 class="text-[28px] sm:text-[32px] font-bold text-[#FFFDF7] leading-[1.2] tracking-[-0.015em]">
                    Sistem Informasi Desa Terintegrasi
                </h1>
                <p class="mt-3.5 text-[14px] text-[#F6F3EB]/80 leading-relaxed max-w-md">
                    Portal layanan administrasi resmi bagi Staf Desa dan Kepala Desa untuk memverifikasi persuratan, mendisposisikan pengaduan wilayah, dan menyajikan transparansi APBDes.
                </p>
            </div>

            {{-- 3 Feature Highlight Inset Cards --}}
            <ul class="mt-9 space-y-3 max-w-md">
                <li class="anim-fade-up anim-delay-2 group flex items-start gap-3.5 bg-[#FFFDF7]/[0.04] border border-[#FFFDF7]/[0.09] hover:border-[#AE8546]/45 hover:bg-[#FFFDF7]/[0.07] hover:translate-x-0.5 transition-all duration-200 rounded-xl p-4">
                    <div class="flex items-center justify-center w-9 h-9 rounded-[9px] bg-[#AE8546]/15 border border-[#AE8546]/30 text-[#E5C98F] shrink-0 mt-0.5">
                        <i data-lucide="file-check-2" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Verifikasi &amp; Persetujuan Surat Terukur</p>
                        <p class="mt-0.5 text-[12.5px] text-[#F6F3EB]/75 leading-relaxed">
                            Penerbitan nomor surat otomatis, PDF resmi privat, dan QR portabel untuk layanan cetak cepat di loket desa.
                        </p>
                    </div>
                </li>

                <li class="anim-fade-up anim-delay-3 group flex items-start gap-3.5 bg-[#FFFDF7]/[0.04] border border-[#FFFDF7]/[0.09] hover:border-[#AE8546]/45 hover:bg-[#FFFDF7]/[0.07] hover:translate-x-0.5 transition-all duration-200 rounded-xl p-4">
                    <div class="flex items-center justify-center w-9 h-9 rounded-[9px] bg-[#AE8546]/15 border border-[#AE8546]/30 text-[#E5C98F] shrink-0 mt-0.5">
                        <i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Disposisi Pengaduan ke RT &amp; Kepala Dusun</p>
                        <p class="mt-0.5 text-[12.5px] text-[#F6F3EB]/75 leading-relaxed">
                            Penugasan terarah per wilayah dusun lengkap dengan dokumentasi foto bukti penyelesaian lapangan.
                        </p>
                    </div>
                </li>

                <li class="anim-fade-up anim-delay-4 group flex items-start gap-3.5 bg-[#FFFDF7]/[0.04] border border-[#FFFDF7]/[0.09] hover:border-[#AE8546]/45 hover:bg-[#FFFDF7]/[0.07] hover:translate-x-0.5 transition-all duration-200 rounded-xl p-4">
                    <div class="flex items-center justify-center w-9 h-9 rounded-[9px] bg-[#AE8546]/15 border border-[#AE8546]/30 text-[#E5C98F] shrink-0 mt-0.5">
                        <i data-lucide="wallet" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-[#FFFDF7]">Keterbukaan Informasi &amp; APBDes</p>
                        <p class="mt-0.5 text-[12.5px] text-[#F6F3EB]/75 leading-relaxed">
                            Publikasi berita, pengumuman, kegiatan desa, serta rekap serapan APBDes secara akuntabel.
                        </p>
                    </div>
                </li>
            </ul>
        </div>

        {{-- Bottom Footer Bar --}}
        <div class="relative z-10 mt-10 pt-5 border-t border-[#FFFDF7]/12 flex flex-wrap items-center justify-between gap-3 text-[12px] text-[#F6F3EB]/70">
            <p>Desa Tanjung Baru · Provinsi Jambi</p>
            <a
                href="{{ route('verifikasi.public') }}"
                class="group inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#FFFDF7]/[0.08] border border-[#FFFDF7]/15 hover:border-[#AE8546]/55 hover:bg-[#FFFDF7]/[0.13] text-[12px] font-semibold text-[#FFFDF7] transition-snappy"
            >
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#83A65D]" aria-hidden="true"></i>
                <span>Verifikasi Surat Publik</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"></i>
            </a>
        </div>
    </aside>

    {{-- Right Login Form Area (#F6F3EB + Subtle Offline Dot-Grid SVG) --}}
    <main class="relative overflow-hidden lg:col-span-7 flex items-center justify-center p-6 sm:p-10 lg:p-16">
        <div class="pointer-events-none select-none absolute inset-0" aria-hidden="true">
            <svg class="w-full h-full" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="sid-login-dots" x="0" y="0" width="26" height="26" patternUnits="userSpaceOnUse">
                        <circle cx="2" cy="2" r="1.15" fill="#263D2D" fill-opacity="0.045" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#sid-login-dots)" />
            </svg>
        </div>

        <div class="relative z-10 w-full max-w-[448px]">
            <div class="card-elevated-luxury rounded-2xl overflow-hidden anim-fade-up anim-delay-2">
                {{-- Signature 3px Quiet-Luxury Top Accent Bar (#263D2D + Centered #AE8546 Segment) --}}
                <div class="flex h-[3px] w-full bg-[#263D2D]" aria-hidden="true">
                    <span class="mx-auto w-24 h-full bg-[#AE8546]"></span>
                </div>

                <div class="p-7 sm:p-9">
                    <div class="mb-7 anim-fade-up anim-delay-3">
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#AE8546]">
                            Autentikasi Perangkat Desa
                        </p>
                        <h2 class="mt-1.5 text-[23px] font-bold text-[#222A23] tracking-[-0.01em]">
                            Masuk ke Portal Admin
                        </h2>
                        <p class="mt-1 text-[13.5px] text-[#6D7065] leading-relaxed">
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

                    <form method="POST" action="{{ route('login.submit') }}" class="space-y-5 anim-fade-up anim-delay-4" data-disable-on-submit novalidate>
                        @csrf

                        <x-ui.input
                            name="email"
                            label="Alamat Email"
                            type="email"
                            icon="mail"
                            placeholder="staf@tanjungbaru.test"
                            autocomplete="username"
                            required
                        />

                        <x-ui.input
                            name="password"
                            label="Kata Sandi"
                            type="password"
                            icon="lock"
                            placeholder="Masukkan kata sandi Anda"
                            autocomplete="current-password"
                            :passwordToggle="true"
                            required
                        />

                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <label for="remember" class="inline-flex items-center gap-2 text-[13px] text-[#6D7065] hover:text-[#222A23] transition-snappy cursor-pointer select-none">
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

                        <button
                            type="submit"
                            data-loading-text="Memverifikasi..."
                            class="btn-luxury-primary group w-full inline-flex items-center justify-center gap-2.5 min-h-[46px] px-5 py-2.5 rounded-[10px] text-[14px] font-semibold leading-5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <i
                                data-lucide="loader-2"
                                data-btn-spinner
                                class="w-4 h-4 shrink-0 animate-spin hidden"
                                aria-hidden="true"
                            ></i>
                            <i data-lucide="log-in" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                            <span data-btn-label>Masuk ke Portal Admin</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"></i>
                        </button>
                    </form>

                    {{-- Refined Citizen / RT-Kadus Mobile App Callout --}}
                    <div class="mt-6 rounded-xl bg-[#EFECE3]/65 border border-[#DED9CB]/85 p-3.5 flex items-start gap-3 text-[12px] text-[#6D7065] leading-relaxed anim-fade-up anim-delay-5">
                        <span class="flex items-center justify-center w-8 h-8 rounded-[8px] bg-[#FFFDF7] border border-[#DED9CB] text-[#263D2D] shrink-0 mt-0.5">
                            <i data-lucide="smartphone" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                        <p>
                            <strong class="font-semibold text-[#222A23]">Untuk Masyarakat &amp; RT/Kepala Dusun:</strong>
                            Pengajuan surat, laporan pengaduan, dan tindak lanjut disposisi lapangan diakses melalui Aplikasi Mobile Android SID Desa Tanjung Baru.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<x-ui.toast />
</body>
</html>
