@extends('layouts.admin')

@section('title', 'Log Aktivitas Audit')
@section('breadcrumb', 'Portal Admin / Administrasi / Log Aktivitas')
@section('page_title', 'Log Aktivitas Sistem')

@section('content')
<div class="space-y-6">
    <x-ui.card
        title="Jejak Audit Aktivitas Sistem"
        subtitle="Catatan kronologis seluruh aksi penting di Web Portal Admin dan layanan desa (khusus Kepala Desa, baca saja)."
        padding="p-5"
    >
        <form method="GET" action="{{ route('admin.log-aktivitas.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <div class="flex-1 min-w-[220px]">
                <x-ui.input name="q" label="Cari Aktivitas" :value="$search" placeholder="Cari aksi, uraian deskripsi, atau alamat IP..." />
            </div>
            <div class="w-full sm:w-48">
                <x-ui.select
                    name="modul"
                    label="Modul"
                    placeholder="Semua Modul"
                    :selected="$modul"
                    :options="array_combine($modulList, $modulList)"
                />
            </div>
            <div class="w-full sm:w-56">
                <x-ui.select name="user_id" label="Pengguna" placeholder="Semua Pengguna" :selected="$userId">
                    @foreach ($aktorList as $aktor)
                        <option value="{{ $aktor->id }}" @selected((string) $userId === (string) $aktor->id)>
                            {{ $aktor->nama }} ({{ $aktor->role }})
                        </option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="outline" icon="search">Filter</x-ui.button>
                @if ($search !== '' || $modul !== '' || $userId !== null)
                    <x-ui.button variant="outline" :href="route('admin.log-aktivitas.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($logs->isEmpty())
            <x-ui.empty-state
                icon="scroll-text"
                title="Belum ada catatan log yang cocok"
                description="Aktivitas autentikasi, persuratan, pengaduan, dan perubahan data akan tercatat otomatis."
            />
        @else
            <x-ui.table :headers="['Waktu (WIB)', 'Pelaku', 'Modul & Aksi', 'Deskripsi Aktivitas', 'Ref & IP']">
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-[12px] text-[#222A23] tabular-nums-strict">
                            {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                        </td>
                        <td>
                            <p class="font-semibold text-[#222A23] text-[13px]">{{ $log->user?->nama ?? 'Sistem' }}</p>
                            @if ($log->user)
                                <p class="text-[11px] text-[#6D7065]">{{ $log->user->role }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge variant="neutral" :label="$log->entitas" />
                            <p class="mt-1 text-[11px] font-mono text-[#6D7065]">{{ $log->aksi }}</p>
                        </td>
                        <td class="text-[13px] text-[#222A23]">
                            {{ $log->deskripsi }}
                        </td>
                        <td class="whitespace-nowrap text-[12px] text-[#6D7065] tabular-nums-strict">
                            <p>ID: {{ $log->entitas_id ?? '-' }}</p>
                            <p>{{ $log->ip_address ?? '-' }}</p>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $logs->links() }}
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
