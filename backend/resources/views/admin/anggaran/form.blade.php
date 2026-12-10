@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Pos APBDes' : 'Tambah Pos APBDes')
@section('breadcrumb', 'Portal Admin / Transparansi APBDes / ' . ($isEdit ? 'Ubah' : 'Tambah'))
@section('page_title', $isEdit ? 'Ubah Pos APBDes' : 'Tambah Pos APBDes')

@section('content')
<div class="max-w-3xl space-y-5">
    <div>
        <x-ui.button variant="outline" :href="route('admin.anggaran.index', ['tahun' => $anggaran->tahun])" icon="arrow-left">
            Kembali ke Transparansi APBDes
        </x-ui.button>
    </div>

    <x-ui.card :title="$isEdit ? 'Perbarui Rincian Pos Anggaran' : 'Formulir Pos Anggaran Baru'">
        @if ($errors->any())
            <div class="mb-5">
                <x-ui.error-banner title="Periksa Isian Pos Anggaran" :message="$errors->first()" />
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.anggaran.update', $anggaran) : route('admin.anggaran.store') }}"
            class="space-y-5"
            data-disable-on-submit
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input name="tahun" label="Tahun Anggaran" type="number" min="2020" max="2100" :value="$anggaran->tahun" class="tabular-nums-strict" required />

                <x-ui.select
                    name="jenis"
                    label="Jenis Pos"
                    :selected="$anggaran->jenis"
                    :options="[
                        'pendapatan' => 'Pendapatan',
                        'belanja' => 'Belanja',
                        'pembiayaan' => 'Pembiayaan',
                    ]"
                    required
                />

                <x-ui.select
                    name="status_publikasi"
                    label="Status Publikasi"
                    :selected="$anggaran->status_publikasi ?? 'terbit'"
                    :options="[
                        'terbit' => 'Dipublikasikan',
                        'draft' => 'Draf',
                    ]"
                    required
                />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input name="bidang" label="Bidang Anggaran" :value="$anggaran->bidang" placeholder="Contoh: Pelaksanaan Pembangunan Desa" required />
                <x-ui.input name="sumber_dana" label="Sumber Dana (Opsional)" :value="$anggaran->sumber_dana" placeholder="Contoh: Dana Desa (DD), ADD, PADes" />
            </div>

            <x-ui.input name="uraian" label="Uraian Kegiatan / Pos" :value="$anggaran->uraian" placeholder="Contoh: Pengerasan Jalan Lingkungan Dusun I" required />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input name="anggaran" label="Jumlah Pagu Anggaran (Rp)" type="number" step="0.01" min="0" :value="$anggaran->anggaran" class="tabular-nums-strict" required />
                <x-ui.input name="realisasi" label="Jumlah Realisasi (Rp)" type="number" step="0.01" min="0" :value="$anggaran->realisasi" class="tabular-nums-strict" required />
            </div>

            <x-ui.textarea name="keterangan" label="Keterangan Tambahan (Opsional)" :value="$anggaran->keterangan" rows="3" placeholder="Catatan pelaksanaan atau progres serapan." />

            <div class="pt-3 border-t border-[#EFECE3] flex items-center justify-end gap-2.5">
                <x-ui.button variant="outline" :href="route('admin.anggaran.index', ['tahun' => $anggaran->tahun])">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pos APBDes' }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
