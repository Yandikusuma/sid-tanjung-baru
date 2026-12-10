@echo off
REM ============================================================================
REM Helper Internal: Deteksi Otomatis Lingkungan Laragon, PHP 8.3+, MySQL & SDK
REM ============================================================================

for %%I in ("%~dp0..") do set "ROOT_DIR=%%~fI"
set "BACKEND_DIR=%ROOT_DIR%\backend"
set "MOBILE_DIR=%ROOT_DIR%\mobile"

REM --- Deteksi PHP 8.3+ dari Laragon (prioritas tertinggi), fallback ke PATH ---
set "PHP_BIN="
set "PHP_DIR="
for /d %%D in ("C:\laragon\bin\php\php-8.3*") do (
    if exist "%%~fD\php.exe" (
        set "PHP_BIN=%%~fD\php.exe"
        set "PHP_DIR=%%~fD"
    )
)
if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-8.4*") do (
        if exist "%%~fD\php.exe" (
            set "PHP_BIN=%%~fD\php.exe"
            set "PHP_DIR=%%~fD"
        )
    )
)
if not defined PHP_BIN (
    for /f "delims=" %%P in ('where php 2^>nul') do (
        if not defined PHP_BIN (
            set "PHP_BIN=%%~fP"
            set "PHP_DIR=%%~dpP"
        )
    )
)
if defined PHP_DIR (
    set "PATH=%PHP_DIR%;%PATH%"
)

REM --- Deteksi MySQL & mysqldump dari Laragon, fallback ke PATH ---
set "MYSQL_BIN="
set "MYSQLDUMP_BIN="
for /d %%D in ("C:\laragon\bin\mysql\mysql-*") do (
    if exist "%%~fD\bin\mysql.exe" set "MYSQL_BIN=%%~fD\bin\mysql.exe"
    if exist "%%~fD\bin\mysqldump.exe" set "MYSQLDUMP_BIN=%%~fD\bin\mysqldump.exe"
)
if not defined MYSQL_BIN (
    for /f "delims=" %%M in ('where mysql 2^>nul') do (
        if not defined MYSQL_BIN set "MYSQL_BIN=%%~fM"
    )
)
if not defined MYSQLDUMP_BIN (
    for /f "delims=" %%M in ('where mysqldump 2^>nul') do (
        if not defined MYSQLDUMP_BIN set "MYSQLDUMP_BIN=%%~fM"
    )
)

REM --- Deteksi Composer ---
set "COMPOSER_BIN="
for /f "delims=" %%C in ('where composer 2^>nul') do (
    if not defined COMPOSER_BIN set "COMPOSER_BIN=%%~fC"
)
if not defined COMPOSER_BIN (
    if exist "C:\laragon\bin\composer\composer.bat" set "COMPOSER_BIN=C:\laragon\bin\composer\composer.bat"
)

REM --- Deteksi Node / NPM ---
set "NPM_BIN="
for /f "delims=" %%N in ('where npm 2^>nul') do (
    if not defined NPM_BIN set "NPM_BIN=%%~fN"
)

REM --- Deteksi Flutter, Java JBR, & Android SDK / ADB ---
set "FLUTTER_BIN="
if exist "C:\flutter\bin\flutter.bat" set "FLUTTER_BIN=C:\flutter\bin\flutter.bat"
if not defined FLUTTER_BIN (
    for /f "delims=" %%F in ('where flutter 2^>nul') do (
        if not defined FLUTTER_BIN set "FLUTTER_BIN=%%~fF"
    )
)
if defined FLUTTER_BIN (
    for %%F in ("%FLUTTER_BIN%") do set "PATH=%%~dpF;%PATH%"
)

if not defined JAVA_HOME (
    if exist "C:\Program Files\Android\Android Studio\jbr\bin\java.exe" (
        set "JAVA_HOME=C:\Program Files\Android\Android Studio\jbr"
    )
)
if defined JAVA_HOME (
    set "PATH=%JAVA_HOME%\bin;%PATH%"
)

if not defined ANDROID_HOME (
    if exist "%LOCALAPPDATA%\Android\Sdk" set "ANDROID_HOME=%LOCALAPPDATA%\Android\Sdk"
)

set "ADB_BIN="
if defined ANDROID_HOME (
    if exist "%ANDROID_HOME%\platform-tools\adb.exe" set "ADB_BIN=%ANDROID_HOME%\platform-tools\adb.exe"
)
if not defined ADB_BIN (
    for /f "delims=" %%A in ('where adb 2^>nul') do (
        if not defined ADB_BIN set "ADB_BIN=%%~fA"
    )
)

REM --- Baca Konfigurasi DB dari backend\.env (fallback nilai default lokal) ---
set "DB_HOST=127.0.0.1"
set "DB_PORT=3306"
set "DB_DATABASE=sid_tanjung_baru"
set "DB_USERNAME=root"
set "DB_PASSWORD="
if exist "%BACKEND_DIR%\.env" (
    for /f "usebackq tokens=1,* delims==" %%K in ("%BACKEND_DIR%\.env") do (
        if /i "%%K"=="DB_HOST" set "DB_HOST=%%L"
        if /i "%%K"=="DB_PORT" set "DB_PORT=%%L"
        if /i "%%K"=="DB_DATABASE" set "DB_DATABASE=%%L"
        if /i "%%K"=="DB_USERNAME" set "DB_USERNAME=%%L"
        if /i "%%K"=="DB_PASSWORD" set "DB_PASSWORD=%%L"
    )
)
exit /b 0
