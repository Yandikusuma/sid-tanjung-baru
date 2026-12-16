<?php

namespace App\Services;

use App\Models\Masyarakat;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PendudukService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /**
     * Tambah data master penduduk baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): Masyarakat
    {
        return DB::transaction(function () use ($data, $actor, $ip): Masyarakat {
            $masyarakat = Masyarakat::create($data);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.ditambahkan',
                modul: 'masyarakat',
                referensiId: $masyarakat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menambahkan data masyarakat %s (NIK %s).', $actor->nama, $masyarakat->nama_lengkap, $masyarakat->nik),
            );

            return $masyarakat;
        });
    }

    /**
     * Perbarui data master masyarakat.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Masyarakat $masyarakat, array $data, User $actor, ?string $ip = null): Masyarakat
    {
        return DB::transaction(function () use ($masyarakat, $data, $actor, $ip): Masyarakat {
            $masyarakat->update($data);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.diperbarui',
                modul: 'masyarakat',
                referensiId: $masyarakat->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui data masyarakat %s (NIK %s).', $actor->nama, $masyarakat->nama_lengkap, $masyarakat->nik),
            );

            return $masyarakat->fresh();
        });
    }

    /**
     * Hapus data masyarakat (ditolak bila masih dirujuk oleh pengajuan_surat).
     */
    public function delete(Masyarakat $masyarakat, User $actor, ?string $ip = null): void
    {
        if ($masyarakat->pengajuanSurat()->exists()) {
            throw new DomainException(
                'Data penduduk tidak dapat dihapus karena masih memiliki riwayat pengajuan surat di sistem.'
            );
        }

        DB::transaction(function () use ($masyarakat, $actor, $ip): void {
            $id = $masyarakat->id;
            $nama = $masyarakat->nama_lengkap;
            $nik = $masyarakat->nik;

            $masyarakat->delete();

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.dihapus',
                modul: 'masyarakat',
                referensiId: $id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menghapus data masyarakat %s (NIK %s).', $actor->nama, $nama, $nik),
            );
        });
    }

    /**
     * Aktivasi akun warga dan hubungkan dengan data master masyarakat.
     */
    public function activateCitizenAccount(
        User $citizen,
        User $actor,
        ?string $ip = null,
        ?int $masyarakatId = null,
    ): User {
        if ($citizen->role !== User::ROLE_MASYARAKAT) {
            throw new DomainException('Tindakan verifikasi ini hanya berlaku untuk akun warga (masyarakat).');
        }

        $masyarakat = null;

        if ($masyarakatId !== null) {
            $masyarakat = Masyarakat::find($masyarakatId);
        } elseif ($citizen->masyarakat_id !== null) {
            $masyarakat = Masyarakat::find($citizen->masyarakat_id);
        } elseif (! empty($citizen->nik)) {
            $masyarakat = Masyarakat::where('nik', $citizen->nik)->first();
        }

        if (! $masyarakat) {
            throw new DomainException(
                'NIK akun warga belum cocok dengan data master masyarakat Desa Tanjung Baru. Tambahkan atau pilih data masyarakat terlebih dahulu.'
            );
        }

        $claimedByOther = User::where('masyarakat_id', $masyarakat->id)
            ->where('id', '!=', $citizen->id)
            ->exists();

        if ($claimedByOther) {
            throw new DomainException(
                'Data masyarakat tersebut sudah terhubung dengan akun warga lain.'
            );
        }

        return DB::transaction(function () use ($citizen, $masyarakat, $actor, $ip): User {
            $citizen->update([
                'masyarakat_id' => $masyarakat->id,
                'nik' => $masyarakat->nik,
                'wilayah_rt' => $masyarakat->rt,
                'wilayah_dusun' => $masyarakat->dusun,
                'status_akun' => User::STATUS_AKTIF,
                'catatan_verifikasi' => 'Akun diverifikasi dan diaktifkan oleh Staf Desa.',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->notifikasiService->send(
                userId: $citizen->id,
                judul: 'Akun Warga Telah Diaktifkan',
                pesan: 'Akun SID Desa Tanjung Baru Anda telah diverifikasi oleh Staf Desa. Anda kini dapat masuk dan mengajukan layanan surat maupun pengaduan.',
                tipe: 'akun_verifikasi',
                referensiId: $citizen->id,
                referensiTipe: 'users',
            );

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'akun.diaktifkan',
                modul: 'verifikasi_akun',
                referensiId: $citizen->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s mengaktifkan akun warga %s (NIK %s).', $actor->nama, $citizen->nama, $masyarakat->nik),
            );

            return $citizen->fresh(['masyarakat']);
        });
    }

    /**
     * Nonaktifkan akun warga dan cabut seluruh token API aktifnya.
     */
    public function deactivateCitizenAccount(
        User $citizen,
        User $actor,
        ?string $ip = null,
        ?string $catatan = null,
    ): User {
        if ($citizen->role !== User::ROLE_MASYARAKAT) {
            throw new DomainException('Tindakan penonaktifan ini hanya berlaku untuk akun warga (masyarakat).');
        }

        return DB::transaction(function () use ($citizen, $actor, $ip, $catatan): User {
            $citizen->update([
                'status_akun' => User::STATUS_NONAKTIF,
                'catatan_verifikasi' => $catatan ?: 'Akun dinonaktifkan oleh Staf Desa.',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            // Cabut seluruh token Sanctum agar sesi mobile segera berhenti
            $citizen->tokens()->delete();

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'akun.dinonaktifkan',
                modul: 'verifikasi_akun',
                referensiId: $citizen->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menonaktifkan akun warga %s.', $actor->nama, $citizen->nama),
            );

            return $citizen->fresh();
        });
    }
}
