@extends('layouts.admin')

@section('title', 'Detail Pengajuan ' . $surat->kode_pengajuan)
@section('breadcrumb', 'Portal Admin / Pengajuan Surat / ' . $surat->kode_pengajuan)
@section('page_title', 'Detail Pengajuan Surat')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button variant="outline" :href="route('admin.surat.index')" icon="arrow-left">
            Kembali ke Daftar Pengajuan
        </x-ui.button>
        <div class="flex items-center gap-2">
            <span class="text-[13px] font-semibold text-[#6D7065] tabular-nums-strict">{{ $surat->kode_pengajuan }}</span>
            <x-ui.badge :status="$surat->status" />
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column (7 cols): Biodata, Keperluan, Private Attachments, Chronological Stepper --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Biodata & Keperluan --}}
            <x-ui.card
                :title="($surat->jenisSurat?->kode ?? '-') . ' — ' . ($surat->jenisSurat?->nama ?? 'Surat Desa')"
                :subtitle="'Diajukan pada ' . ($surat->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-') . ' WIB'"
            >
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Nama Pemohon</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $surat->masyarakat?->nama_lengkap ?? $surat->user?->nama ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">NIK / No. KK</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                            {{ $surat->masyarakat?->nik ?? '-' }}
                            @if ($surat->masyarakat?->no_kk)
                                <span class="block text-[12px] text-[#6D7065]">KK: {{ $surat->masyarakat->no_kk }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Alamat &amp; Wilayah</dt>
                        <dd class="mt-0.5 text-[#222A23]">
                            {{ $surat->masyarakat?->alamat ?? '-' }}
                            @if ($surat->masyarakat)
                                <span class="text-[#6D7065]"> (RT {{ $surat->masyarakat->rt }} · {{ $surat->masyarakat->dusun }})</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Keperluan Pengajuan</dt>
                        <dd class="mt-1 p-3.5 rounded-[8px] bg-[#F6F3EB] border border-[#DED9CB] text-[#222A23]">
                            {{ $surat->keperluan }}
                        </dd>
                    </div>
                </dl>

                @if (is_array($surat->data_isian) && count($surat->data_isian) > 0)
                    <div class="mt-5 pt-5 border-t border-[#EFECE3]">
                        <h3 class="text-[13px] font-semibold uppercase tracking-wide text-[#6D7065] mb-3">Rincian Isian Dinamis</h3>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px]">
                            @foreach ($surat->data_isian as $key => $val)
                                <div class="p-3 rounded-[8px] bg-[#F6F3EB] border border-[#EFECE3]">
                                    <dt class="text-[11px] font-semibold uppercase text-[#6D7065]">{{ ucwords(str_replace('_', ' ', (string) $key)) }}</dt>
                                    <dd class="mt-0.5 font-medium text-[#222A23]">{{ is_array($val) ? json_encode($val) : $val }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </x-ui.card>

            {{-- Lampiran Privat --}}
            <x-ui.card
                title="Lampiran Berkas Persyaratan"
                subtitle="Tersimpan aman pada penyimpanan privat desa (hanya dapat diakses petugas terautentikasi)."
            >
                @if ($surat->lampiran->isEmpty())
                    <x-ui.empty-state
                        icon="paperclip"
                        title="Belum ada berkas lampiran terunggah"
                        description="Pengajuan ini tidak memiliki lampiran berkas pada penyimpanan privat."
                    />
                @else
                    <ul class="divide-y divide-[#EFECE3]">
                        @foreach ($surat->lampiran as $item)
                            <li class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="flex items-center justify-center w-9 h-9 rounded-[8px] bg-[#EFECE3] text-[#263D2D] shrink-0">
                                        <i data-lucide="{{ str_contains((string) $item->mime_type, 'pdf') ? 'file-text' : 'image' }}" class="w-4 h-4" aria-hidden="true"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[14px] font-semibold text-[#222A23] truncate">{{ $item->nama_syarat }}</p>
                                        <p class="text-[12px] text-[#6D7065] truncate tabular-nums-strict">
                                            {{ $item->nama_file_asli }} · {{ number_format($item->ukuran_byte / 1024, 1) }} KB
                                        </p>
                                    </div>
                                </div>
                                <x-ui.button variant="outline" :href="route('admin.surat.lampiran', $item)" target="_blank" rel="noopener" icon="external-link">
                                    Lihat Berkas
                                </x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            {{-- Riwayat Status Kronologis --}}
            <x-ui.card title="Riwayat Status Pengajuan" subtitle="Jejak kronologis verifikasi dan persetujuan surat.">
                @if ($surat->riwayatStatus->isEmpty())
                    <x-ui.empty-state
                        icon="history"
                        title="Belum ada riwayat status"
                        description="Catatan perubahan status akan tampil otomatis di sini."
                    />
                @else
                    <ol class="relative border-l border-[#DED9CB] ml-3 space-y-5">
                        @foreach ($surat->riwayatStatus as $riwayat)
                            <li class="pl-6 relative">
                                <span class="absolute -left-[6.5px] top-1.5 w-3 h-3 rounded-full bg-[#263D2D] border-2 border-[#FFFDF7]" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.badge :status="$riwayat->status_baru" />
                                    <span class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                        {{ $riwayat->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    </span>
                                </div>
                                @if ($riwayat->catatan)
                                    <p class="mt-1.5 text-[13px] text-[#222A23] leading-relaxed">{{ $riwayat->catatan }}</p>
                                @endif
                                <p class="mt-1 text-[12px] text-[#6D7065]">
                                    Oleh: {{ $riwayat->aktor?->nama ?? 'Sistem' }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>

        {{-- Right Column (5 cols): Sticky Action Panel / Official PDF & QR Summary --}}
        <div class="lg:col-span-5 lg:sticky lg:top-[80px] space-y-6">
            @if ($surat->status === \App\Models\PengajuanSurat::STATUS_DISETUJUI)
                <x-ui.card
                    title="Dokumen Resmi Terbit"
                    subtitle="Surat telah disetujui Kepala Desa dan siap diunduh atau dicetak."
                >
                    <dl class="space-y-3 text-[13px] mb-5">
                        <div class="flex items-center justify-between gap-2 py-2 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Nomor Surat</dt>
                            <dd class="font-bold text-[#222A23] tabular-nums-strict">{{ $surat->nomor_surat }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-2 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Kode Cetak Cepat</dt>
                            <dd class="font-bold tracking-wider px-2 py-0.5 rounded bg-[#EFECE3] text-[#222A23] tabular-nums-strict">{{ $surat->kode_cetak }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-2 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Tanggal Terbit</dt>
                            <dd class="font-medium text-[#222A23] tabular-nums-strict">{{ $surat->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-2 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Total Cetak Loket</dt>
                            <dd class="font-semibold text-[#222A23] tabular-nums-strict">{{ max((int) $surat->jumlah_cetak, (int) $surat->dicetak_count) }} kali</dd>
                        </div>
                        @if ($surat->dicetak_pada || $surat->pencetak)
                            <div class="flex items-center justify-between gap-2 py-2">
                                <dt class="text-[#6D7065]">Cetak Terakhir</dt>
                                <dd class="font-medium text-[#222A23] text-right tabular-nums-strict">
                                    {{ $surat->pencetak?->nama ?? 'Staf Desa' }}
                                    @if ($surat->dicetak_pada)
                                        <span class="block text-[11px] text-[#6D7065]">{{ $surat->dicetak_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if ($qrSvg)
                        <div class="p-4 rounded-[10px] bg-[#F6F3EB] border border-[#DED9CB] flex items-center gap-4 mb-5">
                            <div class="w-24 h-24 bg-[#FFFDF7] p-1.5 rounded-[8px] border border-[#DED9CB] shrink-0 [&>svg]:w-full [&>svg]:h-full">
                                {!! $qrSvg !!}
                            </div>
                            <div class="min-w-0 text-[12px] text-[#6D7065] space-y-1">
                                <p class="font-semibold text-[#222A23]">QR Verifikasi Portabel</p>
                                <p class="font-mono text-[11px] break-all text-[#222A23]">{{ $qrPayload }}</p>
                                <a href="{{ route('verifikasi.public', ['kode' => $surat->kode_cetak]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[#263D2D] hover:underline">
                                    <span>Uji Halaman Verifikasi</span>
                                    <i data-lucide="external-link" class="w-3 h-3" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-col gap-2.5">
                        @if ($isStaf)
                            <x-ui.button variant="primary" :href="route('admin.surat.pdf', ['surat' => $surat, 'print' => 1])" target="_blank" rel="noopener" icon="printer" :fullWidth="true">
                                Buka &amp; Cetak PDF Resmi
                            </x-ui.button>
                        @else
                            <x-ui.button variant="primary" :href="route('admin.surat.pdf', ['surat' => $surat])" target="_blank" rel="noopener" icon="eye" :fullWidth="true">
                                Lihat PDF Resmi
                            </x-ui.button>
                        @endif
                        <x-ui.button variant="outline" :href="route('admin.surat.pdf', ['surat' => $surat, 'download' => 1])" icon="download" :fullWidth="true">
                            Unduh Berkas PDF
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @elseif ($isStaf && $surat->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)
                <x-ui.card
                    title="Panel Verifikasi Staf Desa"
                    subtitle="Periksa kelengkapan biodata & lampiran sebelum meneruskan ke Kepala Desa."
                >
                    @if ($errors->any())
                        <div class="mb-4">
                            <x-ui.error-banner title="Periksa Keputusan Verifikasi" :message="$errors->first()" />
                        </div>
                    @endif

                    {{-- Form 1: Teruskan ke Kepala Desa --}}
                    <form method="POST" action="{{ route('admin.surat.verify', $surat) }}" class="space-y-4 pb-5 border-b border-[#EFECE3]" data-disable-on-submit>
                        @csrf
                        <input type="hidden" name="decision" value="teruskan">

                        <x-ui.textarea
                            name="catatan_staf"
                            id="catatan-staf-teruskan"
                            label="Catatan Verifikasi (Opsional untuk Kepala Desa)"
                            rows="2"
                            placeholder="Contoh: Berkas KTP dan KK telah diverifikasi lengkap."
                        />

                        <x-ui.button type="submit" variant="primary" icon="send" loadingText="Meneruskan..." :fullWidth="true">
                            Verifikasi &amp; Teruskan ke Kepala Desa
                        </x-ui.button>
                    </form>

                    {{-- Form 2: Kembalikan untuk Perbaikan --}}
                    <form method="POST" action="{{ route('admin.surat.verify', $surat) }}" class="space-y-4 pt-5" data-disable-on-submit>
                        @csrf
                        <input type="hidden" name="decision" value="perbaikan">

                        <x-ui.textarea
                            name="catatan_staf"
                            id="catatan-staf-perbaikan"
                            label="Catatan Perbaikan untuk Warga"
                            rows="3"
                            placeholder="Jelaskan berkas atau data yang harus diperbaiki oleh pemohon..."
                            helper="Wajib diisi bila mengembalikan pengajuan kepada warga."
                            required
                        />

                        <x-ui.button type="submit" variant="outline" icon="file-warning" loadingText="Mengembalikan..." :fullWidth="true">
                            Kembalikan (Perlu Perbaikan)
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @else
                <x-ui.card title="Status Pemrosesan">
                    <div class="space-y-3 text-[13px]">
                        <div class="flex items-center justify-between">
                            <span class="text-[#6D7065]">Status Saat Ini</span>
                            <x-ui.badge :status="$surat->status" />
                        </div>
                        @if ($surat->catatan_staf)
                            <div class="p-3 rounded-[8px] bg-[#FDF4E3] border border-[#F0DCBA] text-[#855712]">
                                <p class="text-[11px] font-bold uppercase mb-1">Catatan Staf Desa</p>
                                <p>{{ $surat->catatan_staf }}</p>
                            </div>
                        @endif
                        @if ($surat->catatan_kades)
                            <div class="p-3 rounded-[8px] bg-[#FCECEB] border border-[#F3CBC9] text-[#9A2E2A]">
                                <p class="text-[11px] font-bold uppercase mb-1">Catatan Kepala Desa</p>
                                <p>{{ $surat->catatan_kades }}</p>
                            </div>
                        @endif

                        @if (! $isStaf && $surat->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)
                            <div class="pt-2">
                                <x-ui.button variant="primary" :href="route('admin.persetujuan.show', $surat)" icon="file-check-2" :fullWidth="true">
                                    Buka Halaman Persetujuan Kades
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
@endsection
