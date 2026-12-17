<?php

namespace Tests\Feature;

use App\Models\AnggaranDesa;
use App\Models\InformasiPublik;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PengaduanService;
use App\Services\SuratService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Wave5ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private User $kades;
    private User $kadus1;
    private User $kadus2;
    private User $warga1;
    private User $warga2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();
        $this->kadus1 = User::where('email', 'kadus1@tanjungbaru.test')->firstOrFail();
        $this->kadus2 = User::where('email', 'kadus2@tanjungbaru.test')->firstOrFail();
        $this->warga1 = User::where('email', 'warga1@tanjungbaru.test')->firstOrFail();
        $this->warga2 = User::where('email', 'warga2@tanjungbaru.test')->firstOrFail();
    }

    public function test_health_endpoint_and_unauthenticated_api_json_envelope(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.timezone', 'Asia/Jakarta');

        // Unauthenticated API request returns clean 401 JSON (never HTML redirect)
        $this->get('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_citizen_registration_validation_and_pending_account_creation(): void
    {
        // Invalid NIK & duplicate NIK rejected (422)
        $this->postJson('/api/v1/auth/register', [
            'nik' => '12345',
            'nama' => 'Test Pendek',
            'email' => 'invalid-nik@tanjungbaru.test',
            'password' => 'Simulasi123!',
            'password_confirmation' => 'Simulasi123!',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['nik']]);

        $this->postJson('/api/v1/auth/register', [
            'nik' => '1505000000000003', // already owned by warga1
            'nama' => 'Duplikat NIK',
            'email' => 'dup-nik@tanjungbaru.test',
            'password' => 'Simulasi123!',
            'password_confirmation' => 'Simulasi123!',
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['nik']]);

        // Valid registration using unlinked penduduk NIK 1505000000000006
        // Attempt mass-assignment injection of role/status_akun -> must be ignored
        $res = $this->postJson('/api/v1/auth/register', [
            'nik' => '1505000000000006',
            'nama' => 'Dewi Lestari [DATA SIMULASI]',
            'email' => 'dewi@tanjungbaru.test',
            'no_hp' => '081233334444',
            'password' => 'WargaBaru2026!',
            'password_confirmation' => 'WargaBaru2026!',
            'role' => 'kepala_desa',
            'status_akun' => 'aktif',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', User::ROLE_MASYARAKAT)
            ->assertJsonPath('data.status_akun', User::STATUS_MENUNGGU)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $dewi = User::where('email', 'dewi@tanjungbaru.test')->firstOrFail();
        $this->assertSame(User::ROLE_MASYARAKAT, $dewi->role);
        $this->assertSame(User::STATUS_MENUNGGU, $dewi->status_akun);
        $this->assertNotNull($dewi->masyarakat_id);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->staf->id,
            'tipe' => 'registrasi_warga',
            'referensi_id' => $dewi->id,
        ]);
    }

    public function test_mobile_login_profile_password_role_blocks_and_logout_revocation(): void
    {
        // Login with email for masyarakat
        $wargaLogin = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'warga1@tanjungbaru.test',
            'password' => 'Simulasi123!',
            'device_name' => 'emulator-pixel',
        ]);

        $wargaLogin->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', User::ROLE_MASYARAKAT)
            ->assertJsonMissingPath('data.user.password');

        $token = $wargaLogin->json('data.token');
        $this->assertNotEmpty($token);

        // Login with 16-digit NIK for rt_kadus
        $kadusLogin = $this->postJson('/api/v1/auth/login', [
            'identifier' => '1505000000000001',
            'password' => 'Simulasi123!',
        ]);
        $kadusLogin->assertOk()
            ->assertJsonPath('data.user.role', User::ROLE_RT_KADUS)
            ->assertJsonPath('data.user.wilayah_dusun', 'Dusun I');

        // Block web-only roles (staf_desa & kepala_desa) with 403
        foreach (['staf@tanjungbaru.test', 'kades@tanjungbaru.test'] as $adminEmail) {
            $this->postJson('/api/v1/auth/login', [
                'identifier' => $adminEmail,
                'password' => 'Simulasi123!',
            ])->assertStatus(403)
                ->assertJsonPath('success', false);
        }

        // Block pending (menunggu) & nonaktif accounts with 403
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'wargabaru@tanjungbaru.test',
            'password' => 'Simulasi123!',
        ])->assertStatus(403);

        $this->warga2->update(['status_akun' => User::STATUS_NONAKTIF]);
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'warga2@tanjungbaru.test',
            'password' => 'Simulasi123!',
        ])->assertStatus(403);
        $this->warga2->update(['status_akun' => User::STATUS_AKTIF]);

        // Auth me, profile update, password update
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'warga1@tanjungbaru.test')
            ->assertJsonStructure(['data' => ['user', 'unread_notifications_count']]);

        $this->withToken($token)->putJson('/api/v1/auth/profile', [
            'nama' => 'Budi Santoso Updated [DATA SIMULASI]',
            'no_hp' => '081255556666',
        ])->assertOk()
            ->assertJsonPath('data.nama', 'Budi Santoso Updated [DATA SIMULASI]');

        $this->withToken($token)->putJson('/api/v1/auth/password', [
            'current_password' => 'Simulasi123!',
            'password' => 'BaruMobile2026!',
            'password_confirmation' => 'BaruMobile2026!',
        ])->assertOk();

        $this->assertTrue(Hash::check('BaruMobile2026!', $this->warga1->fresh()->password));

        // Logout revokes token cleanly
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        app('auth')->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_mobile_login_succeeds_for_warga1_and_kadus1_with_android_keyboard_edge_cases(): void
    {
        // 1. Exact Flutter payload for warga1@tanjungbaru.test
        $wargaRes = $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.101'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => 'warga1@tanjungbaru.test',
                'password' => 'Simulasi123!',
                'device_name' => 'android-sid-tanjung-baru',
            ]);

        $wargaRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'warga1@tanjungbaru.test')
            ->assertJsonPath('data.user.role', User::ROLE_MASYARAKAT)
            ->assertJsonPath('data.user.status_akun', User::STATUS_AKTIF);
        $this->assertNotEmpty($wargaRes->json('data.token'));

        // 2. Exact Flutter payload for kadus1@tanjungbaru.test
        $kadusRes = $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.102'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => 'kadus1@tanjungbaru.test',
                'password' => 'Simulasi123!',
                'device_name' => 'android-sid-tanjung-baru',
            ]);

        $kadusRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'kadus1@tanjungbaru.test')
            ->assertJsonPath('data.user.role', User::ROLE_RT_KADUS)
            ->assertJsonPath('data.user.status_akun', User::STATUS_AKTIF);
        $this->assertNotEmpty($kadusRes->json('data.token'));

        // 3. Android keyboard auto-capitalization, trailing space, auto-space after dot, & password trailing space
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.103'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => "  Warga1@TanjungBaru. Test \u{00A0}",
                'password' => 'Simulasi123! ',
                'device_name' => 'android-sid-tanjung-baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'warga1@tanjungbaru.test');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.104'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => "Kadus1@tanjungbaru.test\u{200B} ",
                'password' => "Simulasi123!\n",
                'device_name' => 'android-sid-tanjung-baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'kadus1@tanjungbaru.test');

        // 4. NIK lookup falls back to linked masyarakat.nik even when users.nik is null
        $originalNik = $this->warga1->nik;
        $this->warga1->update(['nik' => null]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.105'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => '1505000000000003',
                'password' => 'Simulasi123!',
                'device_name' => 'android-sid-tanjung-baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'warga1@tanjungbaru.test');

        $this->warga1->update(['nik' => $originalNik]);

        // 5. Wrong password is still cleanly rejected with 401
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.106'])
            ->postJson('/api/v1/auth/login', [
                'identifier' => 'warga1@tanjungbaru.test',
                'password' => 'SalahSandi123!',
            ])
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Email/NIK atau kata sandi tidak sesuai.');
    }

    public function test_public_info_and_apbdes_api_exclude_drafts_and_return_accurate_summary(): void
    {
        $token = $this->issueToken($this->warga1);

        // Create a draft InformasiPublik & draft AnggaranDesa
        $draftInfo = InformasiPublik::create([
            'judul' => '[DATA SIMULASI] Draf Internal Tidak Boleh Tayang',
            'slug' => 'draf-internal-tidak-boleh-tayang',
            'kategori' => 'berita',
            'ringkasan' => 'Draf internal.',
            'konten' => 'Konten rahasia draf.',
            'status' => 'draft',
            'penulis_id' => $this->staf->id,
        ]);

        AnggaranDesa::create([
            'tahun' => 2026,
            'jenis' => 'belanja',
            'bidang' => 'Draf Rahasia',
            'uraian' => 'Pos Draf Tidak Boleh Dihitung',
            'anggaran' => 999999999,
            'realisasi' => 0,
            'status_publikasi' => 'draft',
            'created_by' => $this->staf->id,
            'updated_by' => $this->staf->id,
        ]);

        $this->withToken($token)->getJson('/api/v1/profil-desa')
            ->assertOk()
            ->assertJsonPath('data.nama_desa', 'Desa Tanjung Baru');

        // Published list excludes draft
        $infoRes = $this->withToken($token)->getJson('/api/v1/informasi-publik');
        $infoRes->assertOk()
            ->assertJsonPath('meta.total', 3);

        $slugs = collect($infoRes->json('data'))->pluck('slug')->all();
        $this->assertNotContains($draftInfo->slug, $slugs);

        // Draft slug returns 404
        $this->withToken($token)->getJson('/api/v1/informasi-publik/'.$draftInfo->slug)
            ->assertStatus(404);

        // Published APBDes excludes draft (seeded 2026 belanja: 380M + 590M + 210M = 1,180M; realisasi: 310M + 442.5M + 147M = 899.5M)
        $apbdesRes = $this->withToken($token)->getJson('/api/v1/anggaran-desa?tahun=2026');
        $apbdesRes->assertOk()
            ->assertJsonPath('data.tahun', 2026)
            ->assertJsonPath('data.summary.total_belanja_anggaran', 1180000000)
            ->assertJsonPath('data.summary.total_belanja_realisasi', 899500000)
            ->assertJsonPath('data.summary.persentase_realisasi', 76.2);
    }

    public function test_citizen_letter_submission_repair_pdf_and_strict_ownership_isolation(): void
    {
        Storage::fake('local');

        $warga1Token = $this->issueToken($this->warga1);
        $warga2Token = $this->issueToken($this->warga2);
        $kadus1Token = $this->issueToken($this->kadus1);

        // rt_kadus blocked from citizen letter endpoints (403)
        $this->asBearer($kadus1Token)->getJson('/api/v1/surat')->assertStatus(403);
        $this->asBearer($kadus1Token)->getJson('/api/v1/jenis-surat')->assertStatus(403);

        // Citizen fetches 7 active jenis surat
        $this->asBearer($warga1Token)->getJson('/api/v1/jenis-surat')
            ->assertOk()
            ->assertJsonCount(7, 'data');

        $skd = JenisSurat::where('kode', 'SKD')->firstOrFail();

        // Submit new letter with multipart JPG + PDF
        $submitRes = $this->asBearer($warga1Token)->post('/api/v1/surat', [
            'jenis_surat_id' => $skd->id,
            'keperluan' => '[DATA SIMULASI] Pengajuan surat domisili via Mobile API',
            'data_isian' => json_encode(['alamat_domisili' => 'Dusun I RT 001', 'lama_tinggal' => '4 Tahun']),
            'nama_syarat' => ['Foto KTP', 'Scan KK'],
            'lampiran' => [
                UploadedFile::fake()->image('ktp.jpg', 300, 200),
                UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json']);

        $submitRes->assertStatus(201)
            ->assertJsonPath('data.status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)
            ->assertJsonCount(2, 'data.lampiran');

        $suratId = $submitRes->json('data.id');
        $lampiranId = $submitRes->json('data.lampiran.0.id');
        $surat = PengajuanSurat::with('lampiran')->findOrFail($suratId);

        foreach ($surat->lampiran as $att) {
            Storage::disk('local')->assertExists($att->file_path);
        }

        // Staff returns letter with perlu_perbaikan
        app(SuratService::class)->verifyByStaff(
            surat: $surat,
            staf: $this->staf,
            decision: 'perbaikan',
            catatanStaf: 'Mohon lampirkan ulang foto KTP yang lebih terang.'
        );

        // Citizen submits repair via API -> transitions back to menunggu_verifikasi
        $repairRes = $this->asBearer($warga1Token)->post('/api/v1/surat/'.$surat->id.'/perbaikan', [
            'keperluan' => '[DATA SIMULASI] Pengajuan surat domisili (sudah diperbaiki)',
            'nama_syarat' => ['Foto KTP Perbaikan'],
            'lampiran' => [UploadedFile::fake()->image('ktp-jelas.png', 400, 300)],
        ], ['Accept' => 'application/json']);

        $repairRes->assertOk()
            ->assertJsonPath('data.status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI)
            ->assertJsonCount(3, 'data.lampiran');

        // Approved seeded letter detail returns qr_token, kode_cetak, qr_payload & PDF download
        $approvedSurat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();

        $this->asBearer($warga1Token)->getJson('/api/v1/surat/'.$approvedSurat->id)
            ->assertOk()
            ->assertJsonPath('data.qr_token', $approvedSurat->qr_token)
            ->assertJsonPath('data.kode_cetak', 'TB26A1')
            ->assertJsonPath('data.qr_payload', 'SIDTB:'.$approvedSurat->qr_token)
            ->assertJsonPath('data.pdf_available', true);

        $pdfRes = $this->asBearer($warga1Token)->get('/api/v1/surat/'.$approvedSurat->id.'/pdf', ['Accept' => 'application/json']);
        $pdfRes->assertOk();
        $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());

        // Owner can download own attachment
        $this->asBearer($warga1Token)->get('/api/v1/surat/lampiran/'.$lampiranId, ['Accept' => 'application/json'])
            ->assertOk();

        // Another citizen (warga2) receives 403 on detail, PDF, repair, and attachment
        $this->asBearer($warga2Token)->getJson('/api/v1/surat/'.$approvedSurat->id)->assertStatus(403);
        $this->asBearer($warga2Token)->getJson('/api/v1/surat/'.$approvedSurat->id.'/pdf')->assertStatus(403);
        $this->asBearer($warga2Token)->getJson('/api/v1/surat/lampiran/'.$lampiranId)->assertStatus(403);
    }

    public function test_public_qr_verification_api_returns_masked_identity_and_handles_invalid_codes(): void
    {
        $approvedSurat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();

        $resQr = $this->getJson('/api/v1/verifikasi-dokumen/SIDTB:'.$approvedSurat->qr_token);
        $resQr->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.nomor_surat', $approvedSurat->nomor_surat)
            ->assertJsonPath('data.nik_masked', '1505********0003')
            ->assertJsonPath('data.nama_pemohon_masked', 'B*** S******');

        $this->assertStringNotContainsString('1505000000000003', $resQr->getContent());
        $this->assertStringNotContainsString('Budi Santoso', $resQr->getContent());

        // Also valid via kode_cetak
        $this->getJson('/api/v1/verifikasi-dokumen/tb26a1')
            ->assertOk()
            ->assertJsonPath('data.valid', true);

        // Unknown code returns valid: false cleanly
        $this->getJson('/api/v1/verifikasi-dokumen/TB-TIDAKADA')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.valid', false);
    }

    public function test_complaint_submission_disposition_rt_followup_and_private_photo_acl(): void
    {
        Storage::fake('local');

        $warga1Token = $this->issueToken($this->warga1);
        $warga2Token = $this->issueToken($this->warga2);
        $kadus1Token = $this->issueToken($this->kadus1);
        $kadus2Token = $this->issueToken($this->kadus2);

        // Citizen submits complaint with photo
        $submitRes = $this->asBearer($warga1Token)->post('/api/v1/pengaduan', [
            'kategori' => 'Infrastruktur',
            'judul' => '[DATA SIMULASI] Gorong-gorong Retak Dusun I',
            'deskripsi' => '[DATA SIMULASI] Gorong-gorong di tikungan RT 001 retak dan membahayakan motor.',
            'lokasi' => 'Tikungan Jl. Flamboyan RT 001',
            'foto_bukti' => UploadedFile::fake()->image('gorong-awal.jpg', 400, 300),
        ], ['Accept' => 'application/json']);

        $submitRes->assertStatus(201)
            ->assertJsonPath('data.status', Pengaduan::STATUS_BARU)
            ->assertJsonPath('data.has_foto_awal', true);

        $pengaduan = Pengaduan::findOrFail($submitRes->json('data.id'));
        Storage::disk('local')->assertExists($pengaduan->foto_awal_path);

        // Staff disposes to kadus1
        app(PengaduanService::class)->disposeToRtKadus(
            pengaduan: $pengaduan,
            staf: $this->staf,
            rtKadus: $this->kadus1,
            instruksi: 'Cek titik retakan dan lakukan perbaikan darurat.'
        );

        // kadus1 sees it in /api/v1/rt/pengaduan
        $this->asBearer($kadus1Token)->getJson('/api/v1/rt/pengaduan')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['summary' => ['aktif', 'selesai']]]);

        // kadus2 receives 403 when accessing kadus1's task or photo
        $this->asBearer($kadus2Token)->getJson('/api/v1/rt/pengaduan/'.$pengaduan->id)->assertStatus(403);
        $this->asBearer($kadus2Token)->postJson('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
            'status' => 'diproses',
            'isi_tanggapan' => 'Mencoba akses tugas kadus lain.',
        ])->assertStatus(403);
        $this->asBearer($kadus2Token)->getJson('/api/v1/pengaduan/'.$pengaduan->id.'/foto-bukti')->assertStatus(403);

        // kadus1 marking selesai WITHOUT proof photo fails validation (422)
        $this->asBearer($kadus1Token)->postJson('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
            'status' => 'selesai',
            'isi_tanggapan' => 'Sudah diperbaiki namun lupa foto bukti.',
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['foto_penyelesaian']]);

        // kadus1 submits selesai WITH proof photo -> 200
        $followUpRes = $this->asBearer($kadus1Token)->post('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
            'status' => 'selesai',
            'isi_tanggapan' => 'Gorong-gorong telah dicor dan diperkuat bersama warga RT 001.',
            'foto_penyelesaian' => UploadedFile::fake()->image('gorong-selesai.png', 500, 350),
        ], ['Accept' => 'application/json']);

        $followUpRes->assertOk()
            ->assertJsonPath('data.status', Pengaduan::STATUS_SELESAI);

        $tanggapan = TanggapanPengaduan::where('pengaduan_id', $pengaduan->id)
            ->whereNotNull('foto_penyelesaian_path')
            ->latest('id')
            ->firstOrFail();
        Storage::disk('local')->assertExists($tanggapan->foto_penyelesaian_path);

        // Citizen (warga1) and assigned officer (kadus1) can view detail & private proof photos
        $this->asBearer($warga1Token)->getJson('/api/v1/pengaduan/'.$pengaduan->id)
            ->assertOk()
            ->assertJsonPath('data.status', Pengaduan::STATUS_SELESAI);
        $this->asBearer($warga1Token)->get('/api/v1/pengaduan/'.$pengaduan->id.'/foto-bukti', ['Accept' => 'application/json'])->assertOk();
        $this->asBearer($warga1Token)->get('/api/v1/pengaduan/tanggapan/'.$tanggapan->id.'/foto', ['Accept' => 'application/json'])->assertOk();
        $this->asBearer($kadus1Token)->get('/api/v1/pengaduan/tanggapan/'.$tanggapan->id.'/foto', ['Accept' => 'application/json'])->assertOk();

        // Unrelated citizen (warga2) gets 403 on detail AND private proof photos
        $this->asBearer($warga2Token)->getJson('/api/v1/pengaduan/'.$pengaduan->id)->assertStatus(403);
        $this->asBearer($warga2Token)->getJson('/api/v1/pengaduan/'.$pengaduan->id.'/foto-bukti')->assertStatus(403);
        $this->asBearer($warga2Token)->getJson('/api/v1/pengaduan/tanggapan/'.$tanggapan->id.'/foto')->assertStatus(403);
    }

    public function test_notifications_incremental_polling_and_ownership_protection(): void
    {
        $warga1Token = $this->issueToken($this->warga1);
        $warga2Token = $this->issueToken($this->warga2);

        $notifService = app(NotifikasiService::class);
        $first = $notifService->send($this->warga1->id, 'Notif 1', 'Pesan satu', 'info');
        $second = $notifService->send($this->warga1->id, 'Notif 2', 'Pesan dua', 'info');

        // Incremental polling after_id returns ONLY notifications with id > first->id
        $pollRes = $this->asBearer($warga1Token)->getJson('/api/v1/notifikasi?after_id='.$first->id);
        $pollRes->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $second->id);

        $this->assertGreaterThanOrEqual(2, $pollRes->json('data.unread_count'));

        // Another user (warga2) gets 403 trying to mark warga1's notification read
        $this->asBearer($warga2Token)
            ->patchJson('/api/v1/notifikasi/'.$second->id.'/baca')
            ->assertStatus(403);

        // Owner marks single notification read
        $this->asBearer($warga1Token)
            ->patchJson('/api/v1/notifikasi/'.$second->id.'/baca')
            ->assertOk()
            ->assertJsonPath('data.dibaca', true);

        // Owner marks all notifications read -> unread_count becomes 0
        $this->asBearer($warga1Token)
            ->patchJson('/api/v1/notifikasi/baca-semua')
            ->assertOk();

        $this->asBearer($warga1Token)->getJson('/api/v1/notifikasi')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('phpunit-mobile')->plainTextToken;
    }

    private function asBearer(string $token): static
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }
}
