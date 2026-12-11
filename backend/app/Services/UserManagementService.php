<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UserManagementService
{
    public const MANAGED_ROLES = [
        User::ROLE_STAF_DESA,
        User::ROLE_RT_KADUS,
    ];

    public const ADMIN_ROLES = [
        User::ROLE_STAF_DESA,
        User::ROLE_KEPALA_DESA,
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Buat akun petugas baru (staf_desa atau rt_kadus) oleh Staf Desa atau Kepala Desa.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStaffOrFieldAccount(array $data, User $actor, ?string $ip = null): User
    {
        $this->ensureWebAdmin($actor);
        $role = (string) $data['role'];

        if (! in_array($role, self::MANAGED_ROLES, true)) {
            throw new DomainException('Manajemen pengguna hanya mengelola akun Staf Desa dan RT / Kepala Dusun.');
        }

        return DB::transaction(function () use ($data, $role, $actor, $ip): User {
            $creatorLabel = $actor->role === User::ROLE_KEPALA_DESA ? 'Kepala Desa' : 'Staf Desa';

            $user = User::create([
                'nama' => trim((string) $data['nama']),
                'email' => strtolower(trim((string) $data['email'])),
                'no_hp' => isset($data['no_hp']) && trim((string) $data['no_hp']) !== '' ? trim((string) $data['no_hp']) : null,
                'password' => (string) $data['password'],
                'role' => $role,
                'wilayah_dusun' => $role === User::ROLE_RT_KADUS ? trim((string) ($data['wilayah_dusun'] ?? '')) : null,
                'wilayah_rt' => $role === User::ROLE_RT_KADUS && ! empty($data['wilayah_rt']) ? trim((string) $data['wilayah_rt']) : null,
                'status_akun' => (string) ($data['status_akun'] ?? User::STATUS_AKTIF),
                'catatan_verifikasi' => 'Akun petugas dibuat oleh '.$creatorLabel.'.',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'pengguna.ditambahkan',
                modul: 'manajemen_pengguna',
                referensiId: $user->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s menambahkan akun %s (%s).', $actor->nama, $user->nama, $user->role),
            );

            return $user;
        });
    }

    /**
     * Perbarui akun Staf Desa / RT / Kepala Dusun oleh Staf Desa atau Kepala Desa.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStaffOrFieldAccount(User $target, array $data, User $actor, ?string $ip = null): User
    {
        $this->ensureWebAdmin($actor);
        $this->ensureManageableTarget($target, $actor, allowSelfProfile: true);

        $role = (string) $data['role'];
        if (! in_array($role, self::MANAGED_ROLES, true)) {
            throw new DomainException('Peran akun petugas hanya boleh Staf Desa atau RT / Kepala Dusun.');
        }

        $statusAkun = (string) ($data['status_akun'] ?? $target->status_akun);
        if ((int) $target->id === (int) $actor->id && ($statusAkun === User::STATUS_NONAKTIF || $role !== $target->role)) {
            throw new DomainException('Anda tidak dapat menonaktifkan atau mengubah peran akun Anda sendiri.');
        }

        return DB::transaction(function () use ($target, $data, $role, $statusAkun, $actor, $ip): User {
            $payload = [
                'nama' => trim((string) $data['nama']),
                'email' => strtolower(trim((string) $data['email'])),
                'no_hp' => isset($data['no_hp']) && trim((string) $data['no_hp']) !== '' ? trim((string) $data['no_hp']) : null,
                'role' => $role,
                'wilayah_dusun' => $role === User::ROLE_RT_KADUS ? trim((string) ($data['wilayah_dusun'] ?? '')) : null,
                'wilayah_rt' => $role === User::ROLE_RT_KADUS && ! empty($data['wilayah_rt']) ? trim((string) $data['wilayah_rt']) : null,
                'status_akun' => $statusAkun,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = (string) $data['password'];
            }

            $target->update($payload);

            if ($statusAkun === User::STATUS_NONAKTIF) {
                $target->tokens()->delete();
            }

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: 'pengguna.diperbarui',
                modul: 'manajemen_pengguna',
                referensiId: $target->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s memperbarui akun petugas %s (%s — %s).', $actor->nama, $target->nama, $target->role, $statusAkun),
            );

            return $target->fresh();
        });
    }

    /**
     * Ubah status akun petugas aktif <-> nonaktif (cabut token Sanctum saat nonaktif).
     */
    public function toggleAccountStatus(User $target, User $actor, ?string $ip = null): User
    {
        $this->ensureWebAdmin($actor);
        $this->ensureManageableTarget($target, $actor, allowSelfProfile: false);

        return DB::transaction(function () use ($target, $actor, $ip): User {
            $newStatus = $target->status_akun === User::STATUS_AKTIF
                ? User::STATUS_NONAKTIF
                : User::STATUS_AKTIF;

            $target->update([
                'status_akun' => $newStatus,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            if ($newStatus === User::STATUS_NONAKTIF) {
                $target->tokens()->delete();
            }

            $this->auditLogService->record(
                userId: $actor->id,
                aktivitas: $newStatus === User::STATUS_AKTIF ? 'pengguna.diaktifkan' : 'pengguna.dinonaktifkan',
                modul: 'manajemen_pengguna',
                referensiId: $target->id,
                ipAddress: $ip,
                deskripsi: sprintf('%s mengubah status akun %s menjadi %s.', $actor->nama, $target->nama, $newStatus),
            );

            return $target->fresh();
        });
    }

    private function ensureWebAdmin(User $actor): void
    {
        if (! in_array($actor->role, self::ADMIN_ROLES, true)) {
            throw new AuthorizationException('Hanya Staf Desa atau Kepala Desa yang berwenang mengelola akun petugas.');
        }
    }

    private function ensureManageableTarget(User $target, User $actor, bool $allowSelfProfile = false): void
    {
        if ($target->role === User::ROLE_KEPALA_DESA) {
            throw new AuthorizationException('Akun Kepala Desa dilindungi dan tidak dapat diubah atau dinonaktifkan melalui Manajemen Pengguna.');
        }

        if (! $allowSelfProfile && (int) $target->id === (int) $actor->id) {
            throw new DomainException('Akun yang sedang digunakan untuk masuk tidak dapat dinonaktifkan sendiri.');
        }

        if (! in_array($target->role, self::MANAGED_ROLES, true)) {
            throw new DomainException('Hanya akun Staf Desa dan RT / Kepala Dusun yang dapat diubah melalui Manajemen Pengguna.');
        }
    }
}
