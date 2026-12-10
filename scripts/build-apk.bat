@echo off
setlocal EnableExtensions
chcp 65001 >nul
set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"

call "%~dp0_detect-env.bat"

echo ============================================================================
echo   SID DESA TANJUNG BARU - Build APK Rilis/Demo Android (Flutter)
echo ============================================================================
echo.

if not defined FLUTTER_BIN (
    echo [GAGAL] Flutter SDK tidak ditemukan di C:\flutter\bin maupun PATH.
    echo         Skrip ini hanya diperlukan di komputer pengembang untuk membangun APK.
    goto :fail
)

echo [OK] Flutter      : %FLUTTER_BIN%
if defined JAVA_HOME echo [OK] JAVA_HOME    : %JAVA_HOME%
if defined ANDROID_HOME echo [OK] ANDROID_HOME : %ANDROID_HOME%
echo.

pushd "%MOBILE_DIR%"

echo [1/4] Mengunduh paket Flutter (flutter pub get) ...
call "%FLUTTER_BIN%" pub get
if errorlevel 1 (
    popd
    echo [GAGAL] flutter pub get gagal.
    goto :fail
)

echo.
echo [2/4] Analisis statis kode Dart (flutter analyze) ...
call "%FLUTTER_BIN%" analyze
if errorlevel 1 (
    popd
    echo [GAGAL] flutter analyze menemukan masalah. Perbaiki sebelum build APK.
    goto :fail
)

echo.
echo [3/4] Menjalankan seluruh unit ^& widget test (flutter test) ...
call "%FLUTTER_BIN%" test
if errorlevel 1 (
    popd
    echo [GAGAL] flutter test gagal.
    goto :fail
)

echo.
echo [4/4] Membangun APK Release (flutter build apk --release) ...
call "%FLUTTER_BIN%" build apk --release
if errorlevel 1 (
    popd
    echo [GAGAL] flutter build apk --release gagal.
    goto :fail
)
popd

set "SRC_APK=%MOBILE_DIR%\build\app\outputs\flutter-apk\app-release.apk"
set "DIST_DIR=%ROOT_DIR%\dist"
set "DST_APK=%DIST_DIR%\SID-Tanjung-Baru-demo.apk"

if not exist "%SRC_APK%" (
    echo [GAGAL] Berkas APK hasil build tidak ditemukan di %SRC_APK%.
    goto :fail
)

if not exist "%DIST_DIR%" mkdir "%DIST_DIR%"
copy /Y "%SRC_APK%" "%DST_APK%" >nul
if errorlevel 1 (
    echo [GAGAL] Gagal menyalin APK ke %DST_APK%.
    goto :fail
)

for %%F in ("%DST_APK%") do set "APK_SIZE=%%~zF"

echo.
echo ============================================================================
echo   [OK] APK Rilis/Demo berhasil dibangun!
echo      Berkas Sumber : %SRC_APK%
echo      Salinan Siap  : %DST_APK%
echo      Ukuran Berkas : %APK_SIZE% byte
echo      Catatan       : Folder dist\ otomatis diabaikan oleh .gitignore.
echo ============================================================================
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 0

:fail
echo.
if "%NO_PAUSE%"=="0" pause
exit /b 1
