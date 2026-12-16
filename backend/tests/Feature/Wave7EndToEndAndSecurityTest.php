<?php

namespace Tests\Feature;

use App\Models\InformasiPublik;
use App\Models\JenisSurat;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\Pengaduan;
use App\Models\PengajuanSurat;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Wave7EndToEndAndSecurityTest extends TestCase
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

    /**
     * Bersihkan cache guard & header agar perpindahan aktor lintas Web Session <-> Mobile Bearer
     * pada satu skenario E2E benar-benar terisolasi seperti perangkat terpisah.
     */
    private function resetClientContext(): static
    {
        Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        return $this;
    }

    private function asWeb(User $user): static
    {
        $this->resetClientContext();

        return $this->actingAs($user, 'web');
    }

    private function asMobileToken(string $token): static
    {
        $this->resetClientContext();

        return $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ]);
    }

    /**
     * BB-01: Registrasi warga via Mobile API -> diblokir saat menunggu -> diaktifkan Staf Desa di Web ->
     * login berhasil via API + notifikasi aktivasi & log aktivitas tercatat.
     */
    public function test_bb01_citizen_registration_and_staff_web_activation_end_to_end(): void
    {
        // NIK 1505000000000006 ada di master penduduk (Dewi Lestari [DATA SIMULASI]) dan belum punya akun
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'nik' => '1505000000000006',
            'nama' => 'Dewi Lestari [DATA SIMULASI]',
            'email' => 'dewi.bb01@tanjungbaru.test',
            'no_hp' => '081299000006',
            'password' => 'Simulasi123!',
            'password_confirmation' => 'Simulasi123!',
            // Coba injeksi mass-assignment role & status_akun -> wajib diabaikan
            'role' => 'kepala_desa',
            'status_akun' => 'aktif',
        ]);

        $registerResponse
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', User::ROLE_MASYARAKAT)
            ->assertJsonPath('data.status_akun', User::STATUS_MENUNGGU);

        $citizen = User::where('email', 'dewi.bb01@tanjungbaru.test')->firstOrFail();
        $this->assertSame(User::ROLE_MASYARAKAT, $citizen->role);
        $this->assertSame(User::STATUS_MENUNGGU, $citizen->status_akun);

        // Login mobile sebelum aktivasi wajib ditolak 403
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'dewi.bb01@tanjungbaru.test',
            'password' => 'Simulasi123!',
        ])->assertStatus(403);

        // Staf Desa mengaktifkan akun melalui Web Portal Admin
        $this->asWeb($this->staf)
            ->post(route('admin.penduduk.akun.aktifkan', $citizen))
            ->assertRedirect();

        $citizen->refresh();
        $this->assertSame(User::STATUS_AKTIF, $citizen->status_akun);
        $this->assertNotNull($citizen->masyarakat_id);

        // Citizen kini berhasil login mobile menggunakan 16 digit NIK dan menerima token Sanctum
        $loginResponse = $this->resetClientContext()
            ->postJson('/api/v1/auth/login', [
                'identifier' => '1505000000000006',
                'password' => 'Simulasi123!',
                'device_name' => 'android-bb01',
            ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.status_akun', User::STATUS_AKTIF)
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertNotEmpty((string) $loginResponse->json('data.token'));

        // Pastikan notifikasi aktivasi & log aktivitas tercatat
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $citizen->id,
            'tipe' => 'akun_verifikasi',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'akun.diaktifkan',
            'entitas' => 'verifikasi_akun',
            'entitas_id' => $citizen->id,
        ]);
    }

    /**
     * BB-02: Autentikasi multi-role (Email & NIK), isolasi ketat Web vs Mobile, RBAC 4 peran,
     * serta pencabutan token Sanctum saat logout & penonaktifan akun.
     */
    public function test_bb02_multi_role_auth_rbac_and_token_revocation(): void
    {
        // 1. Mobile login dengan Email & NIK aktif (masyarakat & rt_kadus)
        $wargaLogin = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'warga1@tanjungbaru.test',
            'password' => 'Simulasi123!',
        ])->assertOk();
        $wargaToken = (string) $wargaLogin->json('data.token');

        $kadusLogin = $this->resetClientContext()
            ->postJson('/api/v1/auth/login', [
                'identifier' => '1505000000000001',
                'password' => 'Simulasi123!',
            ])->assertOk();
        $kadusToken = (string) $kadusLogin->json('data.token');

        // 2. Staf & Kepala Desa ditolak di Mobile API login (403)
        $this->resetClientContext()
            ->postJson('/api/v1/auth/login', [
                'identifier' => 'staf@tanjungbaru.test',
                'password' => 'Simulasi123!',
            ])->assertStatus(403);

        $this->resetClientContext()
            ->postJson('/api/v1/auth/login', [
                'identifier' => 'kades@tanjungbaru.test',
                'password' => 'Simulasi123!',
            ])->assertStatus(403);

        // 3. Masyarakat & RT/Kadus ditolak di Web Admin login
        $this->resetClientContext()
            ->post('/login', [
                'email' => 'warga1@tanjungbaru.test',
                'password' => 'Simulasi123!',
            ])->assertSessionHasErrors('email');

        $this->resetClientContext()
            ->post('/login', [
                'email' => 'kadus1@tanjungbaru.test',
                'password' => 'Simulasi123!',
            ])->assertSessionHasErrors('email');

        // 4. Isolasi RBAC Web Admin:
        //    - Staf -> 403 di rute khusus Kades (UC-20 Persetujuan & UC-17 Log Aktivitas)
        //    - Staf -> 200 di Manajemen Pengguna (UC-19), tetapi 403 bila menyentuh akun kepala_desa
        //    - Kades -> 403 di mutasi Staf (UC-12, UC-13, UC-15, UC-16)
        $this->asWeb($this->staf)->get('/admin/persetujuan')->assertForbidden();
        $this->asWeb($this->staf)->get('/admin/log-aktivitas')->assertForbidden();
        $this->asWeb($this->staf)->get('/admin/pengguna')->assertOk();
        $this->asWeb($this->staf)->get('/admin/pengguna/'.$this->kades->id.'/ubah')->assertForbidden();
        $this->asWeb($this->staf)->post('/admin/pengguna/'.$this->kades->id.'/toggle-status')->assertForbidden();

        $this->asWeb($this->kades)->post('/admin/penduduk', [])->assertForbidden();
        $this->asWeb($this->kades)->post('/admin/jenis-surat', [])->assertForbidden();
        $this->asWeb($this->kades)->post('/admin/informasi-publik', [])->assertForbidden();
        $this->asWeb($this->kades)->post('/admin/anggaran', [])->assertForbidden();

        // 5. Logout mencabut token aktif kadus1 dan token tersebut tidak dapat dipakai lagi (401)
        $this->asMobileToken($kadusToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->asMobileToken($kadusToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // 6. Penonaktifan akun warga oleh Staf di Web langsung mencabut token Sanctum milik warga
        $this->asWeb($this->staf)
            ->post(route('admin.penduduk.akun.nonaktifkan', $this->warga1))
            ->assertRedirect();

        $this->assertSame(User::STATUS_NONAKTIF, $this->warga1->fresh()->status_akun);
        $this->assertSame(0, $this->warga1->tokens()->count());

        $this->asMobileToken($wargaToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    /**
     * BB-03: Staf menerbitkan & menyimpan draf Informasi Publik serta APBDes di Web ->
     * Mobile API hanya menampilkan data terbit (draf 404 termasuk sampulnya) & kalkulasi APBDes akurat.
     */
    public function test_bb03_informasi_publik_draft_isolation_and_apbdes_accuracy(): void
    {
        Storage::fake('public');

        // Staf membuat 1 artikel TERBIT dengan sampul & 1 artikel DRAFT dengan sampul
        $this->asWeb($this->staf)
            ->post(route('admin.informasi.store'), [
                'judul' => 'Jadwal Posyandu Dusun I [DATA SIMULASI]',
                'kategori' => 'pengumuman',
                'ringkasan' => 'Pelayanan posyandu balita dan lansia pekan depan.',
                'konten' => 'Kegiatan Posyandu dilaksanakan di Balai Dusun I mulai pukul 08.00 WIB.',
                'status' => 'terbit',
                'gambar' => UploadedFile::fake()->image('terbit.png', 640, 480),
            ])
            ->assertRedirect(route('admin.informasi.index'));

        $this->asWeb($this->staf)
            ->post(route('admin.informasi.store'), [
                'judul' => 'Konsep Internal Rapat Draf [DATA SIMULASI]',
                'kategori' => 'berita',
                'ringkasan' => 'Draf internal belum boleh tayang.',
                'konten' => 'Isi draf internal pemerintah desa yang belum dipublikasikan.',
                'status' => 'draft',
                'gambar' => UploadedFile::fake()->image('draft.png', 640, 480),
            ])
            ->assertRedirect(route('admin.informasi.index'));

        $published = InformasiPublik::where('judul', 'Jadwal Posyandu Dusun I [DATA SIMULASI]')->firstOrFail();
        $draft = InformasiPublik::where('judul', 'Konsep Internal Rapat Draf [DATA SIMULASI]')->firstOrFail();

        // Mobile API hanya menampilkan artikel terbit; slug draft harus 404
        $token = $this->warga1->createToken('bb03')->plainTextToken;
        $listRes = $this->asMobileToken($token)
            ->getJson('/api/v1/informasi-publik?per_page=50')
            ->assertOk();

        $slugs = collect($listRes->json('data'))->pluck('slug')->all();
        $this->assertContains($published->slug, $slugs);
        $this->assertNotContains($draft->slug, $slugs);

        $this->asMobileToken($token)
            ->getJson('/api/v1/informasi-publik/'.$draft->slug)
            ->assertNotFound();

        // Media sampul artikel TERBIT dapat diakses tamu (200); sampul DRAFT wajib 404 untuk tamu (hardening Wave 7)
        $this->resetClientContext()->get(route('media.informasi.cover', $published))->assertOk();
        $this->resetClientContext()->get(route('media.informasi.cover', $draft))->assertNotFound();
        $this->asWeb($this->staf)->get(route('media.informasi.cover', $draft))->assertOk();

        // APBDes: tambahkan pos baru tahun 2027 (terbit & draft) lalu cek kalkulasi persentase di API
        $this->asWeb($this->staf)
            ->post(route('admin.anggaran.store'), [
                'tahun' => 2027,
                'jenis' => 'belanja',
                'bidang' => 'Pelaksanaan Pembangunan Desa',
                'uraian' => 'Pengerasan Jalan Dusun II [DATA SIMULASI]',
                'anggaran' => 200000000,
                'realisasi' => 150000000,
                'status_publikasi' => 'terbit',
            ])
            ->assertRedirect();

        $this->asWeb($this->staf)
            ->post(route('admin.anggaran.store'), [
                'tahun' => 2027,
                'jenis' => 'belanja',
                'bidang' => 'Pemberdayaan Masyarakat',
                'uraian' => 'Pos Draf Belum Tayang [DATA SIMULASI]',
                'anggaran' => 500000000,
                'realisasi' => 0,
                'status_publikasi' => 'draft',
            ])
            ->assertRedirect();

        $this->asMobileToken($token)
            ->getJson('/api/v1/anggaran-desa?tahun=2027')
            ->assertOk()
            ->assertJsonPath('data.tahun', 2027)
            ->assertJsonPath('data.summary.total_belanja_anggaran', 200000000)
            ->assertJsonPath('data.summary.total_belanja_realisasi', 150000000)
            ->assertJsonPath('data.summary.persentase_realisasi', 75)
            ->assertJsonCount(1, 'data.items');
    }

    /**
     * BB-04, BB-05 & BB-06: Siklus penuh Pengajuan Surat (Mobile) -> Perbaikan Staf (Web) ->
     * Kirim Ulang Perbaikan (Mobile) -> Teruskan Staf (Web) -> Pratinjau Draf & Persetujuan Kades (Web) ->
     * Unduh PDF Privat (Mobile) -> Cetak Cepat QR Loket (Web) -> Verifikasi Publik QR & Masking NIK (Web + API).
     */
    public function test_bb04_bb05_bb06_full_letter_lifecycle_fast_print_and_public_qr_verification(): void
    {
        Storage::fake('local');

        $jenis = JenisSurat::where('kode', 'SKD')->firstOrFail();
        $warga1Token = $this->warga1->createToken('bb04-w1')->plainTextToken;
        $warga2Token = $this->warga2->createToken('bb04-w2')->plainTextToken;

        // 1. Warga 1 mengajukan surat dengan lampiran JPG via Mobile API
        $submitRes = $this->asMobileToken($warga1Token)
            ->post('/api/v1/surat', [
                'jenis_surat_id' => $jenis->id,
                'keperluan' => 'Persyaratan administrasi rekening bank [DATA SIMULASI]',
                'nama_syarat' => ['Foto KTP'],
                'lampiran' => [UploadedFile::fake()->image('ktp_warga1.jpg', 800, 500)],
            ]);

        $submitRes->assertStatus(201)->assertJsonPath('data.status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI);
        $suratId = (int) $submitRes->json('data.id');
        $surat = PengajuanSurat::with('lampiran')->findOrFail($suratId);
        $this->assertCount(1, $surat->lampiran);
        Storage::disk('local')->assertExists($surat->lampiran->first()->file_path);

        // 2. Staf meminta perbaikan tanpa catatan harus gagal validasi, lalu berhasil dengan catatan_staf
        $this->asWeb($this->staf)
            ->post(route('admin.surat.verify', $surat), [
                'decision' => 'perbaikan',
                'catatan_staf' => '',
            ])
            ->assertSessionHasErrors('catatan_staf');

        $this->asWeb($this->staf)
            ->post(route('admin.surat.verify', $surat), [
                'decision' => 'perbaikan',
                'catatan_staf' => 'Mohon unggah ulang foto KK yang lebih jelas.',
            ])
            ->assertRedirect(route('admin.surat.show', $surat));

        $this->assertSame(PengajuanSurat::STATUS_PERLU_PERBAIKAN, $surat->fresh()->status);

        // 3. Warga 2 (bukan pemilik) mencoba memperbaiki / melihat surat Warga 1 -> WAJIB 403
        $this->asMobileToken($warga2Token)
            ->post('/api/v1/surat/'.$surat->id.'/perbaikan', [
                'keperluan' => 'Percobaan pembajakan',
            ])
            ->assertStatus(403);

        // 4. Warga 1 mengirim perbaikan berkas via API -> kembali menunggu_verifikasi
        $this->asMobileToken($warga1Token)
            ->post('/api/v1/surat/'.$surat->id.'/perbaikan', [
                'keperluan' => 'Persyaratan administrasi rekening bank (revisi KK jelas) [DATA SIMULASI]',
                'nama_syarat' => ['Foto KK Revisi'],
                'lampiran' => [UploadedFile::fake()->image('kk_revisi.png', 800, 600)],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI);

        // 5. Staf meneruskan surat ke Kepala Desa
        $this->asWeb($this->staf)
            ->post(route('admin.surat.verify', $surat), [
                'decision' => 'teruskan',
                'catatan_staf' => 'Berkas sudah lengkap dan valid.',
            ])
            ->assertRedirect(route('admin.surat.show', $surat));

        $this->assertSame(PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN, $surat->fresh()->status);

        // 6. Kepala Desa membuka pratinjau draf PDF & menyetujui surat
        $this->asWeb($this->kades)
            ->get(route('admin.persetujuan.draft-pdf', $surat))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asWeb($this->kades)
            ->post(route('admin.persetujuan.decide', $surat), [
                'decision' => 'setujui',
                'catatan_kades' => 'Disetujui untuk diterbitkan.',
            ])
            ->assertRedirect();

        $surat->refresh();
        $this->assertSame(PengajuanSurat::STATUS_DISETUJUI, $surat->status);
        $this->assertNotEmpty($surat->nomor_surat);
        $this->assertNotEmpty($surat->qr_token);
        $this->assertNotEmpty($surat->kode_cetak);
        $this->assertNotEmpty($surat->file_pdf_path);
        Storage::disk('local')->assertExists($surat->file_pdf_path);

        // 7. Warga 1 melihat detail (memuat qr_payload portabel tanpa IP lokal) & mengunduh PDF privat
        $detailRes = $this->asMobileToken($warga1Token)
            ->getJson('/api/v1/surat/'.$surat->id)
            ->assertOk()
            ->assertJsonPath('data.qr_payload', 'SIDTB:'.$surat->qr_token)
            ->assertJsonPath('data.kode_cetak', $surat->kode_cetak)
            ->assertJsonPath('data.pdf_available', true);
        $this->assertStringNotContainsString('127.0.0.1', (string) $detailRes->json('data.qr_payload'));
        $this->assertStringNotContainsString('192.168.', (string) $detailRes->json('data.qr_payload'));

        $this->asMobileToken($warga1Token)
            ->get('/api/v1/surat/'.$surat->id.'/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 8. Warga 2 ditolak 403 saat mengunduh PDF & lampiran milik Warga 1
        $this->asMobileToken($warga2Token)
            ->getJson('/api/v1/surat/'.$surat->id.'/pdf')
            ->assertStatus(403);
        $this->asMobileToken($warga2Token)
            ->getJson('/api/v1/surat/lampiran/'.$surat->lampiran()->first()->id)
            ->assertStatus(403);

        // 9. Staf Desa mencari via Cetak Cepat QR (SIDTB:{uuid} & kode_cetak) dan mencetak (dicetak_count++)
        $this->asWeb($this->staf)
            ->get(route('admin.cetak-cepat', ['kode' => 'SIDTB:'.$surat->qr_token]))
            ->assertOk()
            ->assertSee($surat->nomor_surat);

        $this->asWeb($this->staf)
            ->get(route('admin.cetak-cepat', ['kode' => $surat->kode_cetak]))
            ->assertOk()
            ->assertSee($surat->nomor_surat);

        $beforePrint = (int) $surat->dicetak_count;
        $this->asWeb($this->staf)
            ->get(route('admin.surat.pdf', ['surat' => $surat, 'print' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame($beforePrint + 1, (int) $surat->fresh()->dicetak_count);

        // 10. Verifikasi Keaslian Dokumen Publik (Web & API) — NIK wajib termasking, raw NIK tidak boleh bocor
        $rawNik = (string) $this->warga1->nik;
        $apiVerify = $this->resetClientContext()
            ->getJson('/api/v1/verifikasi-dokumen/'.rawurlencode('SIDTB:'.$surat->qr_token))
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.nomor_surat', $surat->nomor_surat);
        $this->assertStringNotContainsString($rawNik, $apiVerify->getContent());
        $this->assertStringContainsString('********', (string) $apiVerify->json('data.nik_masked'));

        $this->resetClientContext()
            ->getJson('/api/v1/verifikasi-dokumen/'.$surat->kode_cetak)
            ->assertOk()
            ->assertJsonPath('data.valid', true);

        $webVerify = $this->resetClientContext()
            ->get(route('verifikasi.public', ['kode' => $surat->kode_cetak]))
            ->assertOk()
            ->assertSee($surat->nomor_surat);
        $this->assertStringNotContainsString($rawNik, $webVerify->getContent());

        // Kode palsu ditolak rapi
        $this->resetClientContext()
            ->getJson('/api/v1/verifikasi-dokumen/TB-ZZZZZZ')
            ->assertOk()
            ->assertJsonPath('data.valid', false);
    }

    /**
     * BB-07 & BB-08: Pengaduan warga (Mobile) -> disposisi Staf ke Kadus 1 (Web) ->
     * Kadus 2 ditolak 403 -> Kadus 1 selesaikan + foto bukti lapangan (Mobile) ->
     * Warga & Web Admin dapat melihat foto sebelum/sesudah sementara warga lain ditolak 403;
     * sekaligus uji jalur penanganan langsung oleh Staf Desa (BB-08).
     */
    public function test_bb07_bb08_complaint_disposition_rt_followup_and_direct_staff_handling(): void
    {
        Storage::fake('local');

        $warga1Token = $this->warga1->createToken('bb07-w1')->plainTextToken;
        $warga2Token = $this->warga2->createToken('bb07-w2')->plainTextToken;
        $kadus1Token = $this->kadus1->createToken('bb07-k1')->plainTextToken;
        $kadus2Token = $this->kadus2->createToken('bb07-k2')->plainTextToken;

        // 1. Warga 1 kirim pengaduan dengan foto kondisi awal
        $submitRes = $this->asMobileToken($warga1Token)
            ->post('/api/v1/pengaduan', [
                'kategori' => 'infrastruktur',
                'judul' => 'Gorong-gorong rusak Dusun I [DATA SIMULASI]',
                'lokasi' => 'Jalan Poros RT 001 Dusun I',
                'rt' => '001',
                'dusun' => 'Dusun I',
                'deskripsi' => 'Saluran gorong-gorong pecah sehingga air meluap ke jalan saat hujan.',
                'foto_bukti' => UploadedFile::fake()->image('sebelum.jpg', 640, 480),
            ]);

        $submitRes->assertStatus(201)->assertJsonPath('data.status', Pengaduan::STATUS_BARU);
        $pengaduan = Pengaduan::findOrFail((int) $submitRes->json('data.id'));
        Storage::disk('local')->assertExists($pengaduan->foto_awal_path);

        // 2. Staf Desa mendisposisikan ke Kadus 1 melalui Web Admin
        $this->asWeb($this->staf)
            ->post(route('admin.pengaduan.disposisi', $pengaduan), [
                'ditugaskan_ke' => $this->kadus1->id,
                'instruksi' => 'Mohon segera survei dan lakukan perbaikan darurat bersama warga.',
            ])
            ->assertRedirect(route('admin.pengaduan.show', $pengaduan));

        $this->assertSame(Pengaduan::STATUS_DIDISPOSISIKAN, $pengaduan->fresh()->status);

        // 3. Kadus 2 (bukan penerima tugas) WAJIB ditolak 403
        $this->asMobileToken($kadus2Token)
            ->getJson('/api/v1/rt/pengaduan/'.$pengaduan->id)
            ->assertStatus(403);

        $this->asMobileToken($kadus2Token)
            ->post('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
                'status' => 'diproses',
                'isi_tanggapan' => 'Percobaan lintas wilayah.',
            ])
            ->assertStatus(403);

        // 4. Kadus 1 mencoba selesai TANPA foto bukti -> WAJIB ditolak 422
        $this->asMobileToken($kadus1Token)
            ->post('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
                'status' => 'selesai',
                'isi_tanggapan' => 'Sudah selesai tanpa foto.',
            ])
            ->assertStatus(422);

        // 5. Kadus 1 menyelesaikan tugas DENGAN foto bukti lapangan
        $this->asMobileToken($kadus1Token)
            ->post('/api/v1/rt/pengaduan/'.$pengaduan->id.'/tindak-lanjut', [
                'status' => 'selesai',
                'isi_tanggapan' => 'Gorong-gorong telah diperbaiki dan aliran air kembali lancar.',
                'foto_penyelesaian' => UploadedFile::fake()->image('sesudah.png', 640, 480),
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Pengaduan::STATUS_SELESAI);

        $tanggapanProof = TanggapanPengaduan::where('pengaduan_id', $pengaduan->id)
            ->whereNotNull('foto_penyelesaian_path')
            ->firstOrFail();
        Storage::disk('local')->assertExists($tanggapanProof->foto_penyelesaian_path);

        // 6. Warga 1 & Web Admin dapat mengakses foto awal & foto bukti; Warga 2 ditolak 403
        $this->asMobileToken($warga1Token)
            ->get('/api/v1/pengaduan/'.$pengaduan->id.'/foto-bukti')
            ->assertOk();
        $this->asMobileToken($warga1Token)
            ->get('/api/v1/pengaduan/tanggapan/'.$tanggapanProof->id.'/foto')
            ->assertOk();

        $this->asWeb($this->staf)
            ->get(route('admin.pengaduan.foto-bukti', $pengaduan))
            ->assertOk();
        $this->asWeb($this->kades)
            ->get(route('admin.pengaduan.tanggapan.foto', $tanggapanProof))
            ->assertOk();

        $this->asMobileToken($warga2Token)
            ->getJson('/api/v1/pengaduan/'.$pengaduan->id)
            ->assertStatus(403);
        $this->asMobileToken($warga2Token)
            ->getJson('/api/v1/pengaduan/'.$pengaduan->id.'/foto-bukti')
            ->assertStatus(403);
        $this->asMobileToken($warga2Token)
            ->getJson('/api/v1/pengaduan/tanggapan/'.$tanggapanProof->id.'/foto')
            ->assertStatus(403);

        // 7. BB-08: Jalur penanganan langsung Staf Desa (tanpa disposisi)
        $directRes = $this->asMobileToken($warga1Token)
            ->post('/api/v1/pengaduan', [
                'kategori' => 'pelayanan',
                'judul' => 'Jadwal loket administrasi [DATA SIMULASI]',
                'lokasi' => 'Kantor Desa Tanjung Baru',
                'deskripsi' => 'Mohon informasi jadwal pelayanan administrasi di hari Jumat.',
            ])
            ->assertStatus(201);
        $directPengaduan = Pengaduan::findOrFail((int) $directRes->json('data.id'));

        $this->asWeb($this->staf)
            ->post(route('admin.pengaduan.tanggapi', $directPengaduan), [
                'status' => 'selesai',
                'pesan' => 'Pelayanan loket desa buka Senin–Jumat pukul 08.00–15.00 WIB.',
            ])
            ->assertRedirect(route('admin.pengaduan.show', $directPengaduan));

        $this->assertSame(Pengaduan::STATUS_SELESAI, $directPengaduan->fresh()->status);
    }

    /**
     * BB-09 & BB-10: Notifikasi incremental polling (`?after_id=`), ownership check 403,
     * Laporan PDF 3 kategori (Staf & Kades), serta Audit Trail (`log_aktivitas`).
     */
    public function test_bb09_bb10_notifications_polling_reports_pdf_and_audit_trail(): void
    {
        $warga1Token = $this->warga1->createToken('bb09-w1')->plainTextToken;
        $warga2Token = $this->warga2->createToken('bb09-w2')->plainTextToken;

        $firstNotif = Notifikasi::create([
            'user_id' => $this->warga1->id,
            'judul' => 'Notifikasi Pertama [DATA SIMULASI]',
            'pesan' => 'Pesan awal untuk uji cursor after_id.',
            'tipe' => 'surat',
            'referensi_tipe' => 'pengajuan_surat',
            'referensi_id' => 1,
        ]);

        $secondNotif = Notifikasi::create([
            'user_id' => $this->warga1->id,
            'judul' => 'Notifikasi Baru [DATA SIMULASI]',
            'pesan' => 'Pesan baru setelah cursor.',
            'tipe' => 'surat',
            'referensi_tipe' => 'pengajuan_surat',
            'referensi_id' => 1,
        ]);

        // Polling incremental hanya mengembalikan notifikasi dengan id > firstNotif->id
        $pollRes = $this->asMobileToken($warga1Token)
            ->getJson('/api/v1/notifikasi?after_id='.$firstNotif->id)
            ->assertOk();

        $ids = collect($pollRes->json('data.items'))->pluck('id')->all();
        $this->assertContains($secondNotif->id, $ids);
        $this->assertNotContains($firstNotif->id, $ids);

        // Warga 2 tidak boleh menandai dibaca notifikasi milik Warga 1 (403)
        $this->asMobileToken($warga2Token)
            ->patchJson('/api/v1/notifikasi/'.$secondNotif->id.'/baca')
            ->assertStatus(403);

        // Warga 1 menandai dibaca berhasil
        $this->asMobileToken($warga1Token)
            ->patchJson('/api/v1/notifikasi/'.$secondNotif->id.'/baca')
            ->assertOk()
            ->assertJsonPath('data.dibaca', true);

        // BB-10: Ekspor 3 kategori Laporan PDF oleh Staf Desa & Kepala Desa
        foreach ([$this->staf, $this->kades] as $actor) {
            $this->asWeb($actor)
                ->get(route('admin.laporan.cetak', ['kategori' => 'surat', 'mode' => 'preview']))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->asWeb($actor)
                ->get(route('admin.laporan.cetak', ['kategori' => 'pengaduan', 'mode' => 'preview']))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->asWeb($actor)
                ->get(route('admin.laporan.cetak', ['kategori' => 'anggaran', 'tahun' => 2026, 'mode' => 'download']))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        // Kepala Desa melihat Audit Trail lengkap yang merekam ekspor laporan
        $this->asWeb($this->kades)
            ->get(route('admin.log-aktivitas.index'))
            ->assertOk()
            ->assertSee('laporan.');

        $this->assertTrue(
            LogAktivitas::where('aksi', 'like', 'laporan.%')->exists(),
            'Audit log untuk ekspor laporan PDF wajib tercatat.'
        );
    }

    /**
     * Audit Keamanan Wave 7:
     * - Penolakan berkas berbahaya (.php, .exe, .html) dan file > 5 MB (422) pada Web & API.
     * - Error hygiene saat APP_DEBUG=false (/api/* selalu JSON, tanpa stack trace / HTML).
     */
    public function test_security_upload_rejection_and_api_error_hygiene(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $warga1Token = $this->warga1->createToken('sec-w1')->plainTextToken;
        $jenis = JenisSurat::where('kode', 'SKD')->firstOrFail();

        // 1. API Surat menolak berkas PHP / EXE / HTML & ukuran > 5 MB
        $phpShell = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $exeFile = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload');
        $oversizedPdf = UploadedFile::fake()->create('terlalu_besar.pdf', 6000, 'application/pdf');

        $this->asMobileToken($warga1Token)
            ->post('/api/v1/surat', [
                'jenis_surat_id' => $jenis->id,
                'keperluan' => 'Uji keamanan lampiran berbahaya',
                'lampiran' => [$phpShell],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->asMobileToken($warga1Token)
            ->post('/api/v1/surat', [
                'jenis_surat_id' => $jenis->id,
                'keperluan' => 'Uji keamanan lampiran exe',
                'lampiran' => [$exeFile],
            ])
            ->assertStatus(422);

        $this->asMobileToken($warga1Token)
            ->post('/api/v1/surat', [
                'jenis_surat_id' => $jenis->id,
                'keperluan' => 'Uji keamanan lampiran melebihi 5 MB',
                'lampiran' => [$oversizedPdf],
            ])
            ->assertStatus(422);

        // 2. API Pengaduan menolak file non-gambar (HTML)
        $htmlFile = UploadedFile::fake()->create('xss.html', 10, 'text/html');
        $this->asMobileToken($warga1Token)
            ->post('/api/v1/pengaduan', [
                'kategori' => 'lainnya',
                'judul' => 'Uji unggah HTML di foto bukti',
                'lokasi' => 'Dusun I',
                'deskripsi' => 'Mencoba mengunggah file HTML sebagai foto bukti pengaduan.',
                'foto_bukti' => $htmlFile,
            ])
            ->assertStatus(422);

        // 3. Web Informasi Publik menolak gambar sampul .php
        $this->asWeb($this->staf)
            ->post(route('admin.informasi.store'), [
                'judul' => 'Uji keamanan upload sampul web',
                'kategori' => 'berita',
                'konten' => 'Konten berita untuk menguji penolakan upload non-gambar.',
                'status' => 'draft',
                'gambar' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('gambar');

        // 4. Error hygiene: endpoint tidak ditemukan pada /api/* saat APP_DEBUG=false selalu JSON tanpa HTML/trace
        config(['app.debug' => false]);
        $notFoundRes = $this->resetClientContext()->get('/api/v1/endpoint-tidak-ada');
        $notFoundRes
            ->assertStatus(404)
            ->assertHeader('content-type', 'application/json')
            ->assertJson([
                'success' => false,
            ]);
        $this->assertStringNotContainsString('<html', strtolower($notFoundRes->getContent()));
        $this->assertStringNotContainsString('stack trace', strtolower($notFoundRes->getContent()));
    }
}
