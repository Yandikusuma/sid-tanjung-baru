<?php

namespace App\Services;

use App\Models\AnggaranDesa;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\User;

class DashboardService
{
    /**
     * Hitung badge antrean langsung dari database untuk navigasi sidebar.
     *
     * @return array<string, int>
     */
    public function getSidebarCounts(): array
    {
        return [
            'surat_menunggu_verifikasi' => PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)->count(),
            'surat_menunggu_persetujuan' => PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)->count(),
            'pengaduan_aktif' => Pengaduan::whereIn('status', [
                Pengaduan::STATUS_BARU,
                Pengaduan::STATUS_DIDISPOSISIKAN,
                Pengaduan::STATUS_DIPROSES,
            ])->count(),
        ];
    }

    /**
     * Ambil seluruh data KPI dan antrean operasional nyata untuk Dashboard Admin.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user): array
    {
        $isKades = $user->role === User::ROLE_KEPALA_DESA;

        $suratMenungguVerifikasi = PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)->count();
        $suratPerluPerbaikan = PengajuanSurat::where('status', PengajuanSurat::STATUS_PERLU_PERBAIKAN)->count();
        $suratMenungguPersetujuan = PengajuanSurat::where('status', PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN)->count();
        $suratDisetujui = PengajuanSurat::where('status', PengajuanSurat::STATUS_DISETUJUI)->count();
        $suratDitolak = PengajuanSurat::where('status', PengajuanSurat::STATUS_DITOLAK)->count();

        $pengaduanBaru = Pengaduan::where('status', Pengaduan::STATUS_BARU)->count();
        $pengaduanDidisposisikan = Pengaduan::where('status', Pengaduan::STATUS_DIDISPOSISIKAN)->count();
        $pengaduanDiproses = Pengaduan::where('status', Pengaduan::STATUS_DIPROSES)->count();
        $pengaduanAktif = $pengaduanBaru + $pengaduanDidisposisikan + $pengaduanDiproses;

        $akunMenunggu = User::where('status_akun', User::STATUS_MENUNGGU)->count();
        $wargaAktif = User::where('role', User::ROLE_MASYARAKAT)
            ->where('status_akun', User::STATUS_AKTIF)
            ->count();

        $tahunApbdes = (int) (AnggaranDesa::where('jenis', 'belanja')->max('tahun')
            ?: AnggaranDesa::max('tahun')
            ?: now('Asia/Jakarta')->format('Y'));

        $totalAnggaranBelanja = (float) AnggaranDesa::where('tahun', $tahunApbdes)
            ->where('jenis', 'belanja')
            ->sum('anggaran');
        $totalRealisasiBelanja = (float) AnggaranDesa::where('tahun', $tahunApbdes)
            ->where('jenis', 'belanja')
            ->sum('realisasi');

        $persentaseRealisasi = $totalAnggaranBelanja > 0
            ? round(($totalRealisasiBelanja / $totalAnggaranBelanja) * 100, 1)
            : 0.0;

        $apbdesPerBidang = AnggaranDesa::query()
            ->selectRaw('bidang, SUM(anggaran) as total_anggaran, SUM(realisasi) as total_realisasi, COUNT(*) as jumlah_pos')
            ->where('tahun', $tahunApbdes)
            ->where('jenis', 'belanja')
            ->groupBy('bidang')
            ->orderByDesc('total_anggaran')
            ->limit(5)
            ->get()
            ->map(function ($row): array {
                $anggaran = (float) $row->total_anggaran;
                $realisasi = (float) $row->total_realisasi;
                $persentase = $anggaran > 0 ? round(($realisasi / $anggaran) * 100, 1) : 0.0;

                return [
                    'bidang' => (string) $row->bidang,
                    'total_anggaran' => $anggaran,
                    'total_realisasi' => $realisasi,
                    'persentase' => $persentase,
                    'jumlah_pos' => (int) $row->jumlah_pos,
                ];
            })
            ->values()
            ->all();

        $antreanSuratQuery = PengajuanSurat::with(['jenisSurat', 'masyarakat', 'user']);

        if ($isKades) {
            $antreanSuratQuery->orderByRaw(
                "CASE WHEN status = 'menunggu_persetujuan' THEN 0 ELSE 1 END"
            );
        } else {
            $antreanSuratQuery->orderByRaw(
                "CASE WHEN status = 'menunggu_verifikasi' THEN 0 WHEN status = 'perlu_perbaikan' THEN 1 ELSE 2 END"
            );
        }

        $antreanSuratTerbaru = $antreanSuratQuery
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $pengaduanTerbaru = Pengaduan::with(['pelapor', 'petugasDitugaskan'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return [
            'is_kades' => $isKades,
            'fokus_hari_ini' => [
                'total_tindakan' => $isKades
                    ? $suratMenungguPersetujuan
                    : ($suratMenungguVerifikasi + $pengaduanBaru + $akunMenunggu),
                'surat_menunggu' => $isKades ? $suratMenungguPersetujuan : $suratMenungguVerifikasi,
                'pengaduan_baru' => $pengaduanBaru,
                'akun_menunggu' => $akunMenunggu,
            ],
            'kpi' => [
                'antrean_utama' => [
                    'label' => $isKades ? 'Menunggu Persetujuan' : 'Menunggu Verifikasi',
                    'nilai' => $isKades ? $suratMenungguPersetujuan : $suratMenungguVerifikasi,
                    'keterangan' => $isKades
                        ? "{$suratDisetujui} surat telah disetujui"
                        : "{$suratPerluPerbaikan} perlu perbaikan warga",
                    'ikon' => $isKades ? 'file-check-2' : 'file-clock',
                    'rute' => $isKades ? route('admin.persetujuan.index') : route('admin.surat.index'),
                ],
                'pengaduan_aktif' => [
                    'label' => 'Pengaduan Aktif',
                    'nilai' => $pengaduanAktif,
                    'keterangan' => "{$pengaduanBaru} baru · {$pengaduanDidisposisikan} didisposisikan",
                    'ikon' => 'message-square-warning',
                    'rute' => route('admin.pengaduan.index'),
                ],
                'akun_menunggu' => [
                    'label' => 'Akun Menunggu Verifikasi',
                    'nilai' => $akunMenunggu,
                    'keterangan' => "{$wargaAktif} akun warga berstatus aktif",
                    'ikon' => 'user-check',
                    'rute' => $isKades
                        ? route('admin.pengguna.index')
                        : route('admin.penduduk.index', ['tab' => 'verifikasi']),
                ],
                'apbdes' => [
                    'tahun' => $tahunApbdes,
                    'persentase' => $persentaseRealisasi,
                    'total_anggaran' => $totalAnggaranBelanja,
                    'total_realisasi' => $totalRealisasiBelanja,
                    'rute' => route('admin.anggaran.index', ['tahun' => $tahunApbdes]),
                ],
            ],
            'surat_ringkasan' => [
                'menunggu_verifikasi' => $suratMenungguVerifikasi,
                'perlu_perbaikan' => $suratPerluPerbaikan,
                'menunggu_persetujuan' => $suratMenungguPersetujuan,
                'disetujui' => $suratDisetujui,
                'ditolak' => $suratDitolak,
                'total' => $suratMenungguVerifikasi + $suratPerluPerbaikan + $suratMenungguPersetujuan + $suratDisetujui + $suratDitolak,
            ],
            'apbdes_per_bidang' => $apbdesPerBidang,
            'antrean_surat' => $antreanSuratTerbaru,
            'pengaduan_terbaru' => $pengaduanTerbaru,
        ];
    }
}
