@extends('layouts.admin')

@section('title', 'Detail Penduduk — ' . $penduduk->nama_lengkap)
@section('breadcrumb', 'Portal Admin / Data Penduduk / Detail')
@section('page_title', 'Detail Data Penduduk & Akun')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button variant="outline" :href="route('admin.penduduk.index')" icon="arrow-left">
            Kembali ke Daftar Penduduk
        </x-ui.button>

        <div class="flex items-center gap-2">
            @if ($isStaf)
                <x-ui.button variant="primary" :href="route('admin.penduduk.edit', $penduduk)" icon="pencil">
                    Ubah Data Penduduk
                </x-ui.button>
            @else
                <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri (7 col): Identitas Sesuai e-KTP + Data Administrasi Desa --}}
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card
                title="Identitas Sesuai e-KTP"
                subtitle="Susunan biodata penduduk sesuai urutan kartu tanda penduduk elektronik."
            >
                <dl class="space-y-3.5 text-[14px]">
                    {{-- 1. NIK --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">NIK</dt>
                        <dd class="mt-0.5 font-bold text-[#222A23] tabular-nums-strict">{{ $penduduk->nik }}</dd>
                    </div>

                    {{-- 2. Nama --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Nama</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $penduduk->nama_lengkap }}</dd>
                    </div>

                    {{-- 3. Tempat Lahir & Tanggal Lahir --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-3 border-b border-[#EFECE3]">
                        <div>
                            <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Tempat Lahir</dt>
                            <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->tempat_lahir ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Tanggal Lahir</dt>
                            <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">
                                {{ $penduduk->tanggal_lahir?->format('d-m-Y') ?? '-' }}
                            </dd>
                        </div>
                    </div>

                    {{-- 4. Jenis Kelamin --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Jenis Kelamin</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">
                            {{ $penduduk->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}
                        </dd>
                    </div>

                    {{-- 5. Alamat + 6. RT/RW + 7. Kel/Desa --}}
                    <div class="pb-3 border-b border-[#EFECE3] space-y-3">
                        <div>
                            <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Alamat</dt>
                            <dd class="mt-0.5 text-[#222A23] leading-relaxed">{{ $penduduk->alamat ?: '-' }}</dd>
                        </div>

                        <div class="ml-1 sm:ml-5 pl-4 border-l-2 border-[#DED9CB] space-y-2.5">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#6D7065]">RT</dt>
                                    <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">{{ $penduduk->rt ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#6D7065]">RW (Opsional)</dt>
                                    <dd class="mt-0.5 font-medium text-[#222A23] tabular-nums-strict">{{ $penduduk->rw ?: '-' }}</dd>
                                </div>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-[#6D7065]">Kel/Desa</dt>
                                <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->kel_desa ?: 'Tanjung Baru' }}</dd>
                            </div>
                        </div>
                    </div>

                    {{-- 8. Agama --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Agama</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->agama ?: '-' }}</dd>
                    </div>

                    {{-- 9. Status Perkawinan --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Status Perkawinan</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->status_perkawinan ?: '-' }}</dd>
                    </div>

                    {{-- 10. Pekerjaan --}}
                    <div class="pb-3 border-b border-[#EFECE3]">
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Pekerjaan</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->pekerjaan ?: '-' }}</dd>
                    </div>

                    {{-- 11. Kewarganegaraan --}}
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Kewarganegaraan</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23]">{{ $penduduk->kewarganegaraan ?: 'WNI' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card
                title="Data Administrasi Desa"
                subtitle="Informasi kartu keluarga, wilayah dusun, pendidikan terakhir, dan status kependudukan."
            >
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">No. KK</dt>
                        <dd class="mt-0.5 font-semibold text-[#222A23] tabular-nums-strict">{{ $penduduk->no_kk }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Dusun</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->dusun }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Pendidikan Terakhir</dt>
                        <dd class="mt-0.5 font-medium text-[#222A23]">{{ $penduduk->pendidikan ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-wide text-[#6D7065]">Status Penduduk</dt>
                        <dd class="mt-1">
                            <x-ui.badge
                                :status="$penduduk->status_penduduk === 'aktif' ? 'aktif' : 'nonaktif'"
                                :label="ucfirst($penduduk->status_penduduk)"
                            />
                        </dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>

        {{-- Kolom Kanan (5 col): Status Akun Mobile Warga & Ringkasan Layanan Surat --}}
        <div class="lg:col-span-5 space-y-6">
            <x-ui.card
                title="Status Akun Layanan Mobile"
                subtitle="Keterhubungan data penduduk dengan akun aplikasi Android warga."
            >
                @if ($penduduk->user)
                    <dl class="space-y-3 text-[13px]">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Status Akun</dt>
                            <dd><x-ui.badge :status="$penduduk->user->status_akun" /></dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Peran</dt>
                            <dd class="font-semibold text-[#222A23]">
                                {{ $penduduk->user->role === \App\Models\User::ROLE_RT_KADUS ? 'RT / Kepala Dusun' : 'Masyarakat' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Email Akun</dt>
                            <dd class="font-medium text-[#222A23] break-all text-right">{{ $penduduk->user->email }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">No. HP / WhatsApp</dt>
                            <dd class="font-medium text-[#222A23] tabular-nums-strict">{{ $penduduk->user->no_hp ?: '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#EFECE3]">
                            <dt class="text-[#6D7065]">Diverifikasi Oleh</dt>
                            <dd class="font-medium text-[#222A23]">{{ $penduduk->user->verifikator?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[#6D7065]">Waktu Verifikasi</dt>
                            <dd class="font-medium text-[#222A23] tabular-nums-strict">
                                {{ $penduduk->user->verified_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ? $penduduk->user->verified_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                            </dd>
                        </div>
                    </dl>
                @else
                    <x-ui.empty-state
                        icon="user-x"
                        title="Belum Memiliki Akun Mobile"
                        description="Penduduk ini belum mendaftar atau belum terhubung dengan akun aplikasi mobile warga."
                    />
                @endif
            </x-ui.card>

            <x-ui.card
                title="Riwayat Pengajuan Surat"
                :subtitle="'Total ' . $penduduk->pengajuan_surat_count . ' permohonan surat tercatat'"
            >
                @if ($riwayatSurat->isEmpty())
                    <p class="text-[13px] text-[#6D7065]">Belum ada pengajuan surat atas nama penduduk ini.</p>
                @else
                    <ul class="divide-y divide-[#EFECE3]">
                        @foreach ($riwayatSurat as $surat)
                            <li class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[13px] font-semibold text-[#222A23] truncate">
                                        {{ $surat->jenisSurat?->nama ?? 'Surat Desa' }}
                                    </p>
                                    <p class="text-[12px] text-[#6D7065] tabular-nums-strict">
                                        {{ $surat->kode_pengajuan }} · {{ $surat->created_at?->format('d/m/Y') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <x-ui.badge :status="$surat->status" />
                                    <x-ui.button variant="outline" :href="route('admin.surat.show', $surat)" icon="eye">
                                        Lihat
                                    </x-ui.button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
@endsection
