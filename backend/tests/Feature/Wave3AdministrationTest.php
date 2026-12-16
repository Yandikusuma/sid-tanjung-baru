<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\LampiranSurat;
use App\Models\Masyarakat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Wave3AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private User $kades;
    private User $warga1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();
        $this->warga1 = User::where('email', 'warga1@tanjungbaru.test')->firstOrFail();
    }

    public function test_staf_can_crud_penduduk_with_validation_and_kades_is_read_only(): void
    {
        // Both roles can view index
        $this->actingAs($this->staf)->get('/admin/penduduk')->assertOk()->assertSee('Data Penduduk');
        $this->actingAs($this->kades)->get('/admin/penduduk')->assertOk()->assertSee('Mode Lihat Saja');

        // Kades gets 403 on mutating penduduk routes
        $this->actingAs($this->kades)->get('/admin/penduduk/tambah')->assertStatus(403);
        $this->actingAs($this->kades)->post('/admin/penduduk', [])->assertStatus(403);

        // Staf creates valid penduduk
        $payload = [
            'nik' => '1505000000000099',
            'no_kk' => '1505990000000099',
            'nama_lengkap' => 'Joko Susilo [DATA SIMULASI]',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Muaro Jambi',
            'tanggal_lahir' => '1990-06-15',
            'agama' => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Petani',
            'pendidikan' => 'SMA/Sederajat',
            'alamat' => '[DATA SIMULASI] Jl. Melati RT 002 Dusun I',
            'rt' => '002',
            'rw' => '001',
            'dusun' => 'Dusun I',
            'status_penduduk' => 'aktif',
        ];

        $this->actingAs($this->staf)->post('/admin/penduduk', $payload)
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_success');

        $created = Masyarakat::where('nik', '1505000000000099')->firstOrFail();
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->staf->id,
            'aksi' => 'penduduk.ditambahkan',
            'entitas' => 'masyarakat',
            'entitas_id' => $created->id,
        ]);

        // Duplicate NIK rejected
        $this->actingAs($this->staf)->from('/admin/penduduk/tambah')->post('/admin/penduduk', $payload)
            ->assertRedirect('/admin/penduduk/tambah')
            ->assertSessionHasErrors('nik');

        // Update works
        $payload['pekerjaan'] = 'Wiraswasta';
        $this->actingAs($this->staf)->put('/admin/penduduk/'.$created->id, $payload)
            ->assertRedirect(route('admin.penduduk.index'));
        $this->assertSame('Wiraswasta', $created->fresh()->pekerjaan);

        // Deletion blocked if linked to pengajuan_surat
        $linkedPenduduk = Masyarakat::where('nik', '1505000000000003')->firstOrFail();
        $this->actingAs($this->staf)->delete('/admin/penduduk/'.$linkedPenduduk->id)
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_error');
        $this->assertDatabaseHas('masyarakat', ['id' => $linkedPenduduk->id]);

        // Deletion succeeds when unlinked
        $this->actingAs($this->staf)->delete('/admin/penduduk/'.$created->id)
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('masyarakat', ['id' => $created->id]);
    }

    public function test_staf_can_browse_search_filter_paginate_and_validate_data_penduduk_page(): void
    {
        // Compatibility alias Penduduk must point to masyarakat table identically
        $this->assertSame(Masyarakat::count(), Penduduk::count());

        // Seed additional synthetic rows so pagination (> 10 rows) and dusun filtering are exercised
        for ($i = 1; $i <= 8; $i++) {
            $suffix = str_pad((string) (20 + $i), 2, '0', STR_PAD_LEFT);
            Masyarakat::create([
                'nik' => '15050000000000'.$suffix,
                'no_kk' => '15058800000000'.$suffix,
                'nama_lengkap' => sprintf('Zaki Uji Paginasi %02d [DATA SIMULASI]', $i),
                'jenis_kelamin' => $i % 2 === 0 ? 'P' : 'L',
                'tempat_lahir' => 'Muaro Jambi',
                'tanggal_lahir' => '1992-05-10',
                'agama' => 'Islam',
                'status_perkawinan' => 'Kawin',
                'pekerjaan' => 'Petani',
                'pendidikan' => 'SMA/Sederajat',
                'alamat' => '[DATA SIMULASI] Jl. Sawit Indah No. '.$i,
                'rt' => '005',
                'rw' => '002',
                'dusun' => $i <= 3 ? 'Dusun III' : 'Dusun II',
                'status_penduduk' => 'aktif',
            ]);
        }

        $this->assertSame(14, Masyarakat::count());
        $this->assertSame(14, Penduduk::count());

        // 1. Default index page renders KPI and table cleanly
        $this->actingAs($this->staf)
            ->get('/admin/penduduk')
            ->assertOk()
            ->assertSee('Data Penduduk')
            ->assertSee('Total Penduduk');

        // 2. Search query matches by nama_lengkap and excludes unrelated records
        $this->actingAs($this->staf)
            ->get('/admin/penduduk?tab=penduduk&q='.urlencode('Zaki Uji Paginasi 01'))
            ->assertOk()
            ->assertSee('Zaki Uji Paginasi 01 [DATA SIMULASI]')
            ->assertSee('1505000000000021')
            ->assertDontSee('Zaki Uji Paginasi 08 [DATA SIMULASI]');

        // 3. Filter by dusun returns matching residents only
        $this->actingAs($this->staf)
            ->get('/admin/penduduk?tab=penduduk&dusun='.urlencode('Dusun III'))
            ->assertOk()
            ->assertSee('Zaki Uji Paginasi 01 [DATA SIMULASI]')
            ->assertSee('Zaki Uji Paginasi 03 [DATA SIMULASI]')
            ->assertDontSee('Zaki Uji Paginasi 08 [DATA SIMULASI]');

        // 4. Pagination page 2 renders remaining records cleanly
        $this->actingAs($this->staf)
            ->get('/admin/penduduk?tab=penduduk&page_penduduk=2')
            ->assertOk()
            ->assertSee('Zaki Uji Paginasi 08 [DATA SIMULASI]');

        // 5. Verification tab search works cleanly against users + masyarakat lookup
        $this->actingAs($this->staf)
            ->get('/admin/penduduk?tab=verifikasi&q=wargabaru')
            ->assertOk()
            ->assertSee('wargabaru@tanjungbaru.test');

        // 6. Create form renders and rejects invalid & duplicate payloads against table `masyarakat`
        $this->actingAs($this->staf)
            ->get('/admin/penduduk/tambah')
            ->assertOk()
            ->assertSee('Formulir Data Penduduk Baru');

        $this->actingAs($this->staf)
            ->from('/admin/penduduk/tambah')
            ->post('/admin/penduduk', [
                'nik' => '12345',
                'no_kk' => 'abc',
                'nama_lengkap' => 'AB',
                'jenis_kelamin' => 'X',
                'status_penduduk' => 'invalid',
            ])
            ->assertRedirect('/admin/penduduk/tambah')
            ->assertSessionHasErrors([
                'nik',
                'no_kk',
                'nama_lengkap',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'agama',
                'status_perkawinan',
                'alamat',
                'rt',
                'dusun',
                'status_penduduk',
            ]);

        // Duplicate NIK validation checks `masyarakat` table cleanly
        $existing = Masyarakat::where('nik', '1505000000000003')->firstOrFail();
        $this->actingAs($this->staf)
            ->from('/admin/penduduk/tambah')
            ->post('/admin/penduduk', [
                'nik' => $existing->nik,
                'no_kk' => '1505990000000088',
                'nama_lengkap' => 'Duplikat NIK Uji [DATA SIMULASI]',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Muaro Jambi',
                'tanggal_lahir' => '1991-01-01',
                'agama' => 'Islam',
                'status_perkawinan' => 'Kawin',
                'alamat' => '[DATA SIMULASI] Jl. Uji Duplikat',
                'rt' => '001',
                'rw' => '001',
                'dusun' => 'Dusun I',
                'status_penduduk' => 'aktif',
            ])
            ->assertRedirect('/admin/penduduk/tambah')
            ->assertSessionHasErrors('nik');

        // Edit form renders & updating existing record with its own NIK passes Rule::unique()->ignore()
        $this->actingAs($this->staf)
            ->get('/admin/penduduk/'.$existing->id.'/ubah')
            ->assertOk()
            ->assertSee($existing->nik);

        $this->actingAs($this->staf)
            ->put('/admin/penduduk/'.$existing->id, [
                'nik' => $existing->nik,
                'no_kk' => $existing->no_kk,
                'nama_lengkap' => $existing->nama_lengkap,
                'jenis_kelamin' => $existing->jenis_kelamin,
                'tempat_lahir' => $existing->tempat_lahir,
                'tanggal_lahir' => $existing->tanggal_lahir->format('Y-m-d'),
                'agama' => $existing->agama,
                'status_perkawinan' => $existing->status_perkawinan,
                'pekerjaan' => 'Petani Sawit Mandiri',
                'pendidikan' => $existing->pendidikan,
                'alamat' => $existing->alamat,
                'rt' => $existing->rt,
                'rw' => $existing->rw,
                'dusun' => $existing->dusun,
                'status_penduduk' => $existing->status_penduduk,
            ])
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_success');

        $this->assertSame('Petani Sawit Mandiri', $existing->fresh()->pekerjaan);
    }

    public function test_staf_can_activate_and_deactivate_citizen_account_with_notification_and_audit(): void
    {
        $pendingCitizen = User::where('email', 'wargabaru@tanjungbaru.test')->firstOrFail();
        $pendingCitizen->update(['masyarakat_id' => null]);

        // Kades forbidden from activating accounts
        $this->actingAs($this->kades)
            ->post('/admin/penduduk/akun/'.$pendingCitizen->id.'/aktifkan')
            ->assertStatus(403);

        // Staf activates citizen -> auto-links by NIK to master penduduk
        $this->actingAs($this->staf)
            ->post('/admin/penduduk/akun/'.$pendingCitizen->id.'/aktifkan')
            ->assertRedirect(route('admin.penduduk.index', ['tab' => 'verifikasi']))
            ->assertSessionHas('toast_success');

        $pendingCitizen->refresh();
        $this->assertSame(User::STATUS_AKTIF, $pendingCitizen->status_akun);
        $this->assertNotNull($pendingCitizen->masyarakat_id);
        $this->assertSame('1505000000000005', $pendingCitizen->masyarakat->nik);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $pendingCitizen->id,
            'tipe' => 'akun_verifikasi',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->staf->id,
            'aksi' => 'akun.diaktifkan',
            'entitas' => 'verifikasi_akun',
            'entitas_id' => $pendingCitizen->id,
        ]);

        // Staf deactivates citizen
        $this->actingAs($this->staf)
            ->post('/admin/penduduk/akun/'.$pendingCitizen->id.'/nonaktifkan')
            ->assertRedirect(route('admin.penduduk.index', ['tab' => 'verifikasi']))
            ->assertSessionHas('toast_success');

        $this->assertSame(User::STATUS_NONAKTIF, $pendingCitizen->fresh()->status_akun);
    }

    public function test_staf_can_crud_jenis_surat_with_reference_protection_and_kades_read_only(): void
    {
        $this->actingAs($this->staf)->get('/admin/jenis-surat')->assertOk()->assertSee('SKD');
        $this->actingAs($this->kades)->get('/admin/jenis-surat')->assertOk()->assertSee('Mode Lihat Saja');
        $this->actingAs($this->kades)->post('/admin/jenis-surat', [])->assertStatus(403);

        // Create new dynamic letter type
        $this->actingAs($this->staf)->post('/admin/jenis-surat', [
            'kode' => 'SKP',
            'nama' => 'Surat Keterangan Pindah [DATA SIMULASI]',
            'deskripsi' => 'Surat pengantar pindah domisili antar desa/kecamatan.',
            'format_nomor' => '475/{urutan}/SKP/TB/{bulan_romawi}/{tahun}',
            'persyaratan' => "Foto/Scan KTP\nFoto/Scan KK\nSurat Pengantar RT",
            'template_pdf' => 'pdf.surat-resmi',
            'estimasi_hari' => 3,
            'aktif' => '1',
        ])->assertRedirect(route('admin.jenis-surat.index'))
            ->assertSessionHas('toast_success');

        $skp = JenisSurat::where('kode', 'SKP')->firstOrFail();
        $this->assertCount(3, $skp->syarat_lampiran);
        $this->assertSame(3, $skp->estimasi_hari);

        // Deletion blocked for referenced SKD
        $skd = JenisSurat::where('kode', 'SKD')->firstOrFail();
        $this->actingAs($this->staf)->delete('/admin/jenis-surat/'.$skd->id)
            ->assertRedirect(route('admin.jenis-surat.index'))
            ->assertSessionHas('toast_error');
        $this->assertDatabaseHas('jenis_surat', ['id' => $skd->id]);

        // Deletion succeeds for unreferenced SKP
        $this->actingAs($this->staf)->delete('/admin/jenis-surat/'.$skp->id)
            ->assertRedirect(route('admin.jenis-surat.index'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('jenis_surat', ['id' => $skp->id]);
    }

    public function test_full_letter_lifecycle_staff_verification_and_kades_approval_with_pdf_and_qr(): void
    {
        Storage::fake('local');

        $skd = JenisSurat::where('kode', 'SKD')->firstOrFail();
        $masyarakat = Masyarakat::where('nik', '1505000000000003')->firstOrFail();

        // Create two fresh menunggu_verifikasi letters for testing both branches
        $suratPerbaikan = PengajuanSurat::create([
            'kode_pengajuan' => 'REQ-2026-9001',
            'user_id' => $this->warga1->id,
            'masyarakat_id' => $masyarakat->id,
            'jenis_surat_id' => $skd->id,
            'keperluan' => '[DATA SIMULASI] Uji pengembalian perbaikan berkas',
            'data_isian' => ['alamat_domisili' => 'Dusun I RT 001'],
            'status' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $suratDisetujui = PengajuanSurat::create([
            'kode_pengajuan' => 'REQ-2026-9002',
            'user_id' => $this->warga1->id,
            'masyarakat_id' => $masyarakat->id,
            'jenis_surat_id' => $skd->id,
            'keperluan' => '[DATA SIMULASI] Uji persetujuan hingga terbit PDF resmi',
            'data_isian' => ['alamat_domisili' => 'Dusun I RT 001', 'lama_tinggal' => '6 Tahun'],
            'status' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $suratDitolak = PengajuanSurat::create([
            'kode_pengajuan' => 'REQ-2026-9003',
            'user_id' => $this->warga1->id,
            'masyarakat_id' => $masyarakat->id,
            'jenis_surat_id' => $skd->id,
            'keperluan' => '[DATA SIMULASI] Uji penolakan Kepala Desa',
            'data_isian' => ['alamat_domisili' => 'Dusun I RT 001'],
            'status' => PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN,
            'diverifikasi_oleh' => $this->staf->id,
            'diverifikasi_at' => now(),
        ]);

        // 1. Staff returning without catatan_staf fails validation
        $this->actingAs($this->staf)
            ->from('/admin/surat/'.$suratPerbaikan->id)
            ->post('/admin/surat/'.$suratPerbaikan->id.'/verifikasi', [
                'decision' => 'perbaikan',
                'catatan_staf' => '',
            ])
            ->assertRedirect('/admin/surat/'.$suratPerbaikan->id)
            ->assertSessionHasErrors('catatan_staf');

        // 2. Staff returning with catatan_staf succeeds & notifies citizen
        $this->actingAs($this->staf)
            ->post('/admin/surat/'.$suratPerbaikan->id.'/verifikasi', [
                'decision' => 'perbaikan',
                'catatan_staf' => 'Scan KTP buram, mohon unggah ulang.',
            ])
            ->assertRedirect(route('admin.surat.show', $suratPerbaikan))
            ->assertSessionHas('toast_success');

        $this->assertSame(PengajuanSurat::STATUS_PERLU_PERBAIKAN, $suratPerbaikan->fresh()->status);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->warga1->id,
            'tipe' => 'surat_perlu_perbaikan',
            'referensi_id' => $suratPerbaikan->id,
        ]);

        // 3. Staff forwards second letter to Kepala Desa
        $this->actingAs($this->staf)
            ->post('/admin/surat/'.$suratDisetujui->id.'/verifikasi', [
                'decision' => 'teruskan',
                'catatan_staf' => 'Berkas telah dicek lengkap.',
            ])
            ->assertRedirect(route('admin.surat.show', $suratDisetujui))
            ->assertSessionHas('toast_success');

        $this->assertSame(PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN, $suratDisetujui->fresh()->status);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->kades->id,
            'tipe' => 'surat_menunggu_persetujuan',
            'referensi_id' => $suratDisetujui->id,
        ]);

        // 4. Staf receives 403 on Kades approval endpoints
        $this->actingAs($this->staf)->get('/admin/persetujuan/'.$suratDisetujui->id)->assertStatus(403);
        $this->actingAs($this->staf)->post('/admin/persetujuan/'.$suratDisetujui->id.'/keputusan', [
            'decision' => 'setujui',
        ])->assertStatus(403);

        // 5. Kades views draft PDF preview
        $draftResponse = $this->actingAs($this->kades)
            ->get('/admin/persetujuan/'.$suratDisetujui->id.'/draf-pdf');
        $draftResponse->assertOk();
        $this->assertSame('application/pdf', $draftResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $draftResponse->getContent());

        // 6. Kades reject requires catatan_kades
        $this->actingAs($this->kades)
            ->from('/admin/persetujuan/'.$suratDitolak->id)
            ->post('/admin/persetujuan/'.$suratDitolak->id.'/keputusan', [
                'decision' => 'tolak',
                'catatan_kades' => '',
            ])
            ->assertRedirect('/admin/persetujuan/'.$suratDitolak->id)
            ->assertSessionHasErrors('catatan_kades');

        // Valid rejection
        $this->actingAs($this->kades)
            ->post('/admin/persetujuan/'.$suratDitolak->id.'/keputusan', [
                'decision' => 'tolak',
                'catatan_kades' => 'Keperluan tidak sesuai kewenangan desa.',
            ])
            ->assertRedirect(route('admin.persetujuan.show', $suratDitolak))
            ->assertSessionHas('toast_success');
        $this->assertSame(PengajuanSurat::STATUS_DITOLAK, $suratDitolak->fresh()->status);

        // 7. Kades approves letter -> generates nomor_surat, qr_token UUID, kode_cetak TB-XXXXXX, private PDF
        $this->actingAs($this->kades)
            ->post('/admin/persetujuan/'.$suratDisetujui->id.'/keputusan', [
                'decision' => 'setujui',
            ])
            ->assertRedirect(route('admin.persetujuan.show', $suratDisetujui))
            ->assertSessionHas('toast_success');

        $suratDisetujui->refresh();
        $this->assertSame(PengajuanSurat::STATUS_DISETUJUI, $suratDisetujui->status);
        $this->assertNotEmpty($suratDisetujui->nomor_surat);
        $this->assertTrue(Str::isUuid($suratDisetujui->qr_token));
        $this->assertMatchesRegularExpression('/^TB-[A-Z0-9]{6}$/', (string) $suratDisetujui->kode_cetak);
        $this->assertSame('surat_pdf/REQ-2026-9002.pdf', $suratDisetujui->file_pdf_path);

        Storage::disk('local')->assertExists('surat_pdf/REQ-2026-9002.pdf');
        $storedPdf = Storage::disk('local')->get('surat_pdf/REQ-2026-9002.pdf');
        $this->assertStringStartsWith('%PDF-', (string) $storedPdf);
        $this->assertGreaterThan(1000, strlen((string) $storedPdf));

        $this->assertDatabaseHas('riwayat_status_surat', [
            'pengajuan_surat_id' => $suratDisetujui->id,
            'status_baru' => PengajuanSurat::STATUS_DISETUJUI,
            'aktor_id' => $this->kades->id,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->warga1->id,
            'tipe' => 'surat_disetujui',
            'referensi_id' => $suratDisetujui->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->kades->id,
            'aksi' => 'surat.disetujui',
            'entitas' => 'persetujuan_surat',
            'entitas_id' => $suratDisetujui->id,
        ]);
    }

    public function test_private_pdf_and_attachment_routes_enforce_auth_and_stream_files(): void
    {
        Storage::fake('local');

        $surat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();

        Storage::disk('local')->put('lampiran_surat/ktp-simulasi.pdf', '%PDF-1.4 dummy-ktp-content');
        $lampiran = LampiranSurat::create([
            'pengajuan_surat_id' => $surat->id,
            'nama_syarat' => 'Foto/Scan KTP Pemohon',
            'nama_file_asli' => 'ktp-simulasi.pdf',
            'file_path' => 'lampiran_surat/ktp-simulasi.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 26,
            'uploaded_by' => $this->warga1->id,
        ]);

        // Unauthenticated guests redirected to login
        $this->get('/admin/surat/'.$surat->id.'/pdf')->assertRedirect(route('login'));
        $this->get('/admin/surat/lampiran/'.$lampiran->id)->assertRedirect(route('login'));

        // Authorized Staf Desa streams official PDF (lazily generated for seeded approved letter)
        $pdfResponse = $this->actingAs($this->staf)->get('/admin/surat/'.$surat->id.'/pdf?print=1');
        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->streamedContent());
        $this->assertSame(2, $surat->fresh()->dicetak_count);

        // Authorized Kepala Desa streams private attachment
        $attResponse = $this->actingAs($this->kades)->get('/admin/surat/lampiran/'.$lampiran->id);
        $attResponse->assertOk();
        $this->assertSame('application/pdf', $attResponse->headers->get('Content-Type'));
        $this->assertSame('%PDF-1.4 dummy-ktp-content', $attResponse->streamedContent());
    }

    public function test_fast_print_qr_counter_finds_letter_by_qr_payload_and_kode_cetak(): void
    {
        $surat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();

        // Lookup by SIDTB:{qr_token}
        $this->actingAs($this->staf)
            ->get('/admin/surat/cetak-qr?kode='.urlencode('SIDTB:'.$surat->qr_token))
            ->assertOk()
            ->assertSee('Dokumen Valid & Siap Cetak')
            ->assertSee($surat->nomor_surat);

        // Lookup by 6-char kode_cetak (case-insensitive)
        $this->actingAs($this->staf)
            ->get('/admin/surat/cetak-qr?kode=tb26a1')
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee('Buka &amp; Cetak PDF Resmi', false);

        // Unknown code handled cleanly
        $this->actingAs($this->staf)
            ->get('/admin/surat/cetak-qr?kode=TB-ZZZZZZ')
            ->assertOk()
            ->assertSee('Dokumen Tidak Ditemukan atau Belum Disetujui');
    }

    public function test_public_verification_validates_approved_letter_with_masked_privacy_and_rejects_fake_codes(): void
    {
        $surat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();

        // Valid via SIDTB:{qr_token}
        $validByQr = $this->get('/verifikasi?kode='.urlencode('SIDTB:'.$surat->qr_token));
        $validByQr->assertOk()
            ->assertSee('Dokumen Sah &amp; Terdaftar', false)
            ->assertSee($surat->nomor_surat)
            ->assertSee('1505********0003')
            ->assertSee('B*** S******')
            ->assertDontSee('1505000000000003')
            ->assertDontSee('Budi Santoso');

        // Zero external CDN check
        $this->assertStringNotContainsString('fonts.googleapis.com', $validByQr->getContent());
        $this->assertStringNotContainsString('fonts.bunny.net', $validByQr->getContent());

        // Valid via kode_cetak
        $this->get('/verifikasi?kode='.$surat->kode_cetak)
            ->assertOk()
            ->assertSee('Dokumen Sah &amp; Terdaftar', false)
            ->assertSee('1505********0003');

        // Fake code rejected
        $this->get('/verifikasi?kode=TB-FAKE99')
            ->assertOk()
            ->assertSee('Dokumen Tidak Terdaftar / Tidak Valid');
    }
}
