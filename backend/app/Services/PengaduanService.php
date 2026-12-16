<?php

namespace App\Services;

use App\Models\Pengaduan;
use App\Models\TanggapanPengaduan;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengaduanService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /**
     * Kirim pengaduan baru oleh warga melalui Mobile REST API.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitByCitizen(
        User $citizen,
        array $data,
        ?UploadedFile $fotoBukti = null,
        ?string $ip = null,
    ): Pengaduan {
        if ($citizen->role !== User::ROLE_MASYARAKAT) {
            throw new AuthorizationException('Hanya akun masyarakat yang dapat mengirim pengaduan warga.');
        }

        return DB::transaction(function () use ($citizen, $data, $fotoBukti, $ip): Pengaduan {
            $kodePengaduan = $this->generateUniqueKodePengaduan();
            $fotoAwalPath = null;

            if ($fotoBukti !== null) {
                $extension = strtolower($fotoBukti->guessExtension() ?: $fotoBukti->getClientOriginalExtension() ?: 'jpg');
                $filename = Str::uuid()->toString().'.'.$extension;
                Storage::disk('local')->putFileAs('pengaduan_bukti', $fotoBukti, $filename);
                $fotoAwalPath = 'pengaduan_bukti/'.$filename;
            }

            $citizen->loadMissing('masyarakat');

            $pengaduan = Pengaduan::create([
                'kode_pengaduan' => $kodePengaduan,
                'user_id' => $citizen->id,
                'kategori' => trim((string) $data['kategori']),
                'judul' => trim((string) $data['judul']),
                'deskripsi' => trim((string) $data['deskripsi']),
                'lokasi' => trim((string) $data['lokasi']),
                'rt' => ! empty($data['rt']) ? trim((string) $data['rt']) : ($citizen->masyarakat?->rt ?? $citizen->wilayah_rt),
                'dusun' => ! empty($data['dusun']) ? trim((string) $data['dusun']) : ($citizen->masyarakat?->dusun ?? $citizen->wilayah_dusun),
                'foto_awal_path' => $fotoAwalPath,
                'status' => Pengaduan::STATUS_BARU,
            ]);

            $this->notifikasiService->notifyRole(
                role: User::ROLE_STAF_DESA,
                judul: 'Pengaduan Warga Baru Masuk',
                pesan: sprintf(
                    'Tiket %s (%s) dari %s di %s menunggu penanganan atau disposisi.',
                    $pengaduan->kode_pengaduan,
                    $pengaduan->judul,
                    $citizen->nama,
                    $pengaduan->lokasi
                ),
                tipe: 'pengaduan_baru',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->auditLogService->record(
                userId: $citizen->id,
                aktivitas: 'pengaduan.dibuat',
                modul: 'pengaduan',
                referensiId: $pengaduan->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s mengirim pengaduan %s (%s).', $citizen->nama, $pengaduan->kode_pengaduan, $pengaduan->judul),
            );

            return $pengaduan->fresh(['pelapor', 'petugasDitugaskan', 'tanggapan.user']);
        });
    }

    /**
     * Tindak lanjut lapangan oleh RT / Kepala Dusun terhadap pengaduan yang didisposisikan.
     */
    public function followUpByRtKadus(
        Pengaduan $pengaduan,
        User $rtKadus,
        string $status,
        string $isiTanggapan,
        ?UploadedFile $fotoPenyelesaian = null,
        ?string $ip = null,
    ): Pengaduan {
        if ($rtKadus->role !== User::ROLE_RT_KADUS) {
            throw new AuthorizationException('Hanya akun RT / Kepala Dusun yang dapat menjalankan tindak lanjut disposisi.');
        }

        if ((int) $pengaduan->ditugaskan_ke !== (int) $rtKadus->id) {
            throw new AuthorizationException('Pengaduan ini tidak didisposisikan kepada akun Anda.');
        }

        if (in_array($pengaduan->status, [Pengaduan::STATUS_SELESAI, Pengaduan::STATUS_DITOLAK], true)) {
            throw new DomainException('Pengaduan ini sudah berstatus final dan tidak dapat diperbarui lagi.');
        }

        if (! in_array($status, [Pengaduan::STATUS_DIPROSES, Pengaduan::STATUS_SELESAI], true)) {
            throw new DomainException('Status tindak lanjut RT/Kepala Dusun hanya boleh Diproses atau Selesai.');
        }

        $cleanMessage = trim($isiTanggapan);
        if ($cleanMessage === '') {
            throw new DomainException('Catatan laporan tindak lanjut lapangan wajib diisi.');
        }

        if ($status === Pengaduan::STATUS_SELESAI && $fotoPenyelesaian === null) {
            throw new DomainException('Foto bukti penyelesaian lapangan wajib diunggah saat menandai pengaduan selesai.');
        }

        return DB::transaction(function () use ($pengaduan, $rtKadus, $status, $cleanMessage, $fotoPenyelesaian, $ip): Pengaduan {
            $storedPath = null;

            if ($fotoPenyelesaian !== null) {
                $extension = strtolower($fotoPenyelesaian->guessExtension() ?: $fotoPenyelesaian->getClientOriginalExtension() ?: 'jpg');
                $filename = Str::uuid()->toString().'.'.$extension;
                Storage::disk('local')->putFileAs('pengaduan_bukti', $fotoPenyelesaian, $filename);
                $storedPath = 'pengaduan_bukti/'.$filename;
            }

            $updatePayload = ['status' => $status];
            if ($status === Pengaduan::STATUS_SELESAI) {
                $updatePayload['selesai_at'] = now();
            }

            $pengaduan->update($updatePayload);

            TanggapanPengaduan::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $rtKadus->id,
                'status_tujuan' => $status,
                'pesan' => $cleanMessage,
                'foto_penyelesaian_path' => $storedPath,
            ]);

            $judulWarga = $status === Pengaduan::STATUS_SELESAI
                ? 'Pengaduan Diselesaikan Petugas Wilayah'
                : 'Pengaduan Sedang Ditindaklanjuti di Lapangan';

            $this->notifikasiService->send(
                userId: $pengaduan->user_id,
                judul: $judulWarga,
                pesan: sprintf(
                    'Pengaduan %s (%s) diperbarui oleh %s menjadi %s: %s',
                    $pengaduan->kode_pengaduan,
                    $pengaduan->judul,
                    $rtKadus->nama,
                    strtoupper($status),
                    $cleanMessage
                ),
                tipe: 'pengaduan_status',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->notifikasiService->notifyRole(
                role: User::ROLE_STAF_DESA,
                judul: 'Laporan Tindak Lanjut RT/Kadus',
                pesan: sprintf(
                    '%s memperbarui disposisi %s menjadi %s: %s',
                    $rtKadus->nama,
                    $pengaduan->kode_pengaduan,
                    strtoupper($status),
                    $cleanMessage
                ),
                tipe: 'disposisi_update',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->auditLogService->record(
                userId: $rtKadus->id,
                aktivitas: 'pengaduan.tindak_lanjut_rt',
                modul: 'pengaduan',
                referensiId: $pengaduan->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menindaklanjuti disposisi %s ke status %s.', $rtKadus->nama, $pengaduan->kode_pengaduan, $status),
            );

            return $pengaduan->fresh(['pelapor', 'petugasDitugaskan', 'pendisposisi', 'tanggapan.user']);
        });
    }

    private function generateUniqueKodePengaduan(): string
    {
        $year = now()->format('Y');
        $prefix = "ADU-{$year}-";
        $seq = Pengaduan::where('kode_pengaduan', 'like', $prefix.'%')->lockForUpdate()->count() + 1;

        while (true) {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            if (! Pengaduan::where('kode_pengaduan', $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        }
    }

    /**
     * Disposisikan pengaduan warga kepada RT / Kepala Dusun yang aktif.
     */
    public function disposeToRtKadus(
        Pengaduan $pengaduan,
        User $staf,
        User $rtKadus,
        string $instruksi,
        ?string $ip = null,
    ): Pengaduan {
        if (! in_array($staf->role, [User::ROLE_STAF_DESA, User::ROLE_KEPALA_DESA], true)) {
            throw new DomainException('Hanya Staf Desa atau Kepala Desa yang dapat mendisposisikan pengaduan.');
        }

        if (in_array($pengaduan->status, [Pengaduan::STATUS_SELESAI, Pengaduan::STATUS_DITOLAK], true)) {
            throw new DomainException('Pengaduan yang sudah selesai atau ditolak tidak dapat didisposisikan lagi.');
        }

        if ($rtKadus->role !== User::ROLE_RT_KADUS || $rtKadus->status_akun !== User::STATUS_AKTIF) {
            throw new DomainException('Petugas tujuan disposisi harus merupakan akun RT / Kepala Dusun yang berstatus aktif.');
        }

        $cleanInstruksi = trim($instruksi);
        if ($cleanInstruksi === '') {
            throw new DomainException('Instruksi disposisi wajib diisi.');
        }

        return DB::transaction(function () use ($pengaduan, $staf, $rtKadus, $cleanInstruksi, $ip): Pengaduan {
            $now = now();

            $pengaduan->update([
                'ditugaskan_ke' => $rtKadus->id,
                'didisposisikan_oleh' => $staf->id,
                'didisposisikan_at' => $now,
                'catatan_disposisi' => $cleanInstruksi,
                'status' => Pengaduan::STATUS_DIDISPOSISIKAN,
            ]);

            TanggapanPengaduan::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $staf->id,
                'status_tujuan' => Pengaduan::STATUS_DIDISPOSISIKAN,
                'pesan' => $cleanInstruksi,
                'foto_penyelesaian_path' => null,
            ]);

            $this->notifikasiService->send(
                userId: $rtKadus->id,
                judul: 'Disposisi Pengaduan Lapangan Baru',
                pesan: sprintf(
                    'Anda ditugaskan menindaklanjuti pengaduan %s (%s) di %s. Instruksi: %s',
                    $pengaduan->kode_pengaduan,
                    $pengaduan->judul,
                    $pengaduan->lokasi,
                    $cleanInstruksi
                ),
                tipe: 'disposisi_baru',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->notifikasiService->send(
                userId: $pengaduan->user_id,
                judul: 'Pengaduan Didisposisikan ke Petugas Wilayah',
                pesan: sprintf(
                    'Pengaduan %s (%s) telah didisposisikan kepada %s (%s) untuk pemeriksaan lapangan.',
                    $pengaduan->kode_pengaduan,
                    $pengaduan->judul,
                    $rtKadus->nama,
                    $rtKadus->wilayah_dusun ?: 'RT/Kepala Dusun'
                ),
                tipe: 'pengaduan_status',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->auditLogService->record(
                userId: $staf->id,
                aktivitas: 'pengaduan.didisposisikan',
                modul: 'pengaduan',
                referensiId: $pengaduan->id,
                ipAddress: $ip,
                deskripsi: sprintf(
                    '%s mendisposisikan pengaduan %s kepada %s.',
                    $staf->nama,
                    $pengaduan->kode_pengaduan,
                    $rtKadus->nama
                ),
            );

            return $pengaduan->fresh(['pelapor', 'petugasDitugaskan', 'pendisposisi', 'tanggapan.user']);
        });
    }

    /**
     * Tanggapan langsung staf atau tindak lanjut RT/Kadus (diproses, selesai, ditolak) + foto bukti privat.
     */
    public function respondDirectly(
        Pengaduan $pengaduan,
        User $actor,
        string $status,
        string $isiTanggapan,
        ?UploadedFile $fotoBukti = null,
        ?string $ip = null,
    ): Pengaduan {
        if (! in_array($actor->role, [User::ROLE_STAF_DESA, User::ROLE_KEPALA_DESA, User::ROLE_RT_KADUS], true)) {
            throw new DomainException('Anda tidak memiliki kewenangan menindaklanjuti pengaduan ini.');
        }

        if ($actor->role === User::ROLE_RT_KADUS && (int) $pengaduan->ditugaskan_ke !== (int) $actor->id) {
            throw new DomainException('Pengaduan ini tidak didisposisikan kepada akun Anda.');
        }

        if (in_array($pengaduan->status, [Pengaduan::STATUS_SELESAI, Pengaduan::STATUS_DITOLAK], true)) {
            throw new DomainException('Pengaduan ini sudah berstatus final dan tidak dapat diubah lagi.');
        }

        $allowedStatuses = $actor->role === User::ROLE_RT_KADUS
            ? [Pengaduan::STATUS_DIPROSES, Pengaduan::STATUS_SELESAI]
            : [Pengaduan::STATUS_DIPROSES, Pengaduan::STATUS_SELESAI, Pengaduan::STATUS_DITOLAK];

        if (! in_array($status, $allowedStatuses, true)) {
            throw new DomainException('Status tindak lanjut yang dipilih tidak valid.');
        }

        $cleanMessage = trim($isiTanggapan);
        if ($cleanMessage === '') {
            throw new DomainException('Isi tanggapan / laporan tindak lanjut wajib diisi.');
        }

        return DB::transaction(function () use ($pengaduan, $actor, $status, $cleanMessage, $fotoBukti, $ip): Pengaduan {
            $storedPath = null;

            if ($fotoBukti !== null) {
                $extension = strtolower($fotoBukti->guessExtension() ?: $fotoBukti->getClientOriginalExtension() ?: 'jpg');
                $filename = Str::uuid()->toString().'.'.$extension;
                $storedPath = 'pengaduan_bukti/'.$filename;
                Storage::disk('local')->putFileAs('pengaduan_bukti', $fotoBukti, $filename);
            }

            $updatePayload = [
                'status' => $status,
            ];

            if ($status === Pengaduan::STATUS_SELESAI) {
                $updatePayload['selesai_at'] = now();
            } elseif ($status === Pengaduan::STATUS_DITOLAK) {
                $updatePayload['catatan_penolakan'] = $cleanMessage;
            }

            $pengaduan->update($updatePayload);

            TanggapanPengaduan::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $actor->id,
                'status_tujuan' => $status,
                'pesan' => $cleanMessage,
                'foto_penyelesaian_path' => $storedPath,
            ]);

            $judulNotif = match ($status) {
                Pengaduan::STATUS_SELESAI => 'Pengaduan Telah Diselesaikan',
                Pengaduan::STATUS_DITOLAK => 'Pengaduan Ditolak',
                default => 'Pengaduan Sedang Diproses',
            };

            $this->notifikasiService->send(
                userId: $pengaduan->user_id,
                judul: $judulNotif,
                pesan: sprintf(
                    'Pengaduan %s (%s) diperbarui menjadi %s oleh %s: %s',
                    $pengaduan->kode_pengaduan,
                    $pengaduan->judul,
                    strtoupper($status),
                    $actor->nama,
                    $cleanMessage
                ),
                tipe: 'pengaduan_status',
                referensiId: $pengaduan->id,
                referensiTipe: 'pengaduan',
            );

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'pengaduan.'.$status,
                modul: 'pengaduan',
                referensiId: $pengaduan->id,
                ipAddress: $ip,
                deskripsi: sprintf(
                    '%s memperbarui pengaduan %s ke status %s.',
                    $actor->nama,
                    $pengaduan->kode_pengaduan,
                    $status
                ),
            );

            return $pengaduan->fresh(['pelapor', 'petugasDitugaskan', 'pendisposisi', 'tanggapan.user']);
        });
    }
}
