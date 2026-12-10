@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Pembaruan Aman Repositori ^& Aplikasi
echo ============================================================================
echo.

if not defined PHP_BIN (
    echo [GAGAL] PHP 8.3+ tidak ditemukan. Pastikan Laragon terpasang.
    goto :fail
)
if not defined COMPOSER_BIN (
    echo [GAGAL] Composer tidak ditemukan.
    goto :fail
)
if not defined NPM_BIN (
    echo [GAGAL] npm / Node.js tidak ditemukan.
    goto :fail
)

echo [1/5] Mengambil pembaruan kode dari Git (git pull) ...
pushd "%ROOT_DIR%"
git pull
if errorlevel 1 (
    popd
    echo [GAGAL] git pull gagal. Periksa koneksi atau status perubahan lokal.
    goto :fail
)
popd

echo.
echo [2/5] Memperbarui dependensi PHP backend (composer install) ...
pushd "%BACKEND_DIR%"
call "%COMPOSER_BIN%" install --no-interaction --prefer-dist
if errorlevel 1 (
    popd
    echo [GAGAL] composer install gagal.
    goto :fail
)

echo.
echo [3/5] Membangun ulang aset Web Portal (npm run build) ...
call "%NPM_BIN%" run build
if errorlevel 1 (
    popd
    echo [GAGAL] npm run build gagal.
    goto :fail
)

echo.
echo [4/5] Menjalankan migrasi non-destruktif (php artisan migrate --force) ...
"%PHP_BIN%" artisan migrate --force
if errorlevel 1 (
    popd
    echo [GAGAL] Migrasi gagal. Pastikan MySQL Laragon sedang berjalan.
    goto :fail
)

echo.
echo [5/5] Membersihkan cache konfigurasi ^& tampilan ...
"%PHP_BIN%" artisan optimize:clear
popd

echo.
echo ============================================================================
echo   PEMBARUAN SELESAI! Jalankan scripts\start.bat untuk memulai server.
echo ============================================================================
if "%NO_PAUSE%"=="0" pause
exit /b 0

:fail
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
