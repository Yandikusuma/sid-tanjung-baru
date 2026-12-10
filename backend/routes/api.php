<?php

use App\Http\Controllers\Api\V1\AnggaranApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InformasiPublikApiController;
use App\Http\Controllers\Api\V1\NotifikasiApiController;
use App\Http\Controllers\Api\V1\PengaduanApiController;
use App\Http\Controllers\Api\V1\SuratApiController;
use App\Http\Controllers\Api\V1\VerifikasiApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // =========================================================================
    // Public Endpoints
    // =========================================================================
    Route::get('/health', HealthController::class);

    Route::middleware('throttle:api-auth')->group(function (): void {
        Route::post('/auth/register', [AuthApiController::class, 'register']);
        Route::post('/auth/login', [AuthApiController::class, 'login']);
    });

    Route::get('/verifikasi-dokumen/{kode}', [VerifikasiApiController::class, 'verify'])
        ->middleware('throttle:api-verify');

    // =========================================================================
    // Authenticated Mobile Endpoints (Sanctum + masyarakat / rt_kadus)
    // =========================================================================
    Route::middleware(['auth:sanctum', 'role:masyarakat,rt_kadus', 'throttle:api-general'])->group(function (): void {
        // Auth & Profile (UC-02, UC-03)
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::put('/auth/profile', [AuthApiController::class, 'updateProfile']);
        Route::put('/auth/password', [AuthApiController::class, 'updatePassword']);
        // Compatibility aliases matching docs/API_CONTRACT.md
        Route::put('/profile', [AuthApiController::class, 'updateProfile']);
        Route::put('/password', [AuthApiController::class, 'updatePassword']);

        // Informasi Publik & Profil Desa (UC-04)
        Route::get('/profil-desa', [InformasiPublikApiController::class, 'profilDesa']);
        Route::get('/informasi-publik', [InformasiPublikApiController::class, 'index']);
        Route::get('/informasi-publik/{slug}', [InformasiPublikApiController::class, 'show']);

        // Transparansi APBDes (UC-05)
        Route::get('/anggaran-desa', [AnggaranApiController::class, 'index']);

        // Notifikasi & Incremental Polling (UC-10)
        Route::get('/notifikasi', [NotifikasiApiController::class, 'index']);
        Route::patch('/notifikasi/baca-semua', [NotifikasiApiController::class, 'markAllRead']);
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiApiController::class, 'markRead']);

        // Authenticated Private Complaint Media (strict owner OR assigned rt_kadus)
        Route::get('/pengaduan/tanggapan/{tanggapan}/foto', [PengaduanApiController::class, 'streamResponsePhoto']);
        Route::get('/pengaduan/{pengaduan}/foto-bukti', [PengaduanApiController::class, 'streamInitialPhoto']);

        // =====================================================================
        // Masyarakat Only (UC-06, UC-07, UC-08)
        // =====================================================================
        Route::middleware('role:masyarakat')->group(function (): void {
            Route::get('/jenis-surat', [SuratApiController::class, 'jenisSurat']);
            Route::get('/surat', [SuratApiController::class, 'index']);
            Route::post('/surat', [SuratApiController::class, 'store']);
            Route::get('/surat/lampiran/{lampiran}', [SuratApiController::class, 'attachment']);
            Route::get('/surat/{surat}/pdf', [SuratApiController::class, 'pdf']);
            Route::post('/surat/{surat}/perbaikan', [SuratApiController::class, 'repair']);
            Route::get('/surat/{surat}', [SuratApiController::class, 'show']);

            Route::get('/pengaduan', [PengaduanApiController::class, 'index']);
            Route::post('/pengaduan', [PengaduanApiController::class, 'store']);
            Route::get('/pengaduan/{pengaduan}', [PengaduanApiController::class, 'show']);
        });

        // =====================================================================
        // RT / Kepala Dusun Only (UC-11)
        // =====================================================================
        Route::middleware('role:rt_kadus')->group(function (): void {
            Route::get('/rt/pengaduan', [PengaduanApiController::class, 'rtIndex']);
            Route::get('/rt/pengaduan/{pengaduan}', [PengaduanApiController::class, 'rtShow']);
            Route::post('/rt/pengaduan/{pengaduan}/tindak-lanjut', [PengaduanApiController::class, 'rtFollowUp']);
        });
    });
});
