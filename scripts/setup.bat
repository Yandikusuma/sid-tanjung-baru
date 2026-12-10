@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Instalasi Portabel Lokal (Setup Awal)
echo ============================================================================
echo.

if not defined PHP_BIN (
    echo [GAGAL] PHP 8.3+ tidak ditemukan.
    echo         Pastikan Laragon sudah terpasang dengan PHP 8.3 di C:\laragon\bin\php\
    goto :fail
)
echo [OK] PHP ditemukan     : %PHP_BIN%
"%PHP_BIN%" -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
if errorlevel 1 (
    echo [GAGAL] Versi PHP terdeteksi di bawah 8.3. Gunakan Laragon PHP 8.3+.
    "%PHP_BIN%" -v
    goto :fail
)

if not defined COMPOSER_BIN (
    echo [GAGAL] Composer tidak ditemukan di PATH maupun Laragon.
    echo         Pasang Composer atau buka melalui Laragon Terminal.
    goto :fail
)
echo [OK] Composer ditemukan: %COMPOSER_BIN%

if not defined NPM_BIN (
    echo [GAGAL] Node.js / npm tidak ditemukan.
    echo         Pasang Node.js v20/v22 LTS terlebih dahulu.
    goto :fail
)
echo [OK] npm ditemukan     : %NPM_BIN%

echo.
echo [1/6] Menyiapkan berkas konfigurasi backend\.env ...
if not exist "%BACKEND_DIR%\.env" (
    if not exist "%BACKEND_DIR%\.env.example" (
        echo [GAGAL] Berkas backend\.env.example tidak ditemukan.
        goto :fail
    )
    copy /Y "%BACKEND_DIR%\.env.example" "%BACKEND_DIR%\.env" >nul
    echo       Berhasil menyalin .env.example ke backend\.env
    call "%~dp0_detect-env.bat"
) else (
    echo       Berkas backend\.env sudah ada, tidak ditimpa.
)

echo.
echo [2/6] Memeriksa koneksi layanan MySQL (%DB_HOST%:%DB_PORT%) ...
"%PHP_BIN%" -r "$fp = @fsockopen('%DB_HOST%', (int)'%DB_PORT%', $e, $s, 3); if (!$fp) { exit(1); } fclose($fp);"
if errorlevel 1 (
    echo [GAGAL] Layanan MySQL tidak dapat dijangkau pada %DB_HOST%:%DB_PORT%.
    echo         Buka Laragon lalu klik "Start All", kemudian jalankan ulang scripts\setup.bat.
    goto :fail
)
echo [OK] Layanan MySQL aktif.

echo.
echo [3/6] Memastikan basis data "%DB_DATABASE%" tersedia ...
"%PHP_BIN%" -r "$pdo = new PDO('mysql:host=%DB_HOST%;port=%DB_PORT%', '%DB_USERNAME%', '%DB_PASSWORD%'); $pdo->exec('CREATE DATABASE IF NOT EXISTS `%DB_DATABASE%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');"
if errorlevel 1 (
    echo [GAGAL] Gagal membuat/memeriksa basis data "%DB_DATABASE%".
    echo         Periksa DB_USERNAME dan DB_PASSWORD di backend\.env.
    goto :fail
)
echo [OK] Basis data "%DB_DATABASE%" siap digunakan.

echo.
echo [4/6] Memasang dependensi PHP backend (composer install) ...
pushd "%BACKEND_DIR%"
call "%COMPOSER_BIN%" install --no-interaction --prefer-dist
if errorlevel 1 (
    popd
    echo [GAGAL] composer install gagal. Periksa koneksi internet saat instalasi pertama.
    goto :fail
)

set "APP_KEY_VAL="
for /f "usebackq tokens=1,* delims==" %%K in ("%BACKEND_DIR%\.env") do (
    if /i "%%K"=="APP_KEY" set "APP_KEY_VAL=%%L"
)
if not defined APP_KEY_VAL (
    echo       Menghasilkan APP_KEY Laravel baru ...
    "%PHP_BIN%" artisan key:generate --force
    if errorlevel 1 (
        popd
        echo [GAGAL] Gagal menghasilkan APP_KEY.
        goto :fail
    )
) else (
    echo       APP_KEY sudah terisi, dilewati.
)

echo.
echo [5/6] Memasang & membangun aset lokal Web Portal (npm install ^&^& npm run build) ...
call "%NPM_BIN%" install
if errorlevel 1 (
    popd
    echo [GAGAL] npm install gagal.
    goto :fail
)
call "%NPM_BIN%" run build
if errorlevel 1 (
    popd
    echo [GAGAL] npm run build gagal.
    goto :fail
)

echo.
echo [6/6] Menjalankan migrasi non-destruktif ^& seeder [DATA SIMULASI] ...
"%PHP_BIN%" artisan migrate --force
if errorlevel 1 (
    popd
    echo [GAGAL] Migrasi basis data gagal.
    goto :fail
)
"%PHP_BIN%" artisan db:seed --force
if errorlevel 1 (
    popd
    echo [GAGAL] Seeder data demo gagal.
    goto :fail
)
"%PHP_BIN%" artisan optimize:clear >nul 2>&1
popd

echo.
echo ============================================================================
echo   SETUP SELESAI! SID Desa Tanjung Baru siap dijalankan.
echo   Langkah berikutnya: jalankan scripts\start.bat untuk membuka server lokal.
echo   (Tidak diperlukan Flutter SDK jika menjalankan APK prebuilt di HP Android.)
echo ============================================================================
if "%NO_PAUSE%"=="0" pause
exit /b 0

:fail
echo.
echo Setup dihentikan karena terjadi kendala di atas.
if "%NO_PAUSE%"=="0" pause
exit /b 1
