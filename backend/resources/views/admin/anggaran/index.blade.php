@extends('layouts.admin')

@section('title', 'Transparansi APBDes')
@section('breadcrumb', 'Portal Admin / Data & Publikasi / Transparansi APBDes')
@section('page_title', 'Transparansi Anggaran Desa (APBDes)')

@section('content')
@php
    $persenClamped = min(100, max(0, (float) $summary['persentase_realisasi']));
@endphp

<div class="space-y-6">
    {{-- Year Selector & Primary CTA --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('admin.anggaran.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="w-40">
                <x-ui.select
                    name="tahun"
                    label="Tahun Anggaran"
                    :selected="$tahun"
                    :options="array_combine($availableYears, $availableYears)"
                />
            </div>
            <div class="w-44">
                <x-ui.select
                    name="jenis"
                    label="Jenis Pos"
                    placeholder="Semua Pos"
                    :selected="$jenis"
                    :options="['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja', 'pembiayaan' => 'Pembiayaan']"
                />
            </div>
            <div class="w-40">
                <x-ui.select
                    name="status_publikasi"
                    label="Publikasi"
                    placeholder="Semua"
                    :selected="$statusPublikasi"
                    :options="['terbit' => 'Dipublikasikan', 'draft' => 'Draf']"
                />
            </div>
            <x-ui.button type="submit" variant="outline" icon="search">Terapkan</x-ui.button>
        </form>

        @if ($isStaf)
            <x-ui.button variant="primary" :href="route('admin.anggaran.create', ['tahun' => $tahun])" icon="plus">
                Tambah Pos APBDes
            </x-ui.button>
        @else
            <x-ui.badge variant="neutral" icon="eye" label="Mode Pemantauan (Kepala Desa)" />
        @endif
    </div>

    {{-- 4 Live Summary KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Pendapatan</p>
            <p class="mt-2.5 text-[20px] font-bold text-[#222A23] leading-tight tabular-nums-strict">
                Rp {{ number_format($summary['total_pendapatan_anggaran'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[12px] text-[#6D7065] tabular-nums-strict">
                Realisasi: Rp {{ number_format($summary['total_pendapatan_realisasi'], 0, ',', '.') }}
            </p>
        </div>

        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Anggaran Belanja</p>
            <p class="mt-2.5 text-[20px] font-bold text-[#222A23] leading-tight tabular-nums-strict">
                Rp {{ number_format($summary['total_belanja_anggaran'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[12px] text-[#6D7065]">Pagu belanja TA {{ $tahun }}</p>
        </div>

        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Realisasi Belanja</p>
            <p class="mt-2.5 text-[20px] font-bold text-[#235334] leading-tight tabular-nums-strict">
                Rp {{ number_format($summary['total_belanja_realisasi'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-[12px] text-[#6D7065]">Pengeluaran terserap TA {{ $tahun }}</p>
        </div>

        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[13px] font-semibold text-[#6D7065]">Persentase Realisasi</p>
                <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[#83A65D] text-[#222A23] text-[11px] font-bold tabular-nums-strict">
                    TA {{ $tahun }}
                </span>
            </div>
            <p class="mt-2.5 text-[24px] font-bold text-[#222A23] leading-none tabular-nums-strict">
                {{ number_format($summary['persentase_realisasi'], 1, ',', '.') }}%
            </p>
            <div class="mt-2.5 w-full h-2.5 rounded-full bg-[#EFECE3] overflow-hidden" role="progressbar" aria-valuenow="{{ $persenClamped }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-[#83A65D]" style="width: {{ $persenClamped }}%"></div>
            </div>
        </div>
    </div>

    {{-- Table Pos APBDes --}}
    <x-ui.card
        :title="'Rincian Pos APBDes Tahun Anggaran ' . $tahun"
        subtitle="Seluruh angka dihitung secara dinamis dari pos pendapatan dan belanja desa."
        padding="p-5"
    >
        @if ($items->isEmpty())
            <x-ui.empty-state
                icon="wallet"
                title="Belum ada pos APBDes untuk tahun {{ $tahun }}"
                description="Tambahkan rincian pendapatan dan belanja desa agar tampil pada halaman transparansi."
                :actionLabel="$isStaf ? 'Tambah Pos APBDes' : null"
                :actionHref="$isStaf ? route('admin.anggaran.create', ['tahun' => $tahun]) : null"
            />
        @else
            <x-ui.table :headers="$isStaf ? ['Jenis & Bidang', 'Uraian Kegiatan', 'Pagu Anggaran', 'Realisasi', 'Publikasi', 'Aksi'] : ['Jenis & Bidang', 'Uraian Kegiatan', 'Pagu Anggaran', 'Realisasi', 'Publikasi']">
                @foreach ($items as $row)
                    @php
                        $serapan = (float) $row->anggaran > 0 ? round(((float) $row->realisasi / (float) $row->anggaran) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11px] font-semibold mb-1 {{ $row->jenis === 'pendapatan' ? 'bg-[#EAF3EC] text-[#235334]' : 'bg-[#EBF3FA] text-[#234B6E]' }}">
                                {{ ucfirst($row->jenis) }}
                            </span>
                            <p class="font-medium text-[#222A23] text-[13px]">{{ $row->bidang }}</p>
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23]">{{ $row->uraian }}</p>
                            @if ($row->sumber_dana)
                                <p class="text-[12px] text-[#6D7065]">Sumber: {{ $row->sumber_dana }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap font-semibold text-[#222A23] tabular-nums-strict">
                            Rp {{ number_format((float) $row->anggaran, 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="font-semibold text-[#235334] tabular-nums-strict">
                                Rp {{ number_format((float) $row->realisasi, 0, ',', '.') }}
                            </p>
                            <p class="text-[11px] text-[#6D7065] tabular-nums-strict">{{ number_format($serapan, 1, ',', '.') }}%</p>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge :status="$row->status_publikasi" />
                        </td>
                        @if ($isStaf)
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.button variant="outline" :href="route('admin.anggaran.edit', $row)" icon="pencil">Ubah</x-ui.button>
                                    <button
                                        type="button"
                                        data-modal-open="modal-delete-anggaran-{{ $row->id }}"
                                        class="inline-flex items-center justify-center min-h-[40px] px-3 rounded-[8px] border border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] hover:bg-[#F9DCDA] transition-snappy cursor-pointer"
                                    >
                                        <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @if ($isStaf)
        @foreach ($items as $row)
            <x-ui.modal-confirm
                :id="'modal-delete-anggaran-' . $row->id"
                title="Hapus Pos Anggaran?"
                :message="'Pos APBDes \'' . $row->uraian . '\' tahun ' . $row->tahun . ' akan dihapus permanen.'"
                :action="route('admin.anggaran.destroy', $row)"
                method="DELETE"
                confirmText="Ya, Hapus"
                variant="danger"
                icon="trash-2"
            />
        @endforeach
    @endif
</div>
@endsection
