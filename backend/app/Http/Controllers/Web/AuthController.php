<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\LoginRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    private const ALLOWED_WEB_ROLES = [
        User::ROLE_STAF_DESA,
        User::ROLE_KEPALA_DESA,
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (
            $user
            && $user->status_akun === User::STATUS_AKTIF
            && in_array($user->role, self::ALLOWED_WEB_ROLES, true)
        ) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = Str::lower(trim($request->string('email')->toString()));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
                ]);
        }

        if ($user->status_akun !== User::STATUS_AKTIF) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            $message = $user->status_akun === User::STATUS_MENUNGGU
                ? 'Akun Anda masih menunggu verifikasi dari Staf Desa Tanjung Baru.'
                : 'Akun Anda berstatus nonaktif. Silakan hubungi Kantor Desa Tanjung Baru.';

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => $message]);
        }

        if (! in_array($user->role, self::ALLOWED_WEB_ROLES, true)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Portal Web Admin hanya untuk Staf Desa dan Kepala Desa. Masyarakat serta RT/Kepala Dusun silakan masuk melalui Aplikasi Mobile Android SID Desa Tanjung Baru.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogService->record(
            userId: $user->id,
            aktivitas: 'auth.login',
            modul: 'autentikasi',
            referensiId: $user->id,
            ipAddress: $request->ip(),
            deskripsi: sprintf('%s (%s) berhasil masuk ke Portal Web Admin.', $user->nama, $user->role),
        );

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('toast_success', 'Selamat datang kembali, '.$user->nama.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogService->record(
                userId: $user->id,
                aktivitas: 'auth.logout',
                modul: 'autentikasi',
                referensiId: $user->id,
                ipAddress: $request->ip(),
                deskripsi: sprintf('%s keluar dari Portal Web Admin.', $user->nama),
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('toast_success', 'Anda telah keluar dari Portal Web Admin.');
    }
}
