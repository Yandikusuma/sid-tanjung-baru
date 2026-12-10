@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Menghentikan Server Lokal Port 8000
echo ============================================================================
echo.

set "FOUND=0"
for /f "tokens=5" %%P in ('netstat -ano -p tcp ^| findstr ":8000" ^| findstr "LISTENING"') do (
    if not "%%P"=="0" (
        echo Menghentikan proses server Laravel pada port 8000 ^(PID %%P^)...
        taskkill /PID %%P /F >nul 2>&1
        if not errorlevel 1 (
            echo [OK] Proses PID %%P berhasil dihentikan.
            set "FOUND=1"
        )
    )
)

if "%FOUND%"=="0" (
    echo [INFO] Tidak ditemukan proses server lokal yang aktif pada port 8000.
) else (
    echo.
    echo [SELESAI] Server lokal SID Tanjung Baru pada port 8000 telah dihentikan.
    echo           Layanan MySQL/Laragon lainnya tetap aman tidak terpengaruh.
)

echo.
if "%NO_PAUSE%"=="0" pause
exit /b 0
