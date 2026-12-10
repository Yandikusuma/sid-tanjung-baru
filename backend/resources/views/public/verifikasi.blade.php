<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Keaslian Dokumen — SID Desa Tanjung Baru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F3EB] text-[#222A23] flex flex-col">
    {{-- Header --}}
    <header class="bg-[#263D2D] text-[#F6F3EB] border-b border-[#1D3023]">
        <div class="max-w-4xl mx-auto px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#FFFDF7]/12 border border-[#FFFDF7]/25 text-[#FFFDF7] text-[12px] font-bold tracking-wider">
                    SID
                </div>
                <div>
                    <p class="text-[14px] font-bold text-[#FFFDF7] leading-tight">Desa Tanjung Baru</p>
                    <p class="text-[11px] text-[#F6F3EB]/75 leading-tight">Verifikasi Keaslian Dokumen Resmi</p>
                </div>
            </div>

            <a
                href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] bg-[#FFFDF7]/10 border border-[#FFFDF7]/20 text-[12px] font-semibold text-[#FFFDF7] hover:bg-[#FFFDF7]/18 transition-snappy"
            >
                <i data-lucide="arrow-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
                <span>{{ auth()->check() ? 'Kembali ke Portal Admin' : 'Portal Admin' }}</span>
            </a>
        </div>
    </header>

    {{-- Main --}}
    <main class="flex-1 max-w-2xl w-full mx-auto px-5 py-10 space-y-6">
        <div class="text-center">
            <h1 class="text-[24px] font-bold text-[#222A23]">Verifikasi Keaslian Surat Desa</h1>
            <p class="mt-1.5 text-[14px] text-[#6D7065] leading-relaxed">
                Masukkan kode cetak 6 karakter atau payload QR <span class="font-mono text-[#222A23]">SIDTB:...</span> yang tertera pada dokumen resmi Pemerintah Desa Tanjung Baru.
            </p>
        </div>

        <x-ui.card>
            <form method="GET" action="{{ route('verifikasi.public') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                <div class="flex-1">
                    <x-ui.input
                        name="kode"
                        label="Kode Cetak / Token QR Dokumen"
                        :value="$kode"
                        placeholder="Contoh: TB-XXXXXX atau SIDTB:uuid"
                        class="font-semibold tracking-wider tabular-nums-strict"
                        required
                    />
                </div>
                <x-ui.button type="submit" variant="primary" icon="shield-check">
                    Verifikasi
                </x-ui.button>
            </form>
        </x-ui.card>

        @if ($result !== null)
            @if ($result['valid'])
                @php($dok = $result['dokumen'])
                <section class="bg-[#FFFDF7] border border-[#C9E2CF] rounded-[12px] overflow-hidden">
                    <div class="bg-[#EAF3EC] text-[#235334] px-6 py-4 flex items-center gap-3 border-b border-[#C9E2CF]">
                        <i data-lucide="shield-check" class="w-6 h-6 shrink-0" aria-hidden="true"></i>
                        <div>
                            <h2 class="text-[16px] font-bold leading-snug">Dokumen Sah &amp; Terdaftar</h2>
                            <p class="text-[13px] text-[#235334]/90">{{ $result['message'] }}</p>
                        </div>
                    </div>

                    <div class="p-6">
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                            <div class="sm:col-span-2">
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Nomor Surat</dt>
                                <dd class="mt-0.5 text-[16px] font-bold text-[#222A23] tabular-nums-strict">{{ $dok['nomor_surat'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Jenis Surat</dt>
                                <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $dok['nama_surat'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Tanggal Terbit</dt>
                                <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                                    {{ $dok['tanggal_terbit']?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Nama Pemohon (Termasking)</dt>
                                <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $dok['nama_pemohon_masked'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">NIK (Termasking)</dt>
                                <dd class="mt-0.5 font-semibold text-[#222A23] tabular-nums-strict">{{ $dok['nik_masked'] }}</dd>
                            </div>
                            <div class="sm:col-span-2 pt-3 border-t border-[#EFECE3]">
                                <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Diterbitkan &amp; Disetujui Oleh</dt>
                                <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $dok['penandatangan_jabatan'] }}</dd>
                                <dd class="text-[12px] text-[#6D7065]">{{ $dok['instansi'] }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 pt-3 border-t border-[#EFECE3] text-[12px] text-[#6D7065]">
                            Demi melindungi privasi kependudukan, NIK dan nama pemohon ditampilkan dalam format termasking dan berkas lampiran pribadi tidak dipublikasikan.
                        </p>
                    </div>
                </section>
            @else
                <section class="bg-[#FFFDF7] border border-[#F3CBC9] rounded-[12px] overflow-hidden" role="alert">
                    <div class="bg-[#FCECEB] text-[#9A2E2A] px-6 py-4 flex items-center gap-3">
                        <i data-lucide="shield-x" class="w-6 h-6 shrink-0" aria-hidden="true"></i>
                        <div>
                            <h2 class="text-[16px] font-bold leading-snug">Dokumen Tidak Terdaftar / Tidak Valid</h2>
                            <p class="text-[13px] text-[#9A2E2A]/90">{{ $result['message'] }}</p>
                        </div>
                    </div>
                </section>
            @endif
        @endif
    </main>

    <footer class="py-5 text-center text-[12px] text-[#6D7065] border-t border-[#DED9CB] bg-[#FFFDF7]">
        Pemerintah Desa Tanjung Baru · Kecamatan Bahar Selatan · Kabupaten Muaro Jambi
    </footer>
</body>
</html>
