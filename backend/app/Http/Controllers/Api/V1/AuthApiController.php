<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginApiRequest;
use App\Http\Requests\Api\V1\RegisterApiRequest;
use App\Http\Requests\Api\V1\UpdatePasswordApiRequest;
use App\Http\Requests\Api\V1\UpdateProfileApiRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Masyarakat;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    use ApiResponse;

    private const ALLOWED_MOBILE_ROLES = [
        User::ROLE_MASYARAKAT,
        User::ROLE_RT_KADUS,
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotifikasiService $notifikasiService,
    ) {}

    public function register(RegisterApiRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request): User {
            $matchedMasyarakat = Masyarakat::where('nik', $validated['nik'])->first();
            $masyarakatId = null;

            if ($matchedMasyarakat && ! User::where('masyarakat_id', $matchedMasyarakat->id)->exists()) {
                $masyarakatId = $matchedMasyarakat->id;
            }

            $created = User::create([
                'masyarakat_id' => $masyarakatId,
                'nama' => trim((string) $validated['nama']),
                'nik' => $validated['nik'],
                'email' => $validated['email'],
                'no_hp' => ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null,
                'password' => $validated['password'],
                'role' => User::ROLE_MASYARAKAT,
                'wilayah_rt' => $matchedMasyarakat?->rt,
                'wilayah_dusun' => $matchedMasyarakat?->dusun,
                'status_akun' => User::STATUS_MENUNGGU,
            ]);

            $this->notifikasiService->notifyRole(
                role: User::ROLE_STAF_DESA,
                judul: 'Pendaftaran Akun Warga Baru',
                pesan: sprintf(
                    'Warga %s (NIK %s) telah mendaftar dan menunggu verifikasi aktivasi akun.',
                    $created->nama,
                    $created->nik
                ),
                tipe: 'registrasi_warga',
                referensiId: $created->id,
                referensiTipe: 'users',
            );

            $this->auditLogService->record(
                userId: $created->id,
                aktivitas: 'auth.register_mobile',
                modul: 'autentikasi',
                referensiId: $created->id,
                ipAddress: $request->ip(),
                deskripsi: sprintf('Warga %s (NIK %s) mendaftar akun mobile (status menunggu).', $created->nama, $created->nik),
            );

            return $created->load('masyarakat');
        });

        return $this->successResponse(
            new UserResource($user),
            'Pendaftaran berhasil. Akun Anda menunggu verifikasi dan aktivasi oleh Staf Desa Tanjung Baru.',
            201
        );
    }

    public function login(LoginApiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = trim((string) $validated['identifier']);
        $normalizedEmail = mb_strtolower($identifier, 'UTF-8');
        $normalizedNik = preg_replace('/[\s\-]+/u', '', $identifier) ?? $identifier;
        $deviceName = $validated['device_name'] ?? 'sid-android-app';

        $user = User::with('masyarakat')
            ->where(function ($query) use ($normalizedEmail, $normalizedNik): void {
                $query->whereRaw('TRIM(LOWER(email)) = ?', [$normalizedEmail])
                    ->orWhere('nik', $normalizedNik)
                    ->orWhereHas('masyarakat', function ($masyarakatQuery) use ($normalizedNik): void {
                        $masyarakatQuery->where('nik', $normalizedNik);
                    });
            })
            ->first();

        $rawPassword = (string) $validated['password'];
        $trimmedPassword = preg_replace('/^[\s\x{00A0}\x{200B}\x{FEFF}]+|[\s\x{00A0}\x{200B}\x{FEFF}]+$/u', '', $rawPassword) ?? trim($rawPassword);
        $passwordMatches = $user !== null && (
            Hash::check($rawPassword, $user->password)
            || ($trimmedPassword !== $rawPassword && Hash::check($trimmedPassword, $user->password))
        );

        if (! $user || ! $passwordMatches) {
            return $this->errorResponse('Email/NIK atau kata sandi tidak sesuai.', 401);
        }

        if (! in_array($user->role, self::ALLOWED_MOBILE_ROLES, true)) {
            return $this->errorResponse(
                'Aplikasi Mobile Android hanya untuk Masyarakat dan RT/Kepala Dusun. Staf Desa dan Kepala Desa silakan masuk melalui Portal Web Admin.',
                403
            );
        }

        if ($user->status_akun !== User::STATUS_AKTIF) {
            $message = $user->status_akun === User::STATUS_MENUNGGU
                ? 'Akun Anda masih menunggu verifikasi dan aktivasi oleh Staf Desa Tanjung Baru.'
                : 'Akun Anda berstatus nonaktif. Silakan hubungi Kantor Desa Tanjung Baru.';

            return $this->errorResponse($message, 403);
        }

        $token = $user->createToken($deviceName)->plainTextToken;
        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'auth.login_mobile',
            modul: 'autentikasi',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s (%s) berhasil masuk melalui aplikasi mobile.', $user->nama, $user->role),
        );

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->fresh('masyarakat')),
        ], 'Berhasil masuk ke SID Desa Tanjung Baru.');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogService->record(
                userId: $user->id,
                aktivitas: 'auth.logout_mobile',
                modul: 'autentikasi',
                referensiId: $user->id,
                ipAddress: $request->ip(),
                deskripsi: sprintf('%s keluar dari aplikasi mobile.', $user->nama),
            );

            $user->currentAccessToken()?->delete();
        }

        return $this->successResponse(null, 'Berhasil keluar dari aplikasi.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('masyarakat');
        $unreadCount = Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_at')
            ->count();

        return $this->successResponse([
            'user' => new UserResource($user),
            'unread_notifications_count' => $unreadCount,
        ], 'Profil pengguna berhasil diambil.');
    }

    public function updateProfile(UpdateProfileApiRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->update([
            'nama' => trim((string) $validated['nama']),
            'no_hp' => ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null,
        ]);

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'profil.diperbarui_mobile',
            modul: 'profil',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s memperbarui profil akun melalui aplikasi mobile.', $user->nama),
        );

        return $this->successResponse(
            new UserResource($user->fresh('masyarakat')),
            'Profil akun berhasil diperbarui.'
        );
    }

    public function updatePassword(UpdatePasswordApiRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update([
            'password' => $request->string('password')->toString(),
        ]);

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'profil.ubah_password_mobile',
            modul: 'profil',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s mengubah kata sandi melalui aplikasi mobile.', $user->nama),
        );

        return $this->successResponse(null, 'Kata sandi akun berhasil diperbarui.');
    }
}
