<?php

namespace App\Services;

use App\Models\JenisSurat;
use App\Models\LampiranSurat;
use App\Models\PengajuanSurat;
use App\Models\ProfilDesa;
use App\Models\RiwayatStatusSurat;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotifikasiService $notifikasiService,
        private readonly QrVerificationService $qrVerificationService,
    ) {}

    /**
     * Ubah teks baris syarat lampiran (atau array) menjadi struktur JSON standar.
     *
     * @param  string|array<int, mixed>  $input
     * @return array<int, array<string, mixed>>
     */
    public function parsePersyaratanInput(string|array $input): array
    {
        if (is_array($input)) {
            $lines = $input;
        } else {
            $lines = preg_split('/\r\n|\r|\n/', $input) ?: [];
        }

        $items = [];
        foreach ($lines as $line) {
            if (is_array($line)) {
                $nama = trim((string) ($line['nama'] ?? ''));
                if ($nama !== '') {
                    $items[] = [
                        'nama' => $nama,
                        'wajib' => (bool) ($line['wajib'] ?? true),
                        'format' => (string) ($line['format'] ?? 'JPG/PNG/PDF maks 5 MB'),
                    ];
                }

                continue;
            }

            $nama = trim((string) $line);
            if ($nama !== '') {
                $items[] = [
                    'nama' => $nama,
                    'wajib' => true,
                    'format' => 'JPG/PNG/PDF maks 5 MB',
                ];
            }
        }

        return $items;
    }

    /**
     * Tambah jenis surat dinamis baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createJenisSurat(array $data, User $actor, ?string $ip = null): JenisSurat
    {
        return DB::transaction(function () use ($data, $actor, $ip): JenisSurat {
            $kode = strtoupper(trim((string) $data['kode']));
            $syarat = $this->parsePersyaratanInput($data['persyaratan'] ?? ($data['syarat_lampiran'] ?? []));

            $jenisSurat = JenisSurat::create([
                'kode' => $kode,
                'nama' => trim((string) $data['nama']),
                'deskripsi' => isset($data['deskripsi']) ? trim((string) $data['deskripsi']) : null,
                'format_nomor' => trim((string) ($data['format_nomor'] ?? "470/{urutan}/{$kode}/TB/{bulan_romawi}/{tahun}")),
                'syarat_lampiran' => $syarat,
                'skema_form' => $data['skema_form'] ?? [
                    ['key' => 'keterangan_tambahan', 'label' => 'Keterangan Tambahan', 'type' => 'textarea', 'required' => false],
                ],
                'template_pdf' => trim((string) ($data['template_pdf'] ?? 'pdf.surat-resmi')),
                'estimasi_hari' => (int) ($data['estimasi_hari'] ?? 2),
                'aktif' => (bool) ($data['aktif'] ?? true),
                'urutan' => (int) ($data['urutan'] ?? (JenisSurat::max('urutan') + 1)),
            ]);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'jenis_surat.ditambahkan',
                modul: 'jenis_surat',
                referensiId: $jenisSurat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menambahkan jenis surat %s (%s).', $actor->nama, $jenisSurat->nama, $jenisSurat->kode),
            );

            return $jenisSurat;
        });
    }

    /**
     * Perbarui konfigurasi jenis surat.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateJenisSurat(JenisSurat $jenisSurat, array $data, User $actor, ?string $ip = null): JenisSurat
    {
        return DB::transaction(function () use ($jenisSurat, $data, $actor, $ip): JenisSurat {
            $kode = strtoupper(trim((string) $data['kode']));
            $syarat = $this->parsePersyaratanInput($data['persyaratan'] ?? ($data['syarat_lampiran'] ?? []));

            $jenisSurat->update([
                'kode' => $kode,
                'nama' => trim((string) $data['nama']),
                'deskripsi' => isset($data['deskripsi']) ? trim((string) $data['deskripsi']) : null,
                'format_nomor' => trim((string) ($data['format_nomor'] ?? $jenisSurat->format_nomor)),
                'syarat_lampiran' => $syarat,
                'template_pdf' => trim((string) ($data['template_pdf'] ?? $jenisSurat->template_pdf)),
                'estimasi_hari' => (int) ($data['estimasi_hari'] ?? $jenisSurat->estimasi_hari),
                'aktif' => (bool) ($data['aktif'] ?? false),
            ]);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'jenis_surat.diperbarui',
                modul: 'jenis_surat',
                referensiId: $jenisSurat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui jenis surat %s (%s).', $actor->nama, $jenisSurat->nama, $jenisSurat->kode),
            );

            return $jenisSurat->fresh();
        });
    }

    /**
     * Hapus jenis surat (ditolak jika sudah pernah digunakan pada pengajuan_surat).
     */
    public function deleteJenisSurat(JenisSurat $jenisSurat, User $actor, ?string $ip = null): void
    {
        if ($jenisSurat->pengajuanSurat()->exists()) {
            throw new DomainException(
                'Jenis surat tidak dapat dihapus karena sudah digunakan pada data pengajuan surat. Anda dapat menonaktifkannya saja.'
            );
        }

        DB::transaction(function () use ($jenisSurat, $actor, $ip): void {
            $id = $jenisSurat->id;
            $kode = $jenisSurat->kode;
            $nama = $jenisSurat->nama;

            $jenisSurat->delete();

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'jenis_surat.dihapus',
                modul: 'jenis_surat',
                referensiId: $id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menghapus jenis surat %s (%s).', $actor->nama, $nama, $kode),
            );
        });
    }

    /**
     * Pengajuan surat baru oleh warga melalui Mobile REST API.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, string>  $namaSyarat
     */
    public function submitByCitizen(
        User $citizen,
        array $data,
        array $uploadedFiles = [],
        array $namaSyarat = [],
        ?string $ip = null,
    ): PengajuanSurat {
        if ($citizen->role !== User::ROLE_MASYARAKAT) {
            throw new AuthorizationException('Hanya akun masyarakat yang dapat mengajukan surat warga.');
        }

        if ($citizen->masyarakat_id === null) {
            throw new DomainException('Akun Anda belum terhubung dengan data master masyarakat. Hubungi Staf Desa Tanjung Baru.');
        }

        $jenisSurat = JenisSurat::find((int) $data['jenis_surat_id']);
        if (! $jenisSurat || ! $jenisSurat->aktif) {
            throw new DomainException('Jenis surat yang dipilih tidak ditemukan atau sedang tidak aktif.');
        }

        return DB::transaction(function () use ($citizen, $jenisSurat, $data, $uploadedFiles, $namaSyarat, $ip): PengajuanSurat {
            $kodePengajuan = $this->generateUniqueKodePengajuan();
            $dataIsian = is_array($data['data_isian'] ?? null) ? $data['data_isian'] : [];

            $surat = PengajuanSurat::create([
                'kode_pengajuan' => $kodePengajuan,
                'user_id' => $citizen->id,
                'masyarakat_id' => $citizen->masyarakat_id,
                'jenis_surat_id' => $jenisSurat->id,
                'keperluan' => trim((string) $data['keperluan']),
                'data_isian' => $dataIsian,
                'status' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
            ]);

            $this->storeAttachments($surat, $citizen, $uploadedFiles, $namaSyarat);

            RiwayatStatusSurat::create([
                'pengajuan_surat_id' => $surat->id,
                'status_lama' => null,
                'status_baru' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                'catatan' => 'Pengajuan surat dikirim oleh warga melalui aplikasi mobile.',
                'aktor_id' => $citizen->id,
                'created_at' => now(),
            ]);

            $this->notifikasiService->notifyRole(
                role: User::ROLE_STAF_DESA,
                judul: 'Pengajuan Surat Baru Masuk',
                pesan: sprintf(
                    'Pengajuan %s (%s) dari %s menunggu verifikasi administrasi.',
                    $surat->kode_pengajuan,
                    $jenisSurat->nama,
                    $citizen->nama
                ),
                tipe: 'surat_baru',
                referensiId: $surat->id,
                referensiTipe: 'pengajuan_surat',
            );

            $this->auditLogService->record(
                userId: $citizen->id,
                aktivitas: 'surat.diajukan',
                modul: 'pengajuan_surat',
                referensiId: $surat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s mengajukan %s (%s).', $citizen->nama, $jenisSurat->nama, $surat->kode_pengajuan),
            );

            return $surat->fresh(['jenisSurat', 'masyarakat', 'user', 'lampiran', 'riwayatStatus.aktor']);
        });
    }

    /**
     * Kirim ulang perbaikan berkas oleh warga saat status perlu_perbaikan.
     *
     * @param  array<string, mixed>|null  $dataIsian
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, string>  $namaSyarat
     */
    public function submitRepairByCitizen(
        PengajuanSurat $surat,
        User $citizen,
        ?string $keperluan = null,
        ?array $dataIsian = null,
        array $uploadedFiles = [],
        array $namaSyarat = [],
        ?string $ip = null,
    ): PengajuanSurat {
        if ((int) $surat->user_id !== (int) $citizen->id) {
            throw new AuthorizationException('Anda tidak berhak mengubah pengajuan surat milik warga lain.');
        }

        if ($surat->status !== PengajuanSurat::STATUS_PERLU_PERBAIKAN) {
            throw new DomainException('Pengajuan surat hanya dapat diperbaiki apabila berstatus Perlu Perbaikan.');
        }

        return DB::transaction(function () use ($surat, $citizen, $keperluan, $dataIsian, $uploadedFiles, $namaSyarat, $ip): PengajuanSurat {
            $statusLama = $surat->status;
            $updatePayload = [
                'status' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
            ];

            if ($keperluan !== null && trim($keperluan) !== '') {
                $updatePayload['keperluan'] = trim($keperluan);
            }

            if ($dataIsian !== null) {
                $updatePayload['data_isian'] = array_merge(
                    is_array($surat->data_isian) ? $surat->data_isian : [],
                    $dataIsian
                );
            }

            $surat->update($updatePayload);

            $this->storeAttachments($surat, $citizen, $uploadedFiles, $namaSyarat);

            RiwayatStatusSurat::create([
                'pengajuan_surat_id' => $surat->id,
                'status_lama' => $statusLama,
                'status_baru' => PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI,
                'catatan' => 'Warga mengirimkan perbaikan data/berkas pengajuan surat.',
                'aktor_id' => $citizen->id,
                'created_at' => now(),
            ]);

            $surat->loadMissing('jenisSurat');
            $this->notifikasiService->notifyRole(
                role: User::ROLE_STAF_DESA,
                judul: 'Perbaikan Surat Dikirim Ulang',
                pesan: sprintf(
                    'Warga %s mengirim ulang perbaikan berkas untuk pengajuan %s (%s).',
                    $citizen->nama,
                    $surat->kode_pengajuan,
                    $surat->jenisSurat?->nama ?? 'Surat Desa'
                ),
                tipe: 'surat_perbaikan_masuk',
                referensiId: $surat->id,
                referensiTipe: 'pengajuan_surat',
            );

            $this->auditLogService->record(
                userId: $citizen->id,
                aktivitas: 'surat.perbaikan_dikirim',
                modul: 'pengajuan_surat',
                referensiId: $surat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s mengirim ulang perbaikan untuk surat %s.', $citizen->nama, $surat->kode_pengajuan),
            );

            return $surat->fresh(['jenisSurat', 'masyarakat', 'user', 'verifikator', 'penyetuju', 'lampiran', 'riwayatStatus.aktor']);
        });
    }

    /**
     * Simpan berkas lampiran warga ke storage/app/private/lampiran_surat/.
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, string>  $namaSyarat
     */
    private function storeAttachments(PengajuanSurat $surat, User $citizen, array $uploadedFiles, array $namaSyarat): void
    {
        foreach ($uploadedFiles as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
            $storedName = Str::uuid()->toString().'.'.$extension;
            Storage::disk('local')->putFileAs('lampiran_surat', $file, $storedName);

            $label = isset($namaSyarat[$index]) && trim((string) $namaSyarat[$index]) !== ''
                ? trim((string) $namaSyarat[$index])
                : 'Lampiran Pendukung '.($index + 1);

            LampiranSurat::create([
                'pengajuan_surat_id' => $surat->id,
                'nama_syarat' => Str::limit($label, 120, ''),
                'nama_file_asli' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'file_path' => 'lampiran_surat/'.$storedName,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'ukuran_byte' => (int) ($file->getSize() ?: 0),
                'uploaded_by' => $citizen->id,
            ]);
        }
    }

    private function generateUniqueKodePengajuan(): string
    {
        $year = now()->format('Y');
        $prefix = "REQ-{$year}-";
        $seq = PengajuanSurat::where('kode_pengajuan', 'like', $prefix.'%')->lockForUpdate()->count() + 1;

        while (true) {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            if (! PengajuanSurat::where('kode_pengajuan', $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        }
    }

    /**
     * Verifikasi administrasi surat oleh Staf Desa (teruskan ke Kades atau minta perbaikan).
     */
    public function verifyByStaff(
        PengajuanSurat $surat,
        User $staf,
        string $decision,
        ?string $catatanStaf = null,
        ?string $ip = null,
    ): PengajuanSurat {
        if ($staf->role !== User::ROLE_STAF_DESA) {
            throw new DomainException('Hanya Staf Desa yang dapat melakukan verifikasi berkas surat.');
        }

        if ($surat->status !== PengajuanSurat::STATUS_MENUNGGU_VERIFIKASI) {
            throw new DomainException('Pengajuan surat ini tidak berada pada status Menunggu Verifikasi.');
        }

        $cleanNote = $catatanStaf !== null ? trim($catatanStaf) : null;

        if (! in_array($decision, ['teruskan', 'perbaikan'], true)) {
            throw new DomainException('Keputusan verifikasi tidak valid.');
        }

        if ($decision === 'perbaikan' && empty($cleanNote)) {
            throw new DomainException('Catatan perbaikan untuk warga wajib diisi saat meminta perbaikan berkas.');
        }

        return DB::transaction(function () use ($surat, $staf, $decision, $cleanNote, $ip): PengajuanSurat {
            $statusLama = $surat->status;
            $statusBaru = $decision === 'teruskan'
                ? PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN
                : PengajuanSurat::STATUS_PERLU_PERBAIKAN;

            $surat->update([
                'status' => $statusBaru,
                'catatan_staf' => $cleanNote,
                'diverifikasi_oleh' => $staf->id,
                'diverifikasi_at' => now(),
            ]);

            RiwayatStatusSurat::create([
                'pengajuan_surat_id' => $surat->id,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'catatan' => $cleanNote ?: ($decision === 'teruskan'
                    ? 'Berkas diverifikasi lengkap oleh Staf Desa dan diteruskan ke Kepala Desa.'
                    : 'Berkas dikembalikan untuk perbaikan.'),
                'aktor_id' => $staf->id,
                'created_at' => now(),
            ]);

            $surat->loadMissing(['jenisSurat', 'masyarakat']);
            $namaSurat = $surat->jenisSurat?->nama ?? 'Surat Desa';

            if ($decision === 'teruskan') {
                $this->notifikasiService->notifyRole(
                    role: User::ROLE_KEPALA_DESA,
                    judul: 'Pengajuan Surat Menunggu Persetujuan',
                    pesan: sprintf(
                        'Pengajuan %s (%s) atas nama %s telah diverifikasi staf dan menunggu persetujuan Anda.',
                        $surat->kode_pengajuan,
                        $namaSurat,
                        $surat->masyarakat?->nama_lengkap ?? 'Warga'
                    ),
                    tipe: 'surat_menunggu_persetujuan',
                    referensiId: $surat->id,
                    referensiTipe: 'pengajuan_surat',
                );

                $this->notifikasiService->send(
                    userId: $surat->user_id,
                    judul: 'Berkas Surat Terverifikasi',
                    pesan: sprintf(
                        'Pengajuan %s (%s) telah diverifikasi Staf Desa dan diteruskan kepada Kepala Desa.',
                        $surat->kode_pengajuan,
                        $namaSurat
                    ),
                    tipe: 'surat_status',
                    referensiId: $surat->id,
                    referensiTipe: 'pengajuan_surat',
                );
            } else {
                $this->notifikasiService->send(
                    userId: $surat->user_id,
                    judul: 'Pengajuan Surat Perlu Perbaikan',
                    pesan: sprintf(
                        'Pengajuan %s (%s) perlu diperbaiki: %s',
                        $surat->kode_pengajuan,
                        $namaSurat,
                        $cleanNote
                    ),
                    tipe: 'surat_perlu_perbaikan',
                    referensiId: $surat->id,
                    referensiTipe: 'pengajuan_surat',
                );
            }

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: $decision === 'teruskan' ? 'surat.diteruskan_kades' : 'surat.minta_perbaikan',
                modul: 'pengajuan_surat',
                referensiId: $surat->id,
                ipAddress: $ip,
                deskripsi: sprintf(
                    '%s memverifikasi surat %s dengan keputusan %s.',
                    $staf->nama,
                    $surat->kode_pengajuan,
                    $statusBaru
                ),
            );

            return $surat->fresh(['jenisSurat', 'masyarakat', 'user', 'verifikator', 'penyetuju', 'lampiran', 'riwayatStatus.aktor']);
        });
    }

    /**
     * Keputusan akhir Kepala Desa (setujui & terbitkan PDF+QR atau tolak).
     */
    public function decideByKepalaDesa(
        PengajuanSurat $surat,
        User $kades,
        string $decision,
        ?string $catatanKades = null,
        ?string $ip = null,
    ): PengajuanSurat {
        if ($kades->role !== User::ROLE_KEPALA_DESA) {
            throw new DomainException('Hanya Kepala Desa yang berwenang memberikan persetujuan akhir surat.');
        }

        if ($surat->status !== PengajuanSurat::STATUS_MENUNGGU_PERSETUJUAN) {
            throw new DomainException('Pengajuan surat ini tidak berada pada status Menunggu Persetujuan.');
        }

        $cleanNote = $catatanKades !== null ? trim($catatanKades) : null;

        if (! in_array($decision, ['setujui', 'tolak'], true)) {
            throw new DomainException('Keputusan persetujuan tidak valid.');
        }

        if ($decision === 'tolak' && empty($cleanNote)) {
            throw new DomainException('Alasan penolakan (catatan Kepala Desa) wajib diisi saat menolak pengajuan.');
        }

        return DB::transaction(function () use ($surat, $kades, $decision, $cleanNote, $ip): PengajuanSurat {
            $statusLama = $surat->status;
            $surat->loadMissing(['jenisSurat', 'masyarakat', 'user']);
            $namaSurat = $surat->jenisSurat?->nama ?? 'Surat Desa';

            if ($decision === 'setujui') {
                $issuedAt = now();
                $nomorSurat = $this->generateSequentialNomorSurat($surat, $issuedAt);
                $qrToken = $this->qrVerificationService->generateQrToken();
                $kodeCetak = $this->qrVerificationService->generateUniqueKodeCetak();
                $relativePdfPath = 'surat_pdf/'.$surat->kode_pengajuan.'.pdf';

                $surat->update([
                    'status' => PengajuanSurat::STATUS_DISETUJUI,
                    'catatan_kades' => $cleanNote ?: 'Disetujui dan diterbitkan oleh Kepala Desa Tanjung Baru.',
                    'disetujui_oleh' => $kades->id,
                    'disetujui_at' => $issuedAt,
                    'nomor_surat' => $nomorSurat,
                    'qr_token' => $qrToken,
                    'kode_cetak' => $kodeCetak,
                    'file_pdf_path' => $relativePdfPath,
                ]);

                $surat->refresh();
                $surat->load(['jenisSurat', 'masyarakat', 'user', 'penyetuju']);

                $pdfBinary = $this->generateOfficialPdfBinary($surat, false);
                Storage::disk('local')->put($relativePdfPath, $pdfBinary);

                RiwayatStatusSurat::create([
                    'pengajuan_surat_id' => $surat->id,
                    'status_lama' => $statusLama,
                    'status_baru' => PengajuanSurat::STATUS_DISETUJUI,
                    'catatan' => sprintf('Disetujui Kepala Desa dengan nomor surat %s (Kode Cetak: %s).', $nomorSurat, $kodeCetak),
                    'aktor_id' => $kades->id,
                    'created_at' => $issuedAt,
                ]);

                $this->notifikasiService->send(
                    userId: $surat->user_id,
                    judul: 'Pengajuan Surat Disetujui',
                    pesan: sprintf(
                        'Surat %s (%s) telah disetujui Kepala Desa dengan nomor %s. Anda dapat mengunduh PDF atau menunjukkan kode cetak %s di Kantor Desa.',
                        $namaSurat,
                        $surat->kode_pengajuan,
                        $nomorSurat,
                        $kodeCetak
                    ),
                    tipe: 'surat_disetujui',
                    referensiId: $surat->id,
                    referensiTipe: 'pengajuan_surat',
                );

                $this->auditLogService->record(
                    userId: $kades->id,
                    aktivitas: 'surat.disetujui',
                    modul: 'persetujuan_surat',
                    referensiId: $surat->id,
                    ipAddress: $ip,
                    deskripsi: sprintf('%s menyetujui dan menerbitkan surat %s (%s).', $kades->nama, $surat->kode_pengajuan, $nomorSurat),
                );
            } else {
                $surat->update([
                    'status' => PengajuanSurat::STATUS_DITOLAK,
                    'catatan_kades' => $cleanNote,
                    'disetujui_oleh' => $kades->id,
                    'disetujui_at' => now(),
                ]);

                RiwayatStatusSurat::create([
                    'pengajuan_surat_id' => $surat->id,
                    'status_lama' => $statusLama,
                    'status_baru' => PengajuanSurat::STATUS_DITOLAK,
                    'catatan' => $cleanNote,
                    'aktor_id' => $kades->id,
                    'created_at' => now(),
                ]);

                $this->notifikasiService->send(
                    userId: $surat->user_id,
                    judul: 'Pengajuan Surat Ditolak',
                    pesan: sprintf(
                        'Pengajuan %s (%s) ditolak oleh Kepala Desa dengan catatan: %s',
                        $surat->kode_pengajuan,
                        $namaSurat,
                        $cleanNote
                    ),
                    tipe: 'surat_ditolak',
                    referensiId: $surat->id,
                    referensiTipe: 'pengajuan_surat',
                );

                $this->auditLogService->record(
                    userId: $kades->id,
                    aktivitas: 'surat.ditolak',
                    modul: 'persetujuan_surat',
                    referensiId: $surat->id,
                    ipAddress: $ip,
                    deskripsi: sprintf('%s menolak pengajuan surat %s.', $kades->nama, $surat->kode_pengajuan),
                );
            }

            return $surat->fresh(['jenisSurat', 'masyarakat', 'user', 'verifikator', 'penyetuju', 'lampiran', 'riwayatStatus.aktor']);
        });
    }

    /**
     * Pastikan berkas PDF resmi untuk surat disetujui tersedia di private storage
     * (mendukung generasi malas/lazy untuk surat demo seed yang sudah disetujui).
     */
    public function ensureOfficialPdfExists(PengajuanSurat $surat): string
    {
        if ($surat->status !== PengajuanSurat::STATUS_DISETUJUI) {
            throw new DomainException('PDF resmi hanya tersedia untuk pengajuan surat yang sudah disetujui.');
        }

        $relativePath = $surat->file_pdf_path ?: 'surat_pdf/'.$surat->kode_pengajuan.'.pdf';

        if (! Storage::disk('local')->exists($relativePath)) {
            if (empty($surat->qr_token)) {
                $surat->qr_token = $this->qrVerificationService->generateQrToken();
            }
            if (empty($surat->kode_cetak)) {
                $surat->kode_cetak = $this->qrVerificationService->generateUniqueKodeCetak();
            }
            $surat->file_pdf_path = $relativePath;
            $surat->save();

            $surat->load(['jenisSurat', 'masyarakat', 'user', 'penyetuju']);
            $pdfBinary = $this->generateOfficialPdfBinary($surat, false);
            Storage::disk('local')->put($relativePath, $pdfBinary);
        }

        return $relativePath;
    }

    /**
     * Render PDF resmi atau draf pratinjau menjadi binary string.
     */
    public function generateOfficialPdfBinary(PengajuanSurat $surat, bool $isDraft = false): string
    {
        $surat->loadMissing(['jenisSurat', 'masyarakat', 'user', 'penyetuju']);
        $profil = ProfilDesa::first();

        $qrDataUri = null;
        if (! $isDraft && ! empty($surat->qr_token)) {
            $qrDataUri = $this->qrVerificationService->renderSvgDataUri($surat->qr_token);
        }

        $pdf = Pdf::loadView('pdf.surat-resmi', [
            'surat' => $surat,
            'profil' => $profil,
            'isDraft' => $isDraft,
            'qrDataUri' => $qrDataUri,
            'qrPayload' => (! $isDraft && $surat->qr_token) ? $this->qrVerificationService->buildPayload($surat->qr_token) : null,
            'tanggalIndonesia' => $this->formatTanggalIndonesia($surat->disetujui_at ?? now()),
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    /**
     * Kembalikan HTTP response inline PDF untuk pratinjau draf Kepala Desa sebelum persetujuan.
     */
    public function generateDraftPdfResponse(PengajuanSurat $surat): Response
    {
        $binary = $this->generateOfficialPdfBinary($surat, true);
        $filename = 'DRAF-'.$surat->kode_pengajuan.'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Catat cetak cepat loket kantor desa dan perbarui kolom audit cetak cepat QR.
     */
    public function recordFastPrint(PengajuanSurat $surat, User $actor, ?string $ip = null): void
    {
        $now = now();
        $nextCount = max((int) $surat->jumlah_cetak, (int) $surat->dicetak_count) + 1;

        $surat->forceFill([
            'dicetak_count' => $nextCount,
            'jumlah_cetak' => $nextCount,
            'dicetak_pada' => $now,
            'dicetak_oleh' => $actor->id,
        ])->save();

        $this->auditLogService->record(
            userId: $actor->id,
            aktivitas: 'surat.cetak_cepat',
            modul: 'cetak_cepat',
            referensiId: $surat->id,
            ipAddress: $ip,
            deskripsi: sprintf('%s mencetak surat %s (%s) via loket Cetak Cepat QR (cetak ke-%d).', $actor->nama, $surat->kode_pengajuan, $surat->nomor_surat, $nextCount),
        );
    }

    /**
     * Hasilkan nomor surat berurutan unik untuk tahun terbit berjalan.
     */
    private function generateSequentialNomorSurat(PengajuanSurat $surat, \DateTimeInterface $issuedAt): string
    {
        $tahun = (int) $issuedAt->format('Y');
        $bulanRomawi = $this->toRomanMonth((int) $issuedAt->format('n'));
        $kodeSurat = strtoupper($surat->jenisSurat?->kode ?? 'SRT');
        $template = $surat->jenisSurat?->format_nomor ?: '470/{urutan}/'.$kodeSurat.'/DS-TB/{tahun}';

        $existingCount = PengajuanSurat::where('status', PengajuanSurat::STATUS_DISETUJUI)
            ->whereYear('disetujui_at', $tahun)
            ->lockForUpdate()
            ->count();

        $seq = $existingCount + 1;

        while (true) {
            $urutan = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $candidate = str_replace(
                ['{urutan}', '{kode}', '{bulan_romawi}', '{tahun}'],
                [$urutan, $kodeSurat, $bulanRomawi, (string) $tahun],
                $template
            );

            if (! PengajuanSurat::where('nomor_surat', $candidate)->exists()) {
                return $candidate;
            }

            $seq++;
        }
    }

    private function toRomanMonth(int $month): string
    {
        return match ($month) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => 'I',
        };
    }

    private function formatTanggalIndonesia(\DateTimeInterface $date): string
    {
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $d = (int) $date->format('j');
        $m = (int) $date->format('n');
        $y = $date->format('Y');

        return sprintf('%d %s %s', $d, $bulan[$m] ?? 'Januari', $y);
    }
}
