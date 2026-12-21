<?php

namespace Tests\Feature;

use App\Models\InformasiPublik;
use App\Models\JenisSurat;
use App\Models\Masyarakat;
use App\Models\PengajuanSurat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EktpAndUseCase27AlignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();
    }

    public function test_masyarakat_and_pengajuan_surat_have_ektp_and_quick_print_audit_columns(): void
    {
        $this->assertTrue(Schema::hasTable('masyarakat'));
        $this->assertTrue(Schema::hasColumns('masyarakat', [
            'nik',
            'no_kk',
            'nama_lengkap',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'status_perkawinan',
            'pekerjaan',
            'kewarganegaraan',
            'pendidikan',
            'alamat',
            'rt',
            'rw',
            'kel_desa',
            'dusun',
            'status_penduduk',
        ]));

        $this->assertTrue(Schema::hasColumns('pengajuan_surat', [
            'dicetak_count',
            'dicetak_pada',
            'dicetak_oleh',
            'jumlah_cetak',
        ]));

        $seeded = Masyarakat::where('nik', '1505000000000003')->firstOrFail();
        $this->assertSame('Tanjung Baru', $seeded->kel_desa);
        $this->assertSame('WNI', $seeded->kewarganegaraan);
    }

    public function test_data_penduduk_forms_and_detail_follow_ektp_order_and_save_kel_desa_and_kewarganegaraan(): void
    {
        $payload = [
            'nik' => '1505000000000077',
            'no_kk' => '1505990000000077',
            'nama_lengkap' => 'Rizky Pratama [DATA SIMULASI]',
            'tempat_lahir' => 'Muaro Jambi',
            'tanggal_lahir' => '1994-08-17',
            'jenis_kelamin' => 'L',
            'alamat' => '[DATA SIMULASI] Jl. Lintas Bahar KM 4',
            'rt' => '004',
            'rw' => '002',
            'kel_desa' => 'Tanjung Baru',
            'agama' => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Wiraswasta',
            'kewarganegaraan' => 'WNI',
            'dusun' => 'Dusun II',
            'pendidikan' => 'S1',
            'status_penduduk' => 'aktif',
        ];

        // Invalid kewarganegaraan rejected
        $this->actingAs($this->staf)
            ->from('/admin/penduduk/tambah')
            ->post('/admin/penduduk', array_merge($payload, ['kewarganegaraan' => 'ASING']))
            ->assertRedirect('/admin/penduduk/tambah')
            ->assertSessionHasErrors('kewarganegaraan');

        // Valid create saves kel_desa & kewarganegaraan
        $this->actingAs($this->staf)
            ->post('/admin/penduduk', $payload)
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_success');

        $record = Masyarakat::where('nik', '1505000000000077')->firstOrFail();
        $this->assertSame('Tanjung Baru', $record->kel_desa);
        $this->assertSame('WNI', $record->kewarganegaraan);

        // Update kel_desa & kewarganegaraan (WNA)
        $this->actingAs($this->staf)
            ->put('/admin/penduduk/'.$record->id, array_merge($payload, [
                'kel_desa' => 'Tanjung Baru Utara',
                'kewarganegaraan' => 'WNA',
            ]))
            ->assertRedirect(route('admin.penduduk.index'))
            ->assertSessionHas('toast_success');

        $record->refresh();
        $this->assertSame('Tanjung Baru Utara', $record->kel_desa);
        $this->assertSame('WNA', $record->kewarganegaraan);

        // Verify edit page (/admin/penduduk/{id}/ubah) renders 'Nama' label (not 'Nama Lengkap') and strict e-KTP order
        $editPage = $this->actingAs($this->staf)->get('/admin/penduduk/'.$record->id.'/ubah');
        $editPage->assertOk()
            ->assertSee('name="nama_lengkap"', false)
            ->assertSee('Identitas Sesuai e-KTP')
            ->assertSee('Data Administrasi Desa')
            ->assertSee('Tanjung Baru Utara')
            ->assertSeeInOrder([
                'NIK',
                'Nama',
                'Tempat Lahir',
                'Tanggal Lahir',
                'Jenis Kelamin',
                'Alamat',
                'RT',
                'RW (Opsional)',
                'Kel/Desa',
                'Agama',
                'Status Perkawinan',
                'Pekerjaan',
                'Kewarganegaraan',
                'Data Administrasi Desa',
                'No. KK',
                'Dusun',
                'Pendidikan Terakhir',
                'Status Penduduk',
            ]);

        // Verify detail page (/admin/penduduk/{id}) follows the exact same e-KTP order
        $detailPage = $this->actingAs($this->staf)->get('/admin/penduduk/'.$record->id);
        $detailPage->assertOk()
            ->assertSee('Tanjung Baru Utara')
            ->assertSee('WNA')
            ->assertSeeInOrder([
                'NIK',
                'Nama',
                'Tempat Lahir',
                'Tanggal Lahir',
                'Jenis Kelamin',
                'Alamat',
                'RT',
                'RW (Opsional)',
                'Kel/Desa',
                'Agama',
                'Status Perkawinan',
                'Pekerjaan',
                'Kewarganegaraan',
                'Data Administrasi Desa',
                'No. KK',
                'Dusun',
                'Pendidikan Terakhir',
                'Status Penduduk',
            ]);
    }

    public function test_kepala_desa_has_read_only_access_to_uc21_through_uc25_and_is_blocked_from_mutations(): void
    {
        $penduduk = Masyarakat::where('nik', '1505000000000003')->firstOrFail();
        $jenisSurat = JenisSurat::where('kode', 'SKD')->firstOrFail();
        $informasi = InformasiPublik::firstOrFail();
        $surat = PengajuanSurat::firstOrFail();

        // UC-21: Melihat Data Penduduk & Akun (list, filter, detail)
        $this->actingAs($this->kades)
            ->get('/admin/penduduk')
            ->assertOk()
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee('Hasil Verifikasi Surat')
            ->assertSee('Hasil Cetak Cepat QR')
            ->assertDontSee('Tambah Penduduk');

        $this->actingAs($this->kades)
            ->get('/admin/penduduk/'.$penduduk->id)
            ->assertOk()
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee($penduduk->nik)
            ->assertSee('Status Akun Layanan Mobile')
            ->assertDontSee('Ubah Data Penduduk');

        // UC-22: Melihat Master Jenis Surat
        $this->actingAs($this->kades)
            ->get('/admin/jenis-surat')
            ->assertOk()
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee($jenisSurat->kode)
            ->assertDontSee('Tambah Jenis Surat');

        // UC-23: Melihat Hasil Verifikasi Surat
        $this->actingAs($this->kades)
            ->get('/admin/surat/hasil-verifikasi')
            ->assertOk()
            ->assertSee('Hasil Verifikasi Surat')
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee('REQ-2026-0001')
            ->assertSee($this->staf->nama);

        // UC-24: Melihat Hasil Cetak Cepat QR
        $this->actingAs($this->kades)
            ->get('/admin/surat/hasil-cetak-qr')
            ->assertOk()
            ->assertSee('Hasil Cetak Cepat QR')
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee('REQ-2026-0001')
            ->assertSee('TB26A1');

        // UC-25: Melihat Informasi Publik Desa (Berita/Pengumuman/Kegiatan + Detail + Profil Desa)
        $this->actingAs($this->kades)
            ->get('/admin/informasi-publik')
            ->assertOk()
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee($informasi->judul)
            ->assertDontSee('Tambah Informasi');

        $this->actingAs($this->kades)
            ->get('/admin/informasi-publik?tab=profil')
            ->assertOk()
            ->assertSee('Profil Resmi Pemerintah Desa Tanjung Baru')
            ->assertDontSee('Simpan Profil Desa');

        $this->actingAs($this->kades)
            ->get('/admin/informasi-publik/'.$informasi->id)
            ->assertOk()
            ->assertSee('Mode Lihat Saja (Kepala Desa)')
            ->assertSee($informasi->judul)
            ->assertDontSee('Ubah Konten');

        // Enforce 403 Forbidden on unauthorized mutations / Staf-only operational endpoints
        $this->actingAs($this->kades)->get('/admin/penduduk/tambah')->assertForbidden();
        $this->actingAs($this->kades)->post('/admin/penduduk', [])->assertForbidden();
        $this->actingAs($this->kades)->get('/admin/penduduk/'.$penduduk->id.'/ubah')->assertForbidden();
        $this->actingAs($this->kades)->put('/admin/penduduk/'.$penduduk->id, [])->assertForbidden();
        $this->actingAs($this->kades)->delete('/admin/penduduk/'.$penduduk->id)->assertForbidden();

        $this->actingAs($this->kades)->get('/admin/jenis-surat/tambah')->assertForbidden();
        $this->actingAs($this->kades)->post('/admin/jenis-surat', [])->assertForbidden();
        $this->actingAs($this->kades)->get('/admin/jenis-surat/'.$jenisSurat->id.'/ubah')->assertForbidden();
        $this->actingAs($this->kades)->put('/admin/jenis-surat/'.$jenisSurat->id, [])->assertForbidden();
        $this->actingAs($this->kades)->delete('/admin/jenis-surat/'.$jenisSurat->id)->assertForbidden();

        $this->actingAs($this->kades)->get('/admin/informasi-publik/tambah')->assertForbidden();
        $this->actingAs($this->kades)->post('/admin/informasi-publik', [])->assertForbidden();
        $this->actingAs($this->kades)->get('/admin/informasi-publik/'.$informasi->id.'/ubah')->assertForbidden();
        $this->actingAs($this->kades)->put('/admin/informasi-publik/'.$informasi->id, [])->assertForbidden();
        $this->actingAs($this->kades)->delete('/admin/informasi-publik/'.$informasi->id)->assertForbidden();
        $this->actingAs($this->kades)->put('/admin/informasi-publik/profil-desa/simpan', [])->assertForbidden();

        $this->actingAs($this->kades)->post('/admin/surat/'.$surat->id.'/verifikasi', [
            'decision' => 'teruskan',
        ])->assertForbidden();
        $this->actingAs($this->kades)->get('/admin/surat/cetak-qr')->assertForbidden();
    }

    public function test_quick_print_qr_records_audit_columns_and_appears_in_uc24(): void
    {
        Storage::fake('local');

        $surat = PengajuanSurat::where('kode_pengajuan', 'REQ-2026-0001')->firstOrFail();
        $surat->update([
            'dicetak_count' => 0,
            'jumlah_cetak' => 0,
            'dicetak_pada' => null,
            'dicetak_oleh' => null,
        ]);

        // Kepala Desa viewing PDF does NOT mutate quick print audit counters
        $this->actingAs($this->kades)
            ->get('/admin/surat/'.$surat->id.'/pdf?print=1')
            ->assertOk();

        $surat->refresh();
        $this->assertSame(0, $surat->jumlah_cetak);
        $this->assertNull($surat->dicetak_pada);
        $this->assertNull($surat->dicetak_oleh);

        // Staf Desa executes Quick Print QR (?print=1) -> records dicetak_pada, dicetak_oleh, jumlah_cetak
        $response = $this->actingAs($this->staf)
            ->get('/admin/surat/'.$surat->id.'/pdf?print=1');
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());

        $surat->refresh();
        $this->assertSame(1, $surat->jumlah_cetak);
        $this->assertSame(1, $surat->dicetak_count);
        $this->assertSame($this->staf->id, $surat->dicetak_oleh);
        $this->assertNotNull($surat->dicetak_pada);

        // Second print increments jumlah_cetak cleanly
        $this->actingAs($this->staf)
            ->get('/admin/surat/'.$surat->id.'/pdf?print=1')
            ->assertOk();

        $surat->refresh();
        $this->assertSame(2, $surat->jumlah_cetak);
        $this->assertSame(2, $surat->dicetak_count);

        // UC-24 view shows the audited print record for Kepala Desa
        $uc24 = $this->actingAs($this->kades)->get('/admin/surat/hasil-cetak-qr');
        $uc24->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee($surat->kode_cetak)
            ->assertSee($this->staf->nama)
            ->assertSee('2 kali');
    }
}
