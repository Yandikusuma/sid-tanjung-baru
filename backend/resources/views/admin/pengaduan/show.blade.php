@extends('layouts.admin')

@section('title', 'Detail Pengaduan ' . $pengaduan->kode_pengaduan)
@section('breadcrumb', 'Portal Admin / Pengaduan Masyarakat / ' . $pengaduan->kode_pengaduan)
@section('page_title', 'Detail Pengaduan Masyarakat')

@section('content')
@php
    $isFinal = in_array($pengaduan->status, [\App\Models\Pengaduan::STATUS_SELESAI, \App\Models\Pengaduan::STATUS_DITOLAK], true);
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button variant="outline" :href="route('admin.pengaduan.index')" icon="arrow-left">
            Kembali ke Daftar Pengaduan
        </x-ui.button>
        <div class="flex items-center gap-2">
            <span class="text-[13px] font-semibold text-[#6D7065] tabular-nums-strict">{{ $pengaduan->kode_pengaduan }}</span>
            <x-ui.badge :status="$pengaduan->status" />
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column (7 cols): Report Info, Before/After Proof Photos, Timeline --}}
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card
                :title="$pengaduan->judul"
                :subtitle="'Kategori: ' . $pengaduan->kategori . ' · Dilaporkan ' . ($pengaduan->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-') . ' WIB'"
            >
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                    <div>
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Pelapor</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $pengaduan->pelapor?->nama ?? '-' }}</dd>
                        @if ($pengaduan->pelapor?->no_hp)
                            <dd class="text-[12px] text-[#6D7065] tabular-nums-strict">{{ $pengaduan->pelapor->no_hp }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Lokasi Kejadian</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $pengaduan->lokasi }}</dd>
                        <dd class="text-[12px] text-[#6D7065]">{{ $pengaduan->dusun ?? '-' }}{{ $pengaduan->rt ? ' / RT ' . $pengaduan->rt : '' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Uraian Laporan Warga</dt>
                        <dd class="mt-1 p-3.5 rounded-[8px] bg-[#F6F3EB] border border-[#DED9CB] text-[#222A23] leading-relaxed">
                            {{ $pengaduan->deskripsi }}
                        </dd>
                    </div>
                    @if ($pengaduan->petugasDitugaskan)
                        <div class="sm:col-span-2">
                            <dt class="text-[12px] font-semibold uppercase text-[#6D7065]">Disposisi Lapangan</dt>
                            <dd class="mt-1 p-3.5 rounded-[8px] bg-[#EBF3FA] border border-[#C8DFEF] text-[#234B6E] text-[13px]">
                                <p class="font-semibold">
                                    Ditugaskan kepada {{ $pengaduan->petugasDitugaskan->nama }}
                                    ({{ $pengaduan->petugasDitugaskan->wilayah_dusun ?: 'RT / Kepala Dusun' }})
                                </p>
                                @if ($pengaduan->catatan_disposisi)
                                    <p class="mt-1">{{ $pengaduan->catatan_disposisi }}</p>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>

            {{-- Foto Bukti Sebelum vs Sesudah --}}
            @if ($pengaduan->foto_awal_path || $latestProofTanggapan)
                <x-ui.card
                    title="Dokumentasi Foto Bukti (Privat)"
                    subtitle="Perbandingan kondisi awal laporan dan bukti tindak lanjut lapangan."
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="border border-[#DED9CB] rounded-[10px] overflow-hidden bg-[#F6F3EB]">
                            <div class="px-3.5 py-2 border-b border-[#DED9CB] bg-[#EFECE3] text-[12px] font-semibold text-[#52574C]">
                                Foto Awal Warga (Sebelum)
                            </div>
                            @if ($pengaduan->foto_awal_path)
                                <a href="{{ route('admin.pengaduan.foto-bukti', $pengaduan) }}" target="_blank" rel="noopener" class="block p-3">
                                    <img
                                        src="{{ route('admin.pengaduan.foto-bukti', $pengaduan) }}"
                                        alt="Foto awal pengaduan"
                                        class="w-full h-48 object-cover rounded-[8px] border border-[#DED9CB]"
                                    >
                                </a>
                            @else
                                <div class="p-6 text-center text-[12px] text-[#6D7065]">Tidak ada foto awal diunggah warga.</div>
                            @endif
                        </div>

                        <div class="border border-[#DED9CB] rounded-[10px] overflow-hidden bg-[#F6F3EB]">
                            <div class="px-3.5 py-2 border-b border-[#DED9CB] bg-[#EAF3EC] text-[12px] font-semibold text-[#235334]">
                                Foto Bukti Penyelesaian (Sesudah)
                            </div>
                            @if ($latestProofTanggapan)
                                <a href="{{ route('admin.pengaduan.tanggapan.foto', $latestProofTanggapan) }}" target="_blank" rel="noopener" class="block p-3">
                                    <img
                                        src="{{ route('admin.pengaduan.tanggapan.foto', $latestProofTanggapan) }}"
                                        alt="Foto bukti tindak lanjut"
                                        class="w-full h-48 object-cover rounded-[8px] border border-[#DED9CB]"
                                    >
                                </a>
                            @else
                                <div class="p-6 text-center text-[12px] text-[#6D7065]">Belum ada foto bukti penyelesaian.</div>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @endif

            {{-- Timeline Tanggapan --}}
            <x-ui.card title="Lini Masa Tanggapan & Tindak Lanjut" subtitle="Catatan kronologis dari Staf Desa maupun RT/Kepala Dusun.">
                @if ($pengaduan->tanggapan->isEmpty())
                    <x-ui.empty-state
                        icon="message-square"
                        title="Belum ada tanggapan"
                        description="Disposisi atau tanggapan resmi petugas akan tercatat secara kronologis di sini."
                    />
                @else
                    <ol class="relative border-l border-[#DED9CB] ml-3 space-y-5">
                        @foreach ($pengaduan->tanggapan as $item)
                            <li class="pl-6 relative">
                                <span class="absolute -left-[6.5px] top-1.5 w-3 h-3 rounded-full bg-[#263D2D] border-2 border-[#FFFDF7]" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[13px] font-semibold text-[#222A23]">{{ $item->user?->nama ?? 'Petugas' }}</span>
                                        @if ($item->status_tujuan)
                                            <x-ui.badge :status="$item->status_tujuan" />
                                        @endif
                                    </div>
                                    <span class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                        {{ $item->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    </span>
                                </div>
                                <p class="mt-1.5 text-[14px] text-[#222A23] leading-relaxed">{{ $item->pesan }}</p>
                                @if ($item->foto_penyelesaian_path)
                                    <div class="mt-2">
                                        <a
                                            href="{{ route('admin.pengaduan.tanggapan.foto', $item) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#263D2D] hover:underline"
                                        >
                                            <i data-lucide="image" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                            <span>Lihat Foto Bukti Tindak Lanjut</span>
                                        </a>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>

        {{-- Right Column (5 cols): Sticky Action Panel --}}
        <div class="lg:col-span-5 lg:sticky lg:top-[80px]">
            @if ($isStaf && ! $isFinal)
                <x-ui.card
                    title="Panel Tindak Lanjut Staf Desa"
                    subtitle="Disposisikan ke RT/Kepala Dusun sesuai wilayah atau tangani langsung."
                >
                    @if ($errors->any())
                        <div class="mb-4">
                            <x-ui.error-banner title="Gagal Menyimpan Tindak Lanjut" :message="$errors->first()" />
                        </div>
                    @endif

                    <div data-panel-tabs>
                        <div class="grid grid-cols-2 gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB] mb-5" role="tablist">
                            <button
                                type="button"
                                role="tab"
                                aria-selected="true"
                                data-tab-target="disposisi"
                                class="px-3 py-2 rounded-[8px] text-[13px] font-semibold bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB] transition-snappy cursor-pointer"
                            >
                                Disposisi RT/Kadus
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="langsung"
                                class="px-3 py-2 rounded-[8px] text-[13px] font-semibold text-[#6D7065] transition-snappy cursor-pointer"
                            >
                                Tanggapi Langsung
                            </button>
                        </div>

                        {{-- Tab 1: Disposisi ke RT/Kepala Dusun --}}
                        <div data-tab-panel="disposisi">
                            @if ($rtKadusList->isEmpty())
                                <x-ui.empty-state
                                    icon="user-x"
                                    title="Belum ada akun RT / Kepala Dusun aktif"
                                    description="Minta Kepala Desa menambahkan akun RT / Kepala Dusun melalui Manajemen Pengguna."
                                />
                            @else
                                <form method="POST" action="{{ route('admin.pengaduan.disposisi', $pengaduan) }}" class="space-y-4" data-disable-on-submit>
                                    @csrf
                                    <x-ui.select
                                        name="ditugaskan_ke"
                                        label="Pilih RT / Kepala Dusun"
                                        placeholder="Pilih petugas wilayah..."
                                        :selected="$pengaduan->ditugaskan_ke"
                                        required
                                    >
                                        @foreach ($rtKadusList as $petugas)
                                            <option value="{{ $petugas->id }}" @selected((string) old('ditugaskan_ke', $pengaduan->ditugaskan_ke) === (string) $petugas->id)>
                                                {{ $petugas->nama }} — {{ $petugas->wilayah_dusun ?: 'Wilayah Desa' }}{{ $petugas->wilayah_rt ? ' / RT ' . $petugas->wilayah_rt : '' }}
                                            </option>
                                        @endforeach
                                    </x-ui.select>

                                    <x-ui.textarea
                                        name="instruksi"
                                        label="Instruksi Tindak Lanjut"
                                        rows="3"
                                        placeholder="Tuliskan instruksi pemeriksaan atau penanganan lapangan..."
                                        required
                                    />

                                    <x-ui.button type="submit" variant="primary" icon="send" loadingText="Mendisposisikan..." :fullWidth="true">
                                        Kirim Disposisi ke Petugas
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>

                        {{-- Tab 2: Tanggapi Langsung --}}
                        <div data-tab-panel="langsung" class="hidden">
                            <form
                                method="POST"
                                action="{{ route('admin.pengaduan.tanggapi', $pengaduan) }}"
                                enctype="multipart/form-data"
                                class="space-y-4"
                                data-disable-on-submit
                            >
                                @csrf
                                <x-ui.select
                                    name="status"
                                    label="Status Tujuan"
                                    :options="[
                                        'diproses' => 'Diproses',
                                        'selesai' => 'Selesai',
                                        'ditolak' => 'Ditolak',
                                    ]"
                                    required
                                />

                                <x-ui.textarea
                                    name="pesan"
                                    label="Tanggapan Resmi Staf Desa"
                                    rows="3"
                                    placeholder="Jelaskan progres penanganan, hasil penyelesaian, atau alasan penolakan..."
                                    required
                                />

                                <div class="space-y-1.5">
                                    <label for="foto_bukti" class="block text-[14px] font-medium text-[#222A23]">
                                        Foto Bukti Penanganan (Opsional)
                                    </label>
                                    <input
                                        id="foto_bukti"
                                        name="foto_bukti"
                                        type="file"
                                        accept=".jpg,.jpeg,.png"
                                        class="w-full px-3 py-2 rounded-[8px] border border-[#DED9CB] bg-[#FFFDF7] text-[13px] text-[#222A23]"
                                    />
                                    <p class="text-[12px] text-[#6D7065]">Format JPG/PNG, maksimal 5 MB. Disimpan aman di penyimpanan privat.</p>
                                </div>

                                <x-ui.button type="submit" variant="primary" icon="check-circle-2" loadingText="Menyimpan..." :fullWidth="true">
                                    Simpan Tanggapan &amp; Perbarui Status
                                </x-ui.button>
                            </form>
                        </div>
                    </div>
                </x-ui.card>
            @else
                <x-ui.card title="Ringkasan Status Pengaduan">
                    <div class="space-y-3 text-[13px]">
                        <div class="flex items-center justify-between">
                            <span class="text-[#6D7065]">Status Terkini</span>
                            <x-ui.badge :status="$pengaduan->status" />
                        </div>
                        @if ($pengaduan->selesai_at)
                            <div class="flex items-center justify-between">
                                <span class="text-[#6D7065]">Tanggal Selesai</span>
                                <span class="font-semibold text-[#222A23] tabular-nums-strict">
                                    {{ $pengaduan->selesai_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                </span>
                            </div>
                        @endif
                        @if (! $isStaf)
                            <div class="pt-2 border-t border-[#EFECE3]">
                                <x-ui.badge variant="neutral" icon="eye" label="Mode Pemantauan Kepala Desa" />
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
@endsection
