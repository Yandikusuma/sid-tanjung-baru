@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Pencadangan Basis Data MySQL
echo ============================================================================
echo.

if not defined MYSQLDUMP_BIN (
    echo [GAGAL] mysqldump.exe tidak ditemukan di Laragon maupun PATH.
    echo         Pastikan MySQL Laragon terpasang di C:\laragon\bin\mysql\mysql-*\bin\
    goto :fail
)

set "BACKUP_DIR=%ROOT_DIR%\backups"
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

for /f %%T in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "TS=%%T"
set "OUT_FILE=%BACKUP_DIR%\%DB_DATABASE%_%TS%.sql"

echo Basis Data : %DB_DATABASE% (%DB_HOST%:%DB_PORT%)
echo Tujuan     : %OUT_FILE%
echo.

if defined DB_PASSWORD (
    "%MYSQLDUMP_BIN%" --host="%DB_HOST%" --port="%DB_PORT%" --user="%DB_USERNAME%" --password="%DB_PASSWORD%" --single-transaction --routines --triggers "%DB_DATABASE%" > "%OUT_FILE%"
) else (
    "%MYSQLDUMP_BIN%" --host="%DB_HOST%" --port="%DB_PORT%" --user="%DB_USERNAME%" --single-transaction --routines --triggers "%DB_DATABASE%" > "%OUT_FILE%"
)

if errorlevel 1 (
    if exist "%OUT_FILE%" del /Q "%OUT_FILE%" >nul 2>&1
    echo [GAGAL] mysqldump gagal. Pastikan MySQL Laragon sedang berjalan dan kredensial di backend\.env benar.
    goto :fail
)

for %%F in ("%OUT_FILE%") do set "OUT_SIZE=%%~zF"
if "%OUT_SIZE%"=="0" (
    del /Q "%OUT_FILE%" >nul 2>&1
    echo [GAGAL] Berkas cadangan berukuran 0 byte. Periksa layanan MySQL.
    goto :fail
)

echo [OK] Pencadangan berhasil disimpan!
echo      Lokasi : %OUT_FILE%
echo      Ukuran : %OUT_SIZE% byte
echo      Catatan: Folder backups\ otomatis diabaikan oleh .gitignore.
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 0

:fail
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
