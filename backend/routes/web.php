<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\JenisSuratController;
use App\Http\Controllers\Web\ModulePlaceholderController;
use App\Http\Controllers\Web\PendudukController;
use App\Http\Controllers\Web\PersetujuanSuratController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\SuratController;
use App\Http\Controllers\Web\VerifikasiPublikController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('home');

// Verifikasi Keaslian Dokumen Publik (UC-09, tanpa login, rate-limited)
Route::get('/verifikasi', [VerifikasiPublikController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('verifikasi.public');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:staf_desa,kepala_desa'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
        Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

        // =====================================================================
        // WAVE 3: Data Penduduk & Verifikasi Akun (UC-13)
        // =====================================================================
        Route::get('/penduduk', [PendudukController::class, 'index'])->name('penduduk.index');

        Route::middleware('role:staf_desa')->group(function (): void {
            Route::get('/penduduk/tambah', [PendudukController::class, 'create'])->name('penduduk.create');
            Route::post('/penduduk', [PendudukController::class, 'store'])->name('penduduk.store');
            Route::get('/penduduk/{penduduk}/ubah', [PendudukController::class, 'edit'])->name('penduduk.edit');
            Route::put('/penduduk/{penduduk}', [PendudukController::class, 'update'])->name('penduduk.update');
            Route::delete('/penduduk/{penduduk}', [PendudukController::class, 'destroy'])->name('penduduk.destroy');
            Route::post('/penduduk/akun/{user}/aktifkan', [PendudukController::class, 'activateAccount'])->name('penduduk.akun.aktifkan');
            Route::post('/penduduk/akun/{user}/nonaktifkan', [PendudukController::class, 'deactivateAccount'])->name('penduduk.akun.nonaktifkan');
        });

        // =====================================================================
        // WAVE 3: Master Jenis Surat (UC-14)
        // =====================================================================
        Route::get('/jenis-surat', [JenisSuratController::class, 'index'])->name('jenis-surat.index');

        Route::middleware('role:staf_desa')->group(function (): void {
            Route::get('/jenis-surat/tambah', [JenisSuratController::class, 'create'])->name('jenis-surat.create');
            Route::post('/jenis-surat', [JenisSuratController::class, 'store'])->name('jenis-surat.store');
            Route::get('/jenis-surat/{jenisSurat}/ubah', [JenisSuratController::class, 'edit'])->name('jenis-surat.edit');
            Route::put('/jenis-surat/{jenisSurat}', [JenisSuratController::class, 'update'])->name('jenis-surat.update');
            Route::delete('/jenis-surat/{jenisSurat}', [JenisSuratController::class, 'destroy'])->name('jenis-surat.destroy');
        });

        // =====================================================================
        // WAVE 3: Pengajuan Surat, Cetak Cepat QR & Private File Access (UC-15)
        // =====================================================================
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/cetak-qr', [SuratController::class, 'fastPrint'])->name('cetak-cepat');
        Route::get('/surat/lampiran/{lampiran}', [SuratController::class, 'streamAttachment'])->name('surat.lampiran');
        Route::get('/surat/{surat}/pdf', [SuratController::class, 'streamPdf'])->name('surat.pdf');
        Route::get('/surat/{surat}', [SuratController::class, 'show'])->name('surat.show');

        Route::post('/surat/{surat}/verifikasi', [SuratController::class, 'verify'])
            ->middleware('role:staf_desa')
            ->name('surat.verify');

        // =====================================================================
        // WAVE 3: Persetujuan Surat Kepala Desa (UC-16 — Strict Kepala Desa)
        // =====================================================================
        Route::middleware('role:kepala_desa')->group(function (): void {
            Route::get('/persetujuan', [PersetujuanSuratController::class, 'index'])->name('persetujuan.index');
            Route::get('/persetujuan/{surat}', [PersetujuanSuratController::class, 'show'])->name('persetujuan.show');
            Route::get('/persetujuan/{surat}/draf-pdf', [PersetujuanSuratController::class, 'draftPdf'])->name('persetujuan.draft-pdf');
            Route::post('/persetujuan/{surat}/keputusan', [PersetujuanSuratController::class, 'decide'])->name('persetujuan.decide');

            // Rute modul terjadwal Wave 4 khusus Kepala Desa
            Route::get('/pengguna', [ModulePlaceholderController::class, 'show'])
                ->defaults('judul', 'Manajemen Pengguna')
                ->defaults('gelombang', 'Wave 4')
                ->defaults('deskripsi', 'Pengelolaan akun perangkat desa, aktivasi akun warga, dan kontrol status pengguna akan diaktifkan pada Wave 4.')
                ->name('pengguna.index');

            Route::get('/log-aktivitas', [ModulePlaceholderController::class, 'show'])
                ->defaults('judul', 'Log Aktivitas')
                ->defaults('gelombang', 'Wave 4')
                ->defaults('deskripsi', 'Audit jejak aktivitas login, persetujuan surat, disposisi pengaduan, dan perubahan data penting akan diaktifkan pada Wave 4.')
                ->name('log-aktivitas.index');
        });

        // =====================================================================
        // Rute modul terjadwal Wave 4 (akses Staf Desa & Kepala Desa)
        // =====================================================================
        Route::get('/pengaduan', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Pengaduan Masyarakat')
            ->defaults('gelombang', 'Wave 4')
            ->defaults('deskripsi', 'Pengelolaan pengaduan warga, disposisi lapangan ke RT/Kepala Dusun, dan pemantauan bukti penyelesaian akan diaktifkan pada Wave 4.')
            ->name('pengaduan.index');

        Route::get('/informasi-publik', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Informasi Publik')
            ->defaults('gelombang', 'Wave 4')
            ->defaults('deskripsi', 'Pengelolaan profil desa, berita, pengumuman, dan agenda kegiatan publik akan diaktifkan pada Wave 4.')
            ->name('informasi.index');

        Route::get('/anggaran-desa', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Transparansi APBDes')
            ->defaults('gelombang', 'Wave 4')
            ->defaults('deskripsi', 'Pengelolaan pos pendapatan, belanja, dan realisasi APBDes per tahun anggaran akan diaktifkan pada Wave 4.')
            ->name('anggaran.index');

        Route::get('/laporan', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Laporan PDF')
            ->defaults('gelombang', 'Wave 4')
            ->defaults('deskripsi', 'Rekapitulasi laporan pelayanan persuratan dan pengaduan siap cetak PDF akan diaktifkan pada Wave 4.')
            ->name('laporan.index');
    });
