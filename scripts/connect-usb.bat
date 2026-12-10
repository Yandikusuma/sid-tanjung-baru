@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Koneksi HP Android via USB (adb reverse)
echo ============================================================================
echo.

if not defined ADB_BIN (
    echo [GAGAL] adb.exe tidak ditemukan.
    echo         Pastikan Android SDK Platform-Tools terpasang di:
    echo         %LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe
    goto :fail
)

echo [OK] ADB ditemukan: %ADB_BIN%
echo.
echo Memeriksa perangkat Android yang terhubung via USB ...
"%ADB_BIN%" devices
echo.

set "DEVICE_COUNT=0"
for /f "skip=1 tokens=1,2" %%A in ('"%ADB_BIN%" devices') do (
    if "%%B"=="device" set /a DEVICE_COUNT+=1
)

if "%DEVICE_COUNT%"=="0" (
    echo [PERINGATAN] Belum ada perangkat Android berstatus "device".
    echo              1. Aktifkan USB Debugging di Opsi Pengembang HP Android.
    echo              2. Sambungkan kabel USB dan ketuk "Izinkan/Allow" pada dialog RSA HP.
    echo              3. Jalankan ulang scripts\connect-usb.bat.
    goto :fail
)

echo Meneruskan port 8000 dari HP Android ke laptop (adb reverse tcp:8000 tcp:8000) ...
"%ADB_BIN%" reverse tcp:8000 tcp:8000
if errorlevel 1 (
    echo [GAGAL] Perintah adb reverse gagal.
    goto :fail
)

echo.
echo ============================================================================
echo   [OK] Koneksi USB adb reverse aktif! (%DEVICE_COUNT% perangkat terhubung)
echo.
echo   Langkah di aplikasi mobile SID Tanjung Baru:
echo     1. Ketuk ikon Server di pojok kanan atas halaman Masuk.
echo     2. Pilih preset "USB scrcpy / adb reverse (http://127.0.0.1:8000)".
echo     3. Ketuk "Tes Koneksi Server" lalu "Simpan Alamat Server".
echo ============================================================================
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 0

:fail
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
