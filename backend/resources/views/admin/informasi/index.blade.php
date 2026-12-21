@extends('layouts.admin')

@section('title', 'Informasi Publik & Profil Desa')
@section('breadcrumb', 'Portal Admin / Data & Publikasi / Informasi Publik')
@section('page_title', 'Informasi Publik & Profil Desa')

@section('content')
<div class="space-y-6">
    {{-- 3 Live KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Total Konten</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#222A23] leading-none tabular-nums-strict">{{ $kpi['total'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Berita, pengumuman &amp; kegiatan</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Dipublikasikan</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#235334] leading-none tabular-nums-strict">{{ $kpi['terbit'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Tayang pada aplikasi mobile warga</p>
        </div>
        <div class="bg-[#FFFDF7] border border-[#DED9CB] rounded-[12px] p-5">
            <p class="text-[13px] font-semibold text-[#6D7065]">Draf</p>
            <p class="mt-2.5 text-[28px] font-bold text-[#6D7065] leading-none tabular-nums-strict">{{ $kpi['draft'] }}</p>
            <p class="mt-2 text-[12px] text-[#6D7065]">Belum dipublikasikan ke warga</p>
        </div>
    </div>

    {{-- Tab Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1 p-1 rounded-[10px] bg-[#EFECE3] border border-[#DED9CB]" role="tablist">
            <a
                href="{{ route('admin.informasi.index', ['tab' => 'konten']) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'konten' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
            >
                <i data-lucide="newspaper" class="w-4 h-4" aria-hidden="true"></i>
                <span>Berita, Pengumuman &amp; Kegiatan</span>
            </a>
            <a
                href="{{ route('admin.informasi.index', ['tab' => 'profil']) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] text-[13px] font-semibold transition-snappy {{ $tab === 'profil' ? 'bg-[#FFFDF7] text-[#222A23] border border-[#DED9CB]' : 'text-[#6D7065] hover:text-[#222A23]' }}"
            >
                <i data-lucide="landmark" class="w-4 h-4" aria-hidden="true"></i>
                <span>Profil Resmi Desa</span>
            </a>
        </div>

        @if ($isStaf && $tab === 'konten')
            <x-ui.button variant="primary" :href="route('admin.informasi.create')" icon="plus">
                Tambah Informasi
            </x-ui.button>
        @elseif (! $isStaf)
            <x-ui.badge variant="neutral" icon="eye" label="Mode Lihat Saja (Kepala Desa)" />
        @endif
    </div>

    @if ($tab === 'konten')
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('admin.informasi.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <input type="hidden" name="tab" value="konten">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input name="q" label="Cari Konten" :value="$search" placeholder="Cari judul atau ringkasan..." />
                </div>
                <div class="w-full sm:w-44">
                    <x-ui.select
                        name="kategori"
                        label="Jenis Konten"
                        placeholder="Semua Jenis"
                        :selected="$kategori"
                        :options="['berita' => 'Berita', 'pengumuman' => 'Pengumuman', 'kegiatan' => 'Kegiatan']"
                    />
                </div>
                <div class="w-full sm:w-40">
                    <x-ui.select
                        name="status"
                        label="Publikasi"
                        placeholder="Semua Status"
                        :selected="$status"
                        :options="['terbit' => 'Dipublikasikan', 'draft' => 'Draf', 'arsip' => 'Arsip']"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                    @if ($search !== '' || $kategori !== '' || $status !== '')
                        <x-ui.button variant="outline" :href="route('admin.informasi.index', ['tab' => 'konten'])">Reset</x-ui.button>
                    @endif
                </div>
            </form>

            @if ($informasiList->isEmpty())
                <x-ui.empty-state
                    icon="newspaper"
                    title="Belum ada konten informasi publik"
                    description="Berita, pengumuman, atau agenda kegiatan desa akan tampil di sini."
                    :actionLabel="$isStaf ? 'Buat Informasi Baru' : null"
                    :actionHref="$isStaf ? route('admin.informasi.create') : null"
                />
            @else
                <x-ui.table :headers="['Judul & Ringkasan', 'Jenis', 'Status & Terbit', 'Penulis', 'Aksi']">
                    @foreach ($informasiList as $item)
                        <tr>
                            <td>
                                <div class="flex items-start gap-3">
                                    @if ($item->gambar_path)
                                        <img
                                            src="{{ route('media.informasi.cover', $item) }}"
                                            alt=""
                                            class="w-14 h-10 object-cover rounded-[6px] border border-[#DED9CB] shrink-0"
                                        >
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[#222A23]">{{ $item->judul }}</p>
                                        <p class="text-[12px] text-[#6D7065] line-clamp-1">{{ $item->ringkasan }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <x-ui.badge variant="neutral" :label="ucfirst($item->kategori)" />
                            </td>
                            <td class="whitespace-nowrap">
                                <x-ui.badge :status="$item->status" />
                                @if ($item->published_at)
                                    <p class="mt-1 text-[11px] text-[#6D7065] tabular-nums-strict">
                                        {{ $item->published_at->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[13px] text-[#222A23]">
                                {{ $item->penulis?->nama ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.button variant="outline" :href="route('admin.informasi.show', $item)" icon="eye">Lihat</x-ui.button>
                                    @if ($isStaf)
                                        <x-ui.button variant="outline" :href="route('admin.informasi.edit', $item)" icon="pencil">Ubah</x-ui.button>
                                        <button
                                            type="button"
                                            data-modal-open="modal-delete-info-{{ $item->id }}"
                                            class="inline-flex items-center justify-center min-h-[40px] px-3 rounded-[8px] border border-[#F3CBC9] bg-[#FCECEB] text-[#9A2E2A] hover:bg-[#F9DCDA] transition-snappy cursor-pointer"
                                        >
                                            <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="mt-4">
                    {{ $informasiList->links() }}
                </div>
            @endif
        </x-ui.card>

        @if ($isStaf)
            @foreach ($informasiList as $item)
                <x-ui.modal-confirm
                    :id="'modal-delete-info-' . $item->id"
                    title="Hapus Konten Informasi?"
                    :message="'Konten \'' . $item->judul . '\' beserta gambar sampulnya akan dihapus permanen.'"
                    :action="route('admin.informasi.destroy', $item)"
                    method="DELETE"
                    confirmText="Ya, Hapus"
                    variant="danger"
                    icon="trash-2"
                />
            @endforeach
        @endif
    @else
        {{-- Tab 2: Profil Resmi Desa --}}
        @php
            $batas = is_array($profilDesa?->batas_wilayah) ? $profilDesa->batas_wilayah : [];
        @endphp
        <x-ui.card
            title="Profil Resmi Pemerintah Desa Tanjung Baru"
            subtitle="Data ini ditampilkan pada aplikasi mobile masyarakat serta kop surat PDF resmi."
        >
            @if ($errors->any())
                <div class="mb-5">
                    <x-ui.error-banner title="Gagal Memperbarui Profil Desa" :message="$errors->first()" />
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('admin.informasi.profil.update') }}"
                class="space-y-5"
                data-disable-on-submit
                novalidate
            >
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input name="nama_desa" label="Nama Desa" :value="$profilDesa?->nama_desa ?? 'Desa Tanjung Baru'" :disabled="! $isStaf" required />
                    <x-ui.input name="kode_desa" label="Kode Wilayah Desa" :value="$profilDesa?->kode_desa" :disabled="! $isStaf" />
                    <x-ui.input name="kecamatan" label="Kecamatan" :value="$profilDesa?->kecamatan ?? 'Bahar Selatan'" :disabled="! $isStaf" required />
                    <x-ui.input name="kabupaten" label="Kabupaten" :value="$profilDesa?->kabupaten ?? 'Muaro Jambi'" :disabled="! $isStaf" required />
                    <x-ui.input name="provinsi" label="Provinsi" :value="$profilDesa?->provinsi ?? 'Jambi'" :disabled="! $isStaf" required />
                    <x-ui.input name="kode_pos" label="Kode Pos" :value="$profilDesa?->kode_pos" :disabled="! $isStaf" />
                    <x-ui.input name="nama_kepala_desa" label="Nama Kepala Desa (Penandatangan Surat)" :value="$profilDesa?->nama_kepala_desa" :disabled="! $isStaf" required />
                    <x-ui.input name="nip_kepala_desa" label="NIP / NIAP Kepala Desa (Opsional)" :value="$profilDesa?->nip_kepala_desa" :disabled="! $isStaf" />
                    <x-ui.input name="telepon" label="Telepon Kantor Desa" :value="$profilDesa?->telepon" :disabled="! $isStaf" />
                    <x-ui.input name="email" label="Email Resmi Desa" type="email" :value="$profilDesa?->email" :disabled="! $isStaf" />
                    <x-ui.input name="jam_pelayanan" label="Jam Pelayanan Loket" :value="$profilDesa?->jam_pelayanan" :disabled="! $isStaf" />
                    <x-ui.input name="luas_wilayah" label="Luas Wilayah" :value="$profilDesa?->luas_wilayah" :disabled="! $isStaf" />
                </div>

                <x-ui.textarea name="alamat_kantor" label="Alamat Kantor Desa" :value="$profilDesa?->alamat_kantor" rows="2" :disabled="! $isStaf" required />
                <x-ui.textarea name="visi" label="Visi Desa" :value="$profilDesa?->visi" rows="2" :disabled="! $isStaf" />
                <x-ui.textarea name="misi" label="Misi Desa" :value="$profilDesa?->misi" rows="4" :disabled="! $isStaf" />
                <x-ui.textarea name="sejarah" label="Sejarah Singkat Desa" :value="$profilDesa?->sejarah" rows="3" :disabled="! $isStaf" />

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <x-ui.input name="batas_utara" label="Batas Utara" :value="$batas['utara'] ?? ''" :disabled="! $isStaf" />
                    <x-ui.input name="batas_selatan" label="Batas Selatan" :value="$batas['selatan'] ?? ''" :disabled="! $isStaf" />
                    <x-ui.input name="batas_timur" label="Batas Timur" :value="$batas['timur'] ?? ''" :disabled="! $isStaf" />
                    <x-ui.input name="batas_barat" label="Batas Barat" :value="$batas['barat'] ?? ''" :disabled="! $isStaf" />
                </div>

                @if ($isStaf)
                    <div class="pt-3 border-t border-[#EFECE3] flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save" loadingText="Menyimpan...">
                            Simpan Profil Desa
                        </x-ui.button>
                    </div>
                @endif
            </form>
        </x-ui.card>
    @endif
</div>
@endsection
