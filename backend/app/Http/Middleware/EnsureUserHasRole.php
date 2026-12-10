<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pastikan pengguna terautentikasi, status_akun === 'aktif', dan role diizinkan.
     * Mengembalikan envelope JSON standar untuk permintaan /api/* atau expectsJson().
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $isApi = $request->is('api/*') || $request->expectsJson();
        $user = $request->user();

        if (! $user) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi autentikasi tidak valid atau telah berakhir. Silakan masuk kembali.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if ($user->status_akun !== User::STATUS_AKTIF) {
            if ($isApi) {
                $user->currentAccessToken()?->delete();

                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda tidak aktif atau masih menunggu verifikasi Staf Desa.',
                ], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Akun Anda tidak aktif atau belum diverifikasi. Silakan hubungi Kantor Desa Tanjung Baru.',
                ]);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk layanan ini.',
                ], 403);
            }

            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
