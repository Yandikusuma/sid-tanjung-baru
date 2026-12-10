<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ModulePlaceholderController;
use App\Http\Controllers\Web\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('home');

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

        // Rute modul terjadwal Wave 3 & Wave 4 (akses Staf Desa & Kepala Desa)
        Route::get('/pengajuan-surat', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Pengajuan Surat')
            ->defaults('gelombang', 'Wave 3')
            ->defaults('deskripsi', 'Verifikasi berkas pengajuan surat warga, permintaan perbaikan, serta penerbitan dokumen resmi akan diaktifkan pada Wave 3.')
            ->name('surat.index');

        Route::get('/cetak-cepat', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Cetak Cepat QR Kantor Desa')
            ->defaults('gelombang', 'Wave 3')
            ->defaults('deskripsi', 'Pencarian cepat menggunakan QR SIDTB atau kode cetak 6 karakter untuk pencetakan PDF instan di loket desa akan diaktifkan pada Wave 3.')
            ->name('cetak-cepat');

        Route::get('/pengaduan', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Pengaduan Masyarakat')
            ->defaults('gelombang', 'Wave 4')
            ->defaults('deskripsi', 'Pengelolaan pengaduan warga, disposisi lapangan ke RT/Kepala Dusun, dan pemantauan bukti penyelesaian akan diaktifkan pada Wave 4.')
            ->name('pengaduan.index');

        Route::get('/penduduk', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Data Penduduk')
            ->defaults('gelombang', 'Wave 3')
            ->defaults('deskripsi', 'Pengelolaan data master kependudukan Desa Tanjung Baru (NIK, KK, RT/Dusun) akan diaktifkan pada Wave 3.')
            ->name('penduduk.index');

        Route::get('/jenis-surat', [ModulePlaceholderController::class, 'show'])
            ->defaults('judul', 'Master Jenis Surat')
            ->defaults('gelombang', 'Wave 3')
            ->defaults('deskripsi', 'Konfigurasi 7 jenis surat dinamis beserta syarat lampiran dan format nomor surat akan diaktifkan pada Wave 3.')
            ->name('jenis-surat.index');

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

        // Rute khusus Kepala Desa (RBAC Strict: staf_desa -> 403 Forbidden)
        Route::middleware('role:kepala_desa')->group(function (): void {
            Route::get('/persetujuan', [ModulePlaceholderController::class, 'show'])
                ->defaults('judul', 'Persetujuan Surat')
                ->defaults('gelombang', 'Wave 3')
                ->defaults('deskripsi', 'Persetujuan akhir surat oleh Kepala Desa beserta penerbitan otomatis nomor surat, QR verifikasi, kode cetak, dan PDF akan diaktifkan pada Wave 3.')
                ->name('persetujuan.index');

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
    });
