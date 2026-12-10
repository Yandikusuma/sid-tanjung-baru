<?php

namespace App\Services;

use App\Models\Penduduk;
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
    public function create(array $data, User $actor, ?string $ip = null): Penduduk
    {
        return DB::transaction(function () use ($data, $actor, $ip): Penduduk {
            $penduduk = Penduduk::create($data);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.ditambahkan',
                modul: 'penduduk',
                referensiId: $penduduk->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menambahkan data penduduk %s (NIK %s).', $actor->nama, $penduduk->nama_lengkap, $penduduk->nik),
            );

            return $penduduk;
        });
    }

    /**
     * Perbarui data master penduduk.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Penduduk $penduduk, array $data, User $actor, ?string $ip = null): Penduduk
    {
        return DB::transaction(function () use ($penduduk, $data, $actor, $ip): Penduduk {
            $penduduk->update($data);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.diperbarui',
                modul: 'penduduk',
                referensiId: $penduduk->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui data penduduk %s (NIK %s).', $actor->nama, $penduduk->nama_lengkap, $penduduk->nik),
            );

            return $penduduk->fresh();
        });
    }

    /**
     * Hapus data penduduk (ditolak bila masih dirujuk oleh pengajuan_surat).
     */
    public function delete(Penduduk $penduduk, User $actor, ?string $ip = null): void
    {
        if ($penduduk->pengajuanSurat()->exists()) {
            throw new DomainException(
                'Data penduduk tidak dapat dihapus karena masih memiliki riwayat pengajuan surat di sistem.'
            );
        }

        DB::transaction(function () use ($penduduk, $actor, $ip): void {
            $id = $penduduk->id;
            $nama = $penduduk->nama_lengkap;
            $nik = $penduduk->nik;

            $penduduk->delete();

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'penduduk.dihapus',
                modul: 'penduduk',
                referensiId: $id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menghapus data penduduk %s (NIK %s).', $actor->nama, $nama, $nik),
            );
        });
    }

    /**
     * Aktivasi akun warga dan hubungkan dengan data master penduduk.
     */
    public function activateCitizenAccount(
        User $citizen,
        User $actor,
        ?string $ip = null,
        ?int $pendudukId = null,
    ): User {
        if ($citizen->role !== User::ROLE_MASYARAKAT) {
            throw new DomainException('Tindakan verifikasi ini hanya berlaku untuk akun warga (masyarakat).');
        }

        $penduduk = null;

        if ($pendudukId !== null) {
            $penduduk = Penduduk::find($pendudukId);
        } elseif ($citizen->penduduk_id !== null) {
            $penduduk = Penduduk::find($citizen->penduduk_id);
        } elseif (! empty($citizen->nik)) {
            $penduduk = Penduduk::where('nik', $citizen->nik)->first();
        }

        if (! $penduduk) {
            throw new DomainException(
                'NIK akun warga belum cocok dengan data master penduduk Desa Tanjung Baru. Tambahkan atau pilih data penduduk terlebih dahulu.'
            );
        }

        $claimedByOther = User::where('penduduk_id', $penduduk->id)
            ->where('id', '!=', $citizen->id)
            ->exists();

        if ($claimedByOther) {
            throw new DomainException(
                'Data penduduk tersebut sudah terhubung dengan akun warga lain.'
            );
        }

        return DB::transaction(function () use ($citizen, $penduduk, $actor, $ip): User {
            $citizen->update([
                'penduduk_id' => $penduduk->id,
                'nik' => $penduduk->nik,
                'wilayah_rt' => $penduduk->rt,
                'wilayah_dusun' => $penduduk->dusun,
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
                deskripsi: sprintf('%s mengaktifkan akun warga %s (NIK %s).', $actor->nama, $citizen->nama, $penduduk->nik),
            );

            return $citizen->fresh(['penduduk']);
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
