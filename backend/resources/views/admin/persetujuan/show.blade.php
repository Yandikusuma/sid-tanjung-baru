@extends('layouts.admin')

@section('title', 'Persetujuan ' . $surat->kode_pengajuan)
@section('breadcrumb', 'Portal Admin / Persetujuan Surat / ' . $surat->kode_pengajuan)
@section('page_title', 'Tinjauan Persetujuan Kepala Desa')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button variant="outline" :href="route('admin.persetujuan.index')" icon="arrow-left">
            Kembali ke Antrean Persetujuan
        </x-ui.button>
        <div class="flex items-center gap-2">
            <span class="text-[13px] font-semibold text-[#6D7065] tabular-nums-strict">{{ $surat->kode_pengajuan }}</span>
            <x-ui.badge :status="$surat->status" />
        </div>
    </div>

    @if ($errors->any())
        <x-ui.error-banner title="Keputusan Gagal Diproses" :message="$errors->first()" />
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column (7 cols): Applicant Bio, Staf Notes, Private Attachments --}}
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card
                :title="($surat->jenisSurat?->kode ?? '-') . ' — ' . ($surat->jenisSurat?->nama ?? 'Surat Desa')"
                subtitle="Periksa biodata pemohon, hasil verifikasi Staf Desa, dan berkas persyaratan."
            >
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                    <div>
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Nama Pemohon</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $surat->masyarakat?->nama_lengkap ?? $surat->user?->nama ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">NIK / No. KK</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                            {{ $surat->masyarakat?->nik ?? '-' }}
                            @if ($surat->masyarakat?->no_kk)
                                <span class="block text-[12px] text-[#6D7065]">KK: {{ $surat->masyarakat->no_kk }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Keperluan</dt>
                        <dd class="mt-1 p-3.5 rounded-[8px] bg-[#F6F3EB] border border-[#DED9CB]">{{ $surat->keperluan }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Hasil Verifikasi Staf Desa</dt>
                        <dd class="mt-1 p-3.5 rounded-[8px] bg-[#EBF3FA] border border-[#C8DFEF] text-[#234B6E] text-[13px]">
                            <p class="font-semibold">
                                Diverifikasi oleh {{ $surat->verifikator?->nama ?? '-' }}
                                ({{ $surat->diverifikasi_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB)
                            </p>
                            @if ($surat->catatan_staf)
                                <p class="mt-1">{{ $surat->catatan_staf }}</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Lampiran Privat --}}
            <x-ui.card title="Lampiran Berkas Pemohon" subtitle="Klik untuk membuka berkas dari penyimpanan privat.">
                @if ($surat->lampiran->isEmpty())
                    <x-ui.empty-state
                        icon="paperclip"
                        title="Tidak ada berkas lampiran"
                        description="Pengajuan ini tidak memiliki lampiran file terunggah."
                    />
                @else
                    <ul class="divide-y divide-[#EFECE3]">
                        @foreach ($surat->lampiran as $item)
                            <li class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-[14px] font-semibold text-[#222A23]">{{ $item->nama_syarat }}</p>
                                    <p class="text-[12px] text-[#6D7065] tabular-nums-strict">{{ $item->nama_file_asli }}</p>
                                </div>
                                <x-ui.button variant="outline" :href="route('admin.surat.lampiran', $item)" target="_blank" rel="noopener" icon="external-link">
                                    Buka Berkas
                                </x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        {{-- Right Column (5 cols): Decision Panel --}}
        <div class="lg:col-span-5 lg:sticky lg:top-[80px] space-y-6">
            @if ($surat->status === \App\Models\PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)
                <x-ui.card
                    title="Keputusan Kepala Desa"
                    subtitle="Tinjau draf PDF terlebih dahulu sebelum menerbitkan surat resmi."
                >
                    <div class="space-y-3">
                        <x-ui.button
                            variant="outline"
                            :href="route('admin.persetujuan.draft-pdf', $surat)"
                            target="_blank"
                            rel="noopener"
                            icon="eye"
                            :fullWidth="true"
                        >
                            Pratinjau Draf PDF
                        </x-ui.button>

                        <x-ui.button
                            type="button"
                            variant="primary"
                            icon="check-circle-2"
                            data-modal-open="modal-approve-surat"
                            :fullWidth="true"
                        >
                            Setujui &amp; Terbitkan Surat
                        </x-ui.button>

                        <x-ui.button
                            type="button"
                            variant="danger"
                            icon="x-circle"
                            data-modal-open="modal-reject-surat"
                            :fullWidth="true"
                        >
                            Tolak Pengajuan
                        </x-ui.button>
                    </div>

                    <p class="mt-4 text-[12px] text-[#6D7065] leading-relaxed">
                        Saat disetujui, sistem secara otomatis menerbitkan nomor surat resmi, UUID QR verifikasi portabel, kode cetak 6 karakter, dan file PDF di penyimpanan privat.
                    </p>
                </x-ui.card>

                {{-- Modal Setujui --}}
                <x-ui.modal-confirm
                    id="modal-approve-surat"
                    title="Setujui & Terbitkan Surat Resmi?"
                    :message="'Pengajuan ' . $surat->kode_pengajuan . ' (' . ($surat->jenisSurat?->nama ?? '') . ') akan disetujui secara final dan langsung menerbitkan nomor surat serta PDF resmi.'"
                    :action="route('admin.persetujuan.decide', $surat)"
                    method="POST"
                    confirmText="Ya, Setujui & Terbitkan"
                    cancelText="Batal"
                    variant="primary"
                    icon="check-circle-2"
                >
                    <input type="hidden" name="decision" value="setujui">
                </x-ui.modal-confirm>

                {{-- Modal Tolak (Wajib Catatan Kades) --}}
                <div
                    id="modal-reject-surat"
                    data-modal-dialog
                    role="dialog"
                    aria-modal="true"
                    aria-hidden="true"
                    aria-labelledby="modal-reject-title"
                    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#222A23]/45"
                >
                    <div class="w-full max-w-md bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-6 elevation-popover">
                        <div class="flex items-start gap-3.5 mb-4">
                            <div class="flex items-center justify-center w-10 h-10 rounded-[10px] bg-[#FCECEB] text-[#9A2E2A] shrink-0">
                                <i data-lucide="x-circle" class="w-5 h-5" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 id="modal-reject-title" class="text-[16px] font-semibold text-[#222A23]">Tolak Pengajuan Surat</h3>
                                <p class="mt-1 text-[13px] text-[#6D7065]">Berikan alasan penolakan yang jelas untuk disampaikan kepada pemohon.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.persetujuan.decide', $surat) }}" class="space-y-4" data-disable-on-submit>
                            @csrf
                            <input type="hidden" name="decision" value="tolak">

                            <x-ui.textarea
                                name="catatan_kades"
                                id="catatan-kades-reject"
                                label="Alasan Penolakan (Wajib)"
                                rows="3"
                                placeholder="Tuliskan alasan penolakan Kepala Desa..."
                                required
                            />

                            <div class="flex items-center justify-end gap-2.5 pt-2">
                                <x-ui.button type="button" variant="outline" data-modal-close data-modal-cancel>
                                    Batal
                                </x-ui.button>
                                <x-ui.button type="submit" variant="danger" loadingText="Menolak...">
                                    Konfirmasi Tolak
                                </x-ui.button>
                            </div>
                        </form>
                    </div>
                </div>
            @elseif ($surat->status === \App\Models\PengajuanSurat::STATUS_DISETUJUI)
                <x-ui.card title="Surat Telah Diterbitkan">
                    <dl class="space-y-2.5 text-[13px] mb-5">
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#6D7065]">Nomor Surat</dt>
                            <dd class="font-bold text-[#222A23] tabular-nums-strict">{{ $surat->nomor_surat }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#6D7065]">Kode Cetak</dt>
                            <dd class="font-bold tracking-wider px-2 py-0.5 rounded bg-[#EFECE3] text-[#222A23] tabular-nums-strict">{{ $surat->kode_cetak }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#6D7065]">Tanggal Terbit</dt>
                            <dd class="font-medium text-[#222A23] tabular-nums-strict">{{ $surat->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd>
                        </div>
                    </dl>

                    @if ($qrSvg)
                        <div class="p-3.5 rounded-[10px] bg-[#F6F3EB] border border-[#DED9CB] flex items-center gap-3.5 mb-4">
                            <div class="w-20 h-20 bg-[#FFFDF7] p-1 rounded-[8px] border border-[#DED9CB] shrink-0 [&>svg]:w-full [&>svg]:h-full">
                                {!! $qrSvg !!}
                            </div>
                            <p class="text-[11px] font-mono break-all text-[#222A23]">{{ $qrPayload }}</p>
                        </div>
                    @endif

                    <x-ui.button variant="primary" :href="route('admin.surat.pdf', $surat)" target="_blank" rel="noopener" icon="file-text" :fullWidth="true">
                        Buka PDF Surat Resmi
                    </x-ui.button>
                </x-ui.card>
            @else
                <x-ui.card title="Keputusan Telah Tercatat">
                    <div class="space-y-3 text-[13px]">
                        <x-ui.badge :status="$surat->status" />
                        @if ($surat->catatan_kades)
                            <div class="p-3 rounded-[8px] bg-[#FCECEB] border border-[#F3CBC9] text-[#9A2E2A]">
                                {{ $surat->catatan_kades }}
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
@endsection
