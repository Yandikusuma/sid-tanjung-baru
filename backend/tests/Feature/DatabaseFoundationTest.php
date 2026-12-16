<?php

namespace Tests\Feature;

use App\Models\AnggaranDesa;
use App\Models\InformasiPublik;
use App\Models\JenisSurat;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\Masyarakat;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\ProfilDesa;
use App\Models\RiwayatStatusSurat;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED_TABLES = [
        'masyarakat',
        'users',
        'jenis_surat',
        'pengajuan_surat',
        'lampiran_surat',
        'riwayat_status_surat',
        'pengaduan',
        'tanggapan_pengaduan',
        'profil_desa',
        'informasi_publik',
        'anggaran_desa',
        'notifikasi',
        'log_aktivitas',
        'personal_access_tokens',
    ];

    public function test_all_14_locked_tables_exist_without_unused_framework_tables(): void
    {
        foreach (self::EXPECTED_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel wajib '{$table}' tidak ditemukan.");
        }

        foreach (['cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens'] as $forbidden) {
            $this->assertFalse(Schema::hasTable($forbidden), "Tabel framework tak terpakai '{$forbidden}' seharusnya tidak ada.");
        }
    }

    public function test_seeders_are_idempotent_and_populate_core_domain_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstCounts = [
            'masyarakat' => Masyarakat::count(),
            'users' => User::count(),
            'jenis_surat' => JenisSurat::count(),
            'pengajuan_surat' => PengajuanSurat::count(),
            'riwayat_status_surat' => RiwayatStatusSurat::count(),
            'pengaduan' => Pengaduan::count(),
            'tanggapan_pengaduan' => TanggapanPengaduan::count(),
            'profil_desa' => ProfilDesa::count(),
            'informasi_publik' => InformasiPublik::count(),
            'anggaran_desa' => AnggaranDesa::count(),
            'notifikasi' => Notifikasi::count(),
            'log_aktivitas' => LogAktivitas::count(),
        ];

        // Re-run seeders to verify idempotency (no duplicate rows)
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, JenisSurat::count());
        $this->assertEqualsCanonicalizing(
            ['SKD', 'SKU', 'SKTM', 'SKBM', 'SPKK', 'SKL', 'SKM'],
            JenisSurat::pluck('kode')->all()
        );

        foreach (User::ROLES as $role) {
            $this->assertTrue(
                User::where('role', $role)->exists(),
                "Role '{$role}' harus tersedia pada seed demo."
            );
        }

        $this->assertSame($firstCounts['masyarakat'], Masyarakat::count());
        $this->assertSame($firstCounts['users'], User::count());
        $this->assertSame($firstCounts['jenis_surat'], JenisSurat::count());
        $this->assertSame($firstCounts['pengajuan_surat'], PengajuanSurat::count());
        $this->assertSame($firstCounts['riwayat_status_surat'], RiwayatStatusSurat::count());
        $this->assertSame($firstCounts['pengaduan'], Pengaduan::count());
        $this->assertSame($firstCounts['tanggapan_pengaduan'], TanggapanPengaduan::count());
        $this->assertSame($firstCounts['profil_desa'], ProfilDesa::count());
        $this->assertSame($firstCounts['informasi_publik'], InformasiPublik::count());
        $this->assertSame($firstCounts['anggaran_desa'], AnggaranDesa::count());
        $this->assertSame($firstCounts['notifikasi'], Notifikasi::count());
        $this->assertSame($firstCounts['log_aktivitas'], LogAktivitas::count());
    }

    public function test_core_eloquent_relationships_and_model_timestamps_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $surat = PengajuanSurat::with(['user.masyarakat', 'masyarakat', 'jenisSurat', 'verifikator', 'penyetuju', 'riwayatStatus.aktor'])
            ->where('kode_pengajuan', 'REQ-2026-0001')
            ->firstOrFail();

        $this->assertSame('SKD', $surat->jenisSurat->kode);
        $this->assertSame('1505000000000003', $surat->masyarakat->nik);
        $this->assertSame(User::ROLE_STAF_DESA, $surat->verifikator->role);
        $this->assertSame(User::ROLE_KEPALA_DESA, $surat->penyetuju->role);
        $this->assertSame('TB26A1', $surat->kode_cetak);
        $this->assertGreaterThanOrEqual(3, $surat->riwayatStatus->count());

        $pengaduan = Pengaduan::with(['pelapor', 'petugasDitugaskan', 'pendisposisi', 'tanggapan.user'])
            ->where('kode_pengaduan', 'ADU-2026-0001')
            ->firstOrFail();

        $this->assertSame(User::ROLE_MASYARAKAT, $pengaduan->pelapor->role);
        $this->assertSame(User::ROLE_RT_KADUS, $pengaduan->petugasDitugaskan->role);
        $this->assertSame(User::ROLE_STAF_DESA, $pengaduan->pendisposisi->role);
        $this->assertGreaterThanOrEqual(1, $pengaduan->tanggapan->count());

        $profil = ProfilDesa::with('pengubah')->firstOrFail();
        $this->assertSame('Desa Tanjung Baru', $profil->nama_desa);
        $this->assertNotNull($profil->updated_at);
        $this->assertNull(ProfilDesa::CREATED_AT);
        $this->assertNull(RiwayatStatusSurat::UPDATED_AT);
        $this->assertNull(Notifikasi::UPDATED_AT);
        $this->assertNull(LogAktivitas::UPDATED_AT);

        $info = InformasiPublik::with('penulis')->firstOrFail();
        $this->assertSame(User::ROLE_STAF_DESA, $info->penulis->role);

        $anggaran = AnggaranDesa::with(['pembuat', 'pengubah'])->firstOrFail();
        $this->assertSame(2026, $anggaran->tahun);
        $this->assertSame(User::ROLE_STAF_DESA, $anggaran->pembuat->role);

        $notif = Notifikasi::with('user')->firstOrFail();
        $this->assertNotNull($notif->user);

        $log = LogAktivitas::with('user')->firstOrFail();
        $this->assertNotNull($log->created_at);
    }
}
