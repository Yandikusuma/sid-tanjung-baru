<?php

use App\Http\Controllers\Web\AnggaranController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InformasiPublikController;
use App\Http\Controllers\Web\JenisSuratController;
use App\Http\Controllers\Web\LaporanController;
use App\Http\Controllers\Web\LogAktivitasController;
use App\Http\Controllers\Web\PendudukController;
use App\Http\Controllers\Web\PengaduanController;
use App\Http\Controllers\Web\PenggunaController;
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

// Media publik gambar sampul Informasi Publik (aman di Laragon Windows tanpa symlink)
Route::get('/media/informasi/{informasi}', [InformasiPublikController::class, 'streamCover'])
    ->name('media.informasi.cover');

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
        // WAVE 4: Pengaduan Masyarakat & Disposisi RT/Kadus (UC-17)
        // =====================================================================
        Route::get('/pengaduan', [PengaduanController::class, 'index'])->name('pengaduan.index');
        Route::get('/pengaduan/tanggapan/{tanggapan}/foto', [PengaduanController::class, 'streamResponsePhoto'])->name('pengaduan.tanggapan.foto');
        Route::get('/pengaduan/{pengaduan}/foto-bukti', [PengaduanController::class, 'streamInitialPhoto'])->name('pengaduan.foto-bukti');
        Route::get('/pengaduan/{pengaduan}', [PengaduanController::class, 'show'])->name('pengaduan.show');

        Route::middleware('role:staf_desa')->group(function (): void {
            Route::post('/pengaduan/{pengaduan}/disposisi', [PengaduanController::class, 'dispose'])->name('pengaduan.disposisi');
            Route::post('/pengaduan/{pengaduan}/tanggapi', [PengaduanController::class, 'respond'])->name('pengaduan.tanggapi');
        });

        // =====================================================================
        // WAVE 4: Informasi Publik & Profil Resmi Desa (UC-18)
        // =====================================================================
        Route::get('/informasi-publik', [InformasiPublikController::class, 'index'])->name('informasi.index');

        Route::middleware('role:staf_desa')->group(function (): void {
            Route::get('/informasi-publik/tambah', [InformasiPublikController::class, 'create'])->name('informasi.create');
            Route::post('/informasi-publik', [InformasiPublikController::class, 'store'])->name('informasi.store');
            Route::get('/informasi-publik/{informasi}/ubah', [InformasiPublikController::class, 'edit'])->name('informasi.edit');
            Route::put('/informasi-publik/{informasi}', [InformasiPublikController::class, 'update'])->name('informasi.update');
            Route::delete('/informasi-publik/{informasi}', [InformasiPublikController::class, 'destroy'])->name('informasi.destroy');
            Route::put('/informasi-publik/profil-desa/simpan', [InformasiPublikController::class, 'updateProfil'])->name('informasi.profil.update');
        });

        // =====================================================================
        // WAVE 4: Transparansi Anggaran Desa / APBDes (UC-19)
        // =====================================================================
        Route::get('/anggaran', [AnggaranController::class, 'index'])->name('anggaran.index');

        Route::middleware('role:staf_desa')->group(function (): void {
            Route::get('/anggaran/tambah', [AnggaranController::class, 'create'])->name('anggaran.create');
            Route::post('/anggaran', [AnggaranController::class, 'store'])->name('anggaran.store');
            Route::get('/anggaran/{anggaran}/ubah', [AnggaranController::class, 'edit'])->name('anggaran.edit');
            Route::put('/anggaran/{anggaran}', [AnggaranController::class, 'update'])->name('anggaran.update');
            Route::delete('/anggaran/{anggaran}', [AnggaranController::class, 'destroy'])->name('anggaran.destroy');
        });

        // =====================================================================
        // WAVE 4: Pusat Laporan Rekapitulasi PDF (UC-20)
        // =====================================================================
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/cetak', [LaporanController::class, 'generate'])->name('laporan.cetak');

        // =====================================================================
        // STRICT KEPALA DESA ONLY (staf_desa -> 403 Forbidden)
        // =====================================================================
        Route::middleware('role:kepala_desa')->group(function (): void {
            // Wave 3: Persetujuan Surat (UC-16)
            Route::get('/persetujuan', [PersetujuanSuratController::class, 'index'])->name('persetujuan.index');
            Route::get('/persetujuan/{surat}', [PersetujuanSuratController::class, 'show'])->name('persetujuan.show');
            Route::get('/persetujuan/{surat}/draf-pdf', [PersetujuanSuratController::class, 'draftPdf'])->name('persetujuan.draft-pdf');
            Route::post('/persetujuan/{surat}/keputusan', [PersetujuanSuratController::class, 'decide'])->name('persetujuan.decide');

            // Wave 4: Manajemen Pengguna Petugas (UC-20)
            Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
            Route::get('/pengguna/tambah', [PenggunaController::class, 'create'])->name('pengguna.create');
            Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
            Route::get('/pengguna/{pengguna}/ubah', [PenggunaController::class, 'edit'])->name('pengguna.edit');
            Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
            Route::post('/pengguna/{pengguna}/toggle-status', [PenggunaController::class, 'toggleStatus'])->name('pengguna.toggle-status');

            // Wave 4: Log Aktivitas Audit (UC-20)
            Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');
        });
    });
