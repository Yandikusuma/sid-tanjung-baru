<?php

namespace Tests\Feature;

use App\Models\AnggaranDesa;
use App\Models\InformasiPublik;
use App\Models\Pengaduan;
use App\Models\ProfilDesa;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use App\Services\AnggaranService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Wave4OperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private User $kades;
    private User $kadus1;
    private User $warga1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();
        $this->kadus1 = User::where('email', 'kadus1@tanjungbaru.test')->firstOrFail();
        $this->warga1 = User::where('email', 'warga1@tanjungbaru.test')->firstOrFail();
    }

    public function test_staf_can_dispose_complaint_to_active_rt_kadus_with_notifications_and_audit(): void
    {
        $aduan = Pengaduan::create([
            'kode_pengaduan' => 'ADU-2026-9001',
            'user_id' => $this->warga1->id,
            'kategori' => 'Infrastruktur',
            'judul' => '[DATA SIMULASI] Jalan Berlubang Dusun I',
            'deskripsi' => '[DATA SIMULASI] Jalan utama Dusun I berlubang cukup dalam.',
            'lokasi' => 'Jl. Poros RT 001 Dusun I',
            'rt' => '001',
            'dusun' => 'Dusun I',
            'status' => Pengaduan::STATUS_BARU,
        ]);

        // UC-18: Kades & Staf sama-sama dapat melihat panel tindak lanjut & melakukan disposisi/tanggapan
        $this->actingAs($this->kades)
            ->get('/admin/pengaduan/'.$aduan->id)
            ->assertOk()
            ->assertSee('Panel Tindak Lanjut Perangkat Desa');

        // Staf disposes complaint to active Kadus I
        $this->actingAs($this->staf)->post('/admin/pengaduan/'.$aduan->id.'/disposisi', [
            'ditugaskan_ke' => $this->kadus1->id,
            'instruksi' => 'Mohon segera tinjau titik lubang dan koordinasikan perbaikan.',
        ])->assertRedirect(route('admin.pengaduan.show', $aduan))
            ->assertSessionHas('toast_success');

        $aduan->refresh();
        $this->assertSame(Pengaduan::STATUS_DIDISPOSISIKAN, $aduan->status);
        $this->assertSame($this->kadus1->id, $aduan->ditugaskan_ke);

        $this->assertDatabaseHas('tanggapan_pengaduan', [
            'pengaduan_id' => $aduan->id,
            'user_id' => $this->staf->id,
            'status_tujuan' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->kadus1->id,
            'tipe' => 'disposisi_baru',
            'referensi_id' => $aduan->id,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->warga1->id,
            'tipe' => 'pengaduan_status',
            'referensi_id' => $aduan->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->staf->id,
            'aksi' => 'pengaduan.didisposisikan',
            'entitas' => 'pengaduan',
            'entitas_id' => $aduan->id,
        ]);

        // UC-18: Kepala Desa juga dapat mendisposisikan & menanggapi langsung pengaduan warga
        $aduanKades = Pengaduan::create([
            'kode_pengaduan' => 'ADU-2026-9011',
            'user_id' => $this->warga1->id,
            'kategori' => 'Infrastruktur',
            'judul' => '[DATA SIMULASI] Lampu Jalan Mati Simpang Masjid',
            'deskripsi' => '[DATA SIMULASI] Lampu penerangan jalan padam sejak dua malam terakhir.',
            'lokasi' => 'Simpang Masjid Dusun I',
            'rt' => '001',
            'dusun' => 'Dusun I',
            'status' => Pengaduan::STATUS_BARU,
        ]);

        $this->actingAs($this->kades)->post('/admin/pengaduan/'.$aduanKades->id.'/disposisi', [
            'ditugaskan_ke' => $this->kadus1->id,
            'instruksi' => 'Segera cek lampu jalan dan laporkan kebutuhan penggantian.',
        ])->assertRedirect(route('admin.pengaduan.show', $aduanKades))
            ->assertSessionHas('toast_success');

        $this->assertSame(Pengaduan::STATUS_DIDISPOSISIKAN, $aduanKades->fresh()->status);
        $this->assertSame($this->kades->id, $aduanKades->fresh()->didisposisikan_oleh);

        $this->actingAs($this->kades)->post('/admin/pengaduan/'.$aduanKades->id.'/tanggapi', [
            'status' => 'selesai',
            'pesan' => 'Lampu jalan telah diganti melalui koordinasi Kepala Desa.',
        ])->assertRedirect(route('admin.pengaduan.show', $aduanKades))
            ->assertSessionHas('toast_success');

        $this->assertSame(Pengaduan::STATUS_SELESAI, $aduanKades->fresh()->status);
    }

    public function test_staf_can_respond_directly_with_private_proof_photo_and_auth_streaming(): void
    {
        Storage::fake('local');

        $aduan = Pengaduan::create([
            'kode_pengaduan' => 'ADU-2026-9002',
            'user_id' => $this->warga1->id,
            'kategori' => 'Kebersihan',
            'judul' => '[DATA SIMULASI] Sampah Menumpuk di Simpang Balai',
            'deskripsi' => '[DATA SIMULASI] Mohon pengangkutan sampah di dekat simpang balai desa.',
            'lokasi' => 'Simpang Balai Desa',
            'rt' => '001',
            'dusun' => 'Dusun I',
            'status' => Pengaduan::STATUS_BARU,
        ]);

        $photo = UploadedFile::fake()->image('bukti-selesai.png', 400, 300);

        $this->actingAs($this->staf)->post('/admin/pengaduan/'.$aduan->id.'/tanggapi', [
            'status' => 'selesai',
            'pesan' => 'Tim kebersihan desa telah membersihkan area simpang balai.',
            'foto_bukti' => $photo,
        ])->assertRedirect(route('admin.pengaduan.show', $aduan))
            ->assertSessionHas('toast_success');

        $aduan->refresh();
        $this->assertSame(Pengaduan::STATUS_SELESAI, $aduan->status);
        $this->assertNotNull($aduan->selesai_at);

        $tanggapan = TanggapanPengaduan::where('pengaduan_id', $aduan->id)->latest('id')->firstOrFail();
        $this->assertNotNull($tanggapan->foto_penyelesaian_path);
        $this->assertStringStartsWith('pengaduan_bukti/', $tanggapan->foto_penyelesaian_path);
        Storage::disk('local')->assertExists($tanggapan->foto_penyelesaian_path);

        // Guest redirected to login; staf & kades authorized to view private photo
        auth()->logout();
        $this->get('/admin/pengaduan/tanggapan/'.$tanggapan->id.'/foto')->assertRedirect(route('login'));
        $this->actingAs($this->staf)->get('/admin/pengaduan/tanggapan/'.$tanggapan->id.'/foto')->assertOk();
        $this->actingAs($this->kades)->get('/admin/pengaduan/tanggapan/'.$tanggapan->id.'/foto')->assertOk();
    }

    public function test_staf_can_crud_informasi_publik_and_update_profil_desa_while_kades_is_read_only(): void
    {
        Storage::fake('public');

        $this->actingAs($this->kades)->get('/admin/informasi-publik')->assertOk()->assertSee('Mode Lihat Saja');
        $this->actingAs($this->kades)->post('/admin/informasi-publik', [])->assertStatus(403);
        $this->actingAs($this->kades)->put('/admin/informasi-publik/profil-desa/simpan', [])->assertStatus(403);

        $cover = UploadedFile::fake()->image('sampul-desa.jpg', 800, 450);

        // Create draft info with cover image
        $this->actingAs($this->staf)->post('/admin/informasi-publik', [
            'judul' => '[DATA SIMULASI] Musyawarah Desa Rencana Kerja 2026',
            'kategori' => 'kegiatan',
            'ringkasan' => 'Ringkasan musyawarah desa.',
            'konten' => 'Uraian lengkap agenda musyawarah perencanaan pembangunan Desa Tanjung Baru tahun 2026.',
            'status' => 'draft',
            'tanggal_kegiatan' => '2026-12-20',
            'gambar' => $cover,
        ])->assertRedirect(route('admin.informasi.index'))
            ->assertSessionHas('toast_success');

        $info = InformasiPublik::where('slug', 'data-simulasi-musyawarah-desa-rencana-kerja-2026')->firstOrFail();
        $this->assertNull($info->published_at);
        $this->assertNotNull($info->gambar_path);
        Storage::disk('public')->assertExists($info->gambar_path);

        // Dedicated cover route serves image reliably without Windows symlink
        $this->get('/media/informasi/'.$info->id)->assertOk();

        // Transition draft -> terbit automatically sets published_at
        $this->actingAs($this->staf)->put('/admin/informasi-publik/'.$info->id, [
            'judul' => $info->judul,
            'kategori' => 'kegiatan',
            'ringkasan' => 'Ringkasan musyawarah desa diperbarui.',
            'konten' => $info->konten,
            'status' => 'terbit',
            'tanggal_kegiatan' => '2026-12-20',
        ])->assertRedirect(route('admin.informasi.index'));

        $this->assertNotNull($info->fresh()->published_at);

        // Update Profil Resmi Desa
        $this->actingAs($this->staf)->put('/admin/informasi-publik/profil-desa/simpan', [
            'nama_desa' => 'Desa Tanjung Baru',
            'kecamatan' => 'Bahar Selatan',
            'kabupaten' => 'Muaro Jambi',
            'provinsi' => 'Jambi',
            'alamat_kantor' => '[DATA SIMULASI] Jl. Poros Utama Desa Tanjung Baru No. 01',
            'nama_kepala_desa' => 'H. Hendra Wijaya [DATA SIMULASI]',
            'jam_pelayanan' => 'Senin – Jumat 08.00–15.00 WIB',
            'visi' => '[DATA SIMULASI] Desa Tanjung Baru Maju dan Transparan',
        ])->assertRedirect(route('admin.informasi.index', ['tab' => 'profil']))
            ->assertSessionHas('toast_success');

        $profil = ProfilDesa::firstOrFail();
        $this->assertSame($this->staf->id, $profil->updated_by);
        $this->assertSame('Senin – Jumat 08.00–15.00 WIB', $profil->jam_pelayanan);

        // Delete info also removes cover image
        $coverPath = $info->gambar_path;
        $this->actingAs($this->staf)->delete('/admin/informasi-publik/'.$info->id)
            ->assertRedirect(route('admin.informasi.index'));
        $this->assertDatabaseMissing('informasi_publik', ['id' => $info->id]);
        Storage::disk('public')->assertMissing($coverPath);
    }

    public function test_staf_can_crud_anggaran_desa_and_summary_calculates_accurately(): void
    {
        $this->actingAs($this->kades)->get('/admin/anggaran')->assertOk();
        $this->actingAs($this->kades)->post('/admin/anggaran', [])->assertStatus(403);

        // Negative amount rejected
        $this->actingAs($this->staf)->from('/admin/anggaran/tambah')->post('/admin/anggaran', [
            'tahun' => 2027,
            'jenis' => 'belanja',
            'bidang' => 'Pembangunan Desa',
            'uraian' => 'Pos Negatif Invalid',
            'anggaran' => -100000,
            'realisasi' => 0,
            'status_publikasi' => 'terbit',
        ])->assertRedirect('/admin/anggaran/tambah')
            ->assertSessionHasErrors('anggaran');

        // Valid creation for isolated year 2027
        $this->actingAs($this->staf)->post('/admin/anggaran', [
            'tahun' => 2027,
            'jenis' => 'pendapatan',
            'bidang' => 'Dana Transfer',
            'uraian' => '[DATA SIMULASI] Dana Desa TA 2027',
            'anggaran' => 500000000,
            'realisasi' => 500000000,
            'sumber_dana' => 'APBN',
            'status_publikasi' => 'terbit',
        ])->assertRedirect(route('admin.anggaran.index', ['tahun' => 2027]));

        $this->actingAs($this->staf)->post('/admin/anggaran', [
            'tahun' => 2027,
            'jenis' => 'belanja',
            'bidang' => 'Pembangunan Desa',
            'uraian' => '[DATA SIMULASI] Drainase Dusun I TA 2027',
            'anggaran' => 400000000,
            'realisasi' => 300000000,
            'sumber_dana' => 'Dana Desa',
            'status_publikasi' => 'terbit',
        ])->assertRedirect(route('admin.anggaran.index', ['tahun' => 2027]));

        $summary = app(AnggaranService::class)->getAnnualSummary(2027, true);
        $this->assertEquals(500000000.0, $summary['total_pendapatan_anggaran']);
        $this->assertEquals(400000000.0, $summary['total_belanja_anggaran']);
        $this->assertEquals(300000000.0, $summary['total_belanja_realisasi']);
        $this->assertEquals(75.0, $summary['persentase_realisasi']);

        // Delete works cleanly
        $pos = AnggaranDesa::where('tahun', 2027)->firstOrFail();
        $this->actingAs($this->staf)->delete('/admin/anggaran/'.$pos->id)
            ->assertRedirect(route('admin.anggaran.index', ['tahun' => 2027]));
        $this->assertDatabaseMissing('anggaran_desa', ['id' => $pos->id]);
    }

    public function test_both_admin_roles_can_generate_all_3_pdf_reports_and_invalid_dates_fail(): void
    {
        // Invalid date range rejected
        $this->actingAs($this->staf)->from('/admin/laporan')->get('/admin/laporan/cetak?kategori=surat&tanggal_awal=2026-12-31&tanggal_akhir=2026-01-01')
            ->assertRedirect('/admin/laporan')
            ->assertSessionHasErrors('tanggal_akhir');

        foreach ([$this->staf, $this->kades] as $actor) {
            foreach ([
                '/admin/laporan/cetak?kategori=surat&mode=preview',
                '/admin/laporan/cetak?kategori=pengaduan&mode=download',
                '/admin/laporan/cetak?kategori=anggaran&tahun=2026&mode=preview',
            ] as $url) {
                $res = $this->actingAs($actor)->get($url);
                $res->assertOk();
                $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
                $this->assertStringStartsWith('%PDF-', (string) $res->getContent());
            }
        }
    }

    public function test_both_admin_roles_can_manage_petugas_with_kades_protection_while_audit_logs_stay_kades_only(): void
    {
        // Log Aktivitas tetap khusus Kepala Desa (Staf -> 403)
        $this->actingAs($this->staf)->get('/admin/log-aktivitas')->assertStatus(403);

        // Kades views log-aktivitas
        $this->actingAs($this->kades)->get('/admin/log-aktivitas')
            ->assertOk()
            ->assertSee('Jejak Audit Aktivitas Sistem');

        // UC-19: Staf Desa dapat membuka & membuat akun rt_kadus/staf_desa,
        // tetapi TIDAK BOLEH membuat/mengubah/menonaktifkan akun kepala_desa.
        $this->actingAs($this->staf)->get('/admin/pengguna')->assertOk();
        $this->actingAs($this->staf)->get('/admin/pengguna/tambah')->assertOk();

        $this->actingAs($this->staf)->from('/admin/pengguna/tambah')->post('/admin/pengguna', [
            'nama' => 'Percobaan Kades Palsu',
            'email' => 'fakekades@tanjungbaru.test',
            'role' => User::ROLE_KEPALA_DESA,
            'status_akun' => User::STATUS_AKTIF,
            'password' => 'PetugasAman2026!',
            'password_confirmation' => 'PetugasAman2026!',
        ])->assertRedirect('/admin/pengguna/tambah')
            ->assertSessionHasErrors('role');

        $this->actingAs($this->staf)->get('/admin/pengguna/'.$this->kades->id.'/ubah')->assertStatus(403);
        $this->actingAs($this->staf)->put('/admin/pengguna/'.$this->kades->id, [
            'nama' => 'Dibajak Staf',
            'email' => $this->kades->email,
            'role' => User::ROLE_STAF_DESA,
            'status_akun' => User::STATUS_NONAKTIF,
        ])->assertStatus(403);
        $this->actingAs($this->staf)->post('/admin/pengguna/'.$this->kades->id.'/toggle-status')->assertStatus(403);
        $this->assertSame(User::STATUS_AKTIF, $this->kades->fresh()->status_akun);

        // Staf creates a new staf_desa operator account
        $this->actingAs($this->staf)->post('/admin/pengguna', [
            'nama' => 'Dina Marlina [DATA SIMULASI]',
            'email' => 'staf2@tanjungbaru.test',
            'no_hp' => '081266667777',
            'role' => User::ROLE_STAF_DESA,
            'status_akun' => User::STATUS_AKTIF,
            'password' => 'PetugasAman2026!',
            'password_confirmation' => 'PetugasAman2026!',
        ])->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('toast_success');

        $staf2 = User::where('email', 'staf2@tanjungbaru.test')->firstOrFail();
        $this->assertSame(User::ROLE_STAF_DESA, $staf2->role);

        // Kades creates new rt_kadus account
        $this->actingAs($this->kades)->post('/admin/pengguna', [
            'nama' => 'Heri Saputra [DATA SIMULASI]',
            'email' => 'kadus3@tanjungbaru.test',
            'no_hp' => '081277778888',
            'role' => User::ROLE_RT_KADUS,
            'wilayah_dusun' => 'Dusun III',
            'wilayah_rt' => '005',
            'status_akun' => User::STATUS_AKTIF,
            'password' => 'PetugasAman2026!',
            'password_confirmation' => 'PetugasAman2026!',
        ])->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('toast_success');

        $kadus3 = User::where('email', 'kadus3@tanjungbaru.test')->firstOrFail();
        $this->assertSame(User::ROLE_RT_KADUS, $kadus3->role);
        $this->assertSame('Dusun III', $kadus3->wilayah_dusun);
        $this->assertTrue(Hash::check('PetugasAman2026!', $kadus3->password));

        // Kades toggles status to nonaktif
        $this->actingAs($this->kades)->post('/admin/pengguna/'.$kadus3->id.'/toggle-status')
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('toast_success');
        $this->assertSame(User::STATUS_NONAKTIF, $kadus3->fresh()->status_akun);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->kades->id,
            'aksi' => 'pengguna.dinonaktifkan',
            'entitas' => 'manajemen_pengguna',
            'entitas_id' => $kadus3->id,
        ]);
    }

    public function test_zero_placeholder_routes_remain_and_all_admin_modules_render_cleanly(): void
    {
        $this->assertFalse(class_exists(\App\Http\Controllers\Web\ModulePlaceholderController::class));

        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            $this->assertStringNotContainsString('ModulePlaceholderController', $action);
        }

        // All shared admin screens render 200 for staf_desa
        foreach ([
            '/admin/dashboard',
            '/admin/penduduk',
            '/admin/jenis-surat',
            '/admin/surat',
            '/admin/surat/cetak-qr',
            '/admin/pengaduan',
            '/admin/informasi-publik',
            '/admin/anggaran',
            '/admin/laporan',
            '/admin/pengguna',
            '/admin/profil',
        ] as $uri) {
            $this->actingAs($this->staf)->get($uri)->assertOk();
        }

        // All Kades-exclusive screens render 200 for kepala_desa
        foreach ([
            '/admin/persetujuan',
            '/admin/log-aktivitas',
        ] as $uri) {
            $this->actingAs($this->kades)->get($uri)->assertOk();
        }
    }
}
