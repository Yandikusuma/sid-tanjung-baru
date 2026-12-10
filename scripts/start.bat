@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Menjalankan Server Lokal (Web Admin ^& REST API)
echo ============================================================================
echo.

if not defined PHP_BIN (
    echo [GAGAL] PHP 8.3+ tidak ditemukan. Pastikan Laragon terpasang.
    goto :fail
)

if not exist "%BACKEND_DIR%\.env" (
    echo [GAGAL] Berkas backend\.env belum ada.
    echo         Jalankan scripts\setup.bat terlebih dahulu.
    goto :fail
)

"%PHP_BIN%" -r "$fp = @fsockopen('%DB_HOST%', (int)'%DB_PORT%', $e, $s, 3); if (!$fp) { exit(1); } fclose($fp);"
if errorlevel 1 (
    echo [GAGAL] MySQL belum berjalan pada %DB_HOST%:%DB_PORT%.
    echo         Buka Laragon, klik "Start All", lalu jalankan ulang scripts\start.bat.
    goto :fail
)

echo [OK] PHP aktif   : %PHP_BIN%
echo [OK] MySQL aktif : %DB_HOST%:%DB_PORT% (DB: %DB_DATABASE%)
echo.
echo ----------------------------------------------------------------------------
echo   ALAMAT AKSES SIAP PAKAI
echo ----------------------------------------------------------------------------
echo   Web Portal Admin (Browser)    : http://127.0.0.1:8000
echo   Verifikasi QR Publik (Web)    : http://127.0.0.1:8000/verifikasi
echo   Mobile Android Emulator       : http://10.0.2.2:8000
echo   Mobile HP USB (adb reverse)   : http://127.0.0.1:8000
echo.
echo   Alamat IP LAN / Hotspot PC ini (untuk HP Android via Wi-Fi/Hotspot):
powershell -NoProfile -Command "Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' -and $_.PrefixOrigin -ne 'WellKnown' } | Select-Object -ExpandProperty IPAddress -Unique | ForEach-Object { Write-Output ('    -> http://' + $_ + ':8000') }"
echo ----------------------------------------------------------------------------
echo.
echo Tekan Ctrl+C untuk menghentikan server, atau jalankan scripts\stop.bat.
echo.

pushd "%BACKEND_DIR%"
"%PHP_BIN%" artisan serve --host=0.0.0.0 --port=8000
set "EXIT_CODE=%ERRORLEVEL%"
popd

if not "%EXIT_CODE%"=="0" (
    echo.
    echo [INFO] Server berhenti dengan kode keluar %EXIT_CODE%.
    if "%NO_PAUSE%"=="0" pause
)
exit /b %EXIT_CODE%

:fail
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
