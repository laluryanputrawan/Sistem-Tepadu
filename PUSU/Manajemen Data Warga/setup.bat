@echo off
setlocal EnableDelayedExpansion
title Setup & Initialization Environment - Sistem Manajemen Data Warga Gegerung

echo ==============================================================================
echo   SETUP ^& INITIALIZATION ENVIRONMENT SISTEM MANAJEMEN DATA WARGA (WINDOWS)
echo ==============================================================================
echo.

:: ============================================================
:: 0. Helper: cek apakah winget tersedia
:: ============================================================
set "HAS_WINGET=0"
where winget >nul 2>nul
if %errorlevel% equ 0 set "HAS_WINGET=1"

:: ============================================================
:: 1. Check / Install PHP
:: ============================================================
echo [1/6] Checking PHP...
set "PHP_CMD="
where php >nul 2>nul
if %errorlevel% equ 0 (
    set "PHP_CMD=php"
) else if exist "C:\xampp\php\php.exe" (
    set "PATH=%PATH%;C:\xampp\php"
    set "PHP_CMD=php"
    echo [INFO] Menggunakan PHP dari XAMPP (C:\xampp\php)
) else if exist "C:\php\php.exe" (
    set "PATH=%PATH%;C:\php"
    set "PHP_CMD=php"
    echo [INFO] Menggunakan PHP portable di C:\php
)

if not defined PHP_CMD (
    echo [WARN] PHP tidak ditemukan di PATH maupun lokasi umum.
    if "%HAS_WINGET%"=="1" (
        echo [INFO] Mencoba install PHP via winget...
        winget install --id PHP.PHP.8.3 -e --accept-source-agreements --accept-package-agreements
        if !errorlevel! equ 0 (
            :: Refresh PATH di session ini (winget biasanya menambahkan ke User PATH)
            for /f "delims=" %%i in ('where php 2^>nul') do set "PHP_CMD=%%i"
            if not defined PHP_CMD (
                :: Coba lokasi umum setelah install
                if exist "%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3*\php.exe" (
                    for /f "delims=" %%i in ('dir /b /s "%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3*\php.exe" 2^>nul') do (
                        set "PATH=!PATH!;%%~dpi"
                        set "PHP_CMD=php"
                    )
                )
            )
        )
    )

    if not defined PHP_CMD (
        echo.
        echo [ERROR] PHP masih tidak ditemukan.
        echo Silakan lakukan salah satu berikut:
        echo   1. Install XAMPP dari https://www.apachefriends.org  (direkomendasikan)
        echo   2. Install PHP via winget:  winget install PHP.PHP.8.3
        echo   3. Download PHP Thread Safe dari https://windows.php.net/download/
        echo      lalu ekstrak ke C:\php dan tambahkan ke PATH.
        echo.
        pause
        exit /b 1
    )
)

for /f "delims=" %%v in ('%PHP_CMD% -r "echo PHP_VERSION;"') do set "PHP_VERSION=%%v"
echo [OK] PHP Version: %PHP_VERSION%

:: Cek ekstensi wajib
echo [INFO] Memeriksa ekstensi PHP wajib...
%PHP_CMD% -r "$exts=['pdo','pdo_mysql','zip','gd','xml','mbstring','curl','fileinfo']; $missing=[]; foreach($exts as $e){ if(!extension_loaded($e)) $missing[]=$e; } if($missing){ echo 'MISSING:'.implode(',', $missing); exit(1);} exit(0);"
if %errorlevel% neq 0 (
    echo [ERROR] Beberapa ekstensi PHP wajib belum aktif.
    echo Pastikan ekstensi berikut diaktifkan di php.ini:
    echo   extension=pdo_mysql
    echo   extension=zip
    echo   extension=gd
    echo   extension=xml
    echo   extension=mbstring
    echo   extension=curl
    echo   extension=fileinfo
    echo.
    echo Jika pakai XAMPP, biasanya sudah aktif. Jika pakai PHP portable,
    echo edit file php.ini (copy dari php.ini-development) lalu uncomment baris extension=...
    echo.
    pause
    exit /b 1
)
echo [OK] Semua ekstensi PHP wajib sudah tersedia.

:: ============================================================
:: 2. Detect / Install MySQL client
:: ============================================================
echo.
echo [2/6] Checking MySQL client...
set "MYSQL_BIN="
if exist "C:\xampp\mysql\bin\mysql.exe" (
    set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"
) else (
    where mysql >nul 2>nul
    if %errorlevel% equ 0 (
        for /f "delims=" %%i in ('where mysql') do set "MYSQL_BIN=%%i"
    )
)

if not defined MYSQL_BIN (
    echo [WARN] MySQL client tidak ditemukan.
    if "%HAS_WINGET%"=="1" (
        echo [INFO] Mencoba install MariaDB (MySQL-compatible) via winget...
        winget install --id MariaDB.Server -e --accept-source-agreements --accept-package-agreements
        if !errorlevel! equ 0 (
            timeout /t 3 >nul
            where mysql >nul 2>nul
            if !errorlevel! equ 0 (
                for /f "delims=" %%i in ('where mysql') do set "MYSQL_BIN=%%i"
            )
        )
    )
)

if not defined MYSQL_BIN (
    echo.
    echo [ERROR] MySQL client masih tidak ditemukan.
    echo Solusi yang disarankan:
    echo   1. Install XAMPP (sudah termasuk MySQL + Apache + PHP)
    echo      Download: https://www.apachefriends.org
    echo   2. Atau install MariaDB:  winget install MariaDB.Server
    echo   3. Setelah install XAMPP, pastikan service MySQL di XAMPP Control Panel sudah START.
    echo.
    pause
    exit /b 1
)
echo [OK] MySQL binary: %MYSQL_BIN%

:: ============================================================
:: 3. Composer
:: ============================================================
echo.
echo [3/6] Checking / Installing Composer...
set "COMPOSER_CMD="
where composer >nul 2>nul
if %errorlevel% equ 0 (
    set "COMPOSER_CMD=composer"
) else if exist "composer.phar" (
    set "COMPOSER_CMD=%PHP_CMD% composer.phar"
) else (
    echo [INFO] Composer tidak ditemukan. Mengunduh composer.phar...
    %PHP_CMD% -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    if exist "composer-setup.php" (
        %PHP_CMD% composer-setup.php --quiet --install-dir=. --filename=composer.phar
        %PHP_CMD% -r "unlink('composer-setup.php');"
        if exist "composer.phar" (
            set "COMPOSER_CMD=%PHP_CMD% composer.phar"
            echo [OK] composer.phar berhasil diunduh.
        )
    )
)

if not defined COMPOSER_CMD (
    echo [ERROR] Gagal mendapatkan Composer.
    echo Download manual dari https://getcomposer.org/download/ lalu letakkan composer.phar di folder ini.
    pause
    exit /b 1
)

echo [INFO] Menjalankan composer install...
call %COMPOSER_CMD% install --no-interaction --prefer-dist
if %errorlevel% neq 0 (
    echo [WARN] composer install selesai dengan warning/error. Cek output di atas.
) else (
    echo [OK] Dependencies Composer terinstall.
)

:: ============================================================
:: 4. Setup folder uploads
:: ============================================================
echo.
echo [4/6] Menyiapkan folder storage...
if not exist "uploads" (
    mkdir uploads
    echo [OK] Folder uploads/ dibuat.
) else (
    echo [OK] Folder uploads/ sudah ada.
)

:: ============================================================
:: 5. Database connection + migration
:: ============================================================
echo.
echo [5/6] Inisialisasi Database...
set "DB_HOST=127.0.0.1"
set "DB_NAME=db_manajemen_excel"
set "DB_USER=root"
set "DB_PASS="

:: Coba koneksi tanpa password dulu (default XAMPP)
"%MYSQL_BIN%" -h %DB_HOST% -u %DB_USER% -e "SELECT 1;" >nul 2>nul
if %errorlevel% neq 0 (
    echo [WARN] Koneksi MySQL gagal dengan user root tanpa password.
    echo Pastikan service MySQL/MariaDB sudah berjalan (XAMPP Control Panel -> Start MySQL).
    set /p "DB_PASS=Masukkan password MySQL untuk user '%DB_USER%' (kosongkan jika tidak ada): "
)

if defined DB_PASS (
    set "MYSQL_AUTH=-h %DB_HOST% -u %DB_USER% -p%DB_PASS%"
) else (
    set "MYSQL_AUTH=-h %DB_HOST% -u %DB_USER%"
)

"%MYSQL_BIN%" %MYSQL_AUTH% -e "SELECT 1;" >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] Tidak bisa terhubung ke MySQL di %DB_HOST% sebagai '%DB_USER%'.
    echo Pastikan:
    echo   - Service MySQL sudah di-START (XAMPP Control Panel)
    echo   - Username/password benar
    echo   - Port 3306 tidak diblok firewall
    pause
    exit /b 1
)
echo [OK] Koneksi MySQL berhasil.

:: Buat database
"%MYSQL_BIN%" %MYSQL_AUTH% -e "CREATE DATABASE IF NOT EXISTS `%DB_NAME%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if %errorlevel% neq 0 (
    echo [ERROR] Gagal membuat database %DB_NAME%.
    pause
    exit /b 1
)

:: Buat tabel
"%MYSQL_BIN%" %MYSQL_AUTH% "%DB_NAME%" -e "CREATE TABLE IF NOT EXISTS data_penduduk (id INT AUTO_INCREMENT PRIMARY KEY, no_urut INT NULL, no_kk VARCHAR(30) NULL, jumlah_jiwa INT DEFAULT 1, nama VARCHAR(255) NOT NULL, no_nik VARCHAR(30) NULL UNIQUE, umur INT NULL, tgl_lahir DATE NULL, status_dalam_keluarga VARCHAR(100) NULL, jenis_kelamin VARCHAR(20) NULL, pekerjaan VARCHAR(150) NULL, dusun VARCHAR(150) NULL, desa VARCHAR(150) DEFAULT 'GEGERUNG', kecamatan VARCHAR(150) DEFAULT 'LINGSAR', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_no_urut (no_urut), INDEX idx_no_kk (no_kk), INDEX idx_nama (nama), INDEX idx_nama_tgl (nama, tgl_lahir), INDEX idx_jk (jenis_kelamin), INDEX idx_dusun (dusun), INDEX idx_desa (desa)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
if %errorlevel% neq 0 (
    echo [ERROR] Gagal membuat tabel data_penduduk.
    pause
    exit /b 1
)
echo [OK] Database '%DB_NAME%' dan tabel 'data_penduduk' siap.

:: ============================================================
:: 6. Selesai
:: ============================================================
echo.
echo [6/6] Selesai.
echo ==============================================================================
echo                    SETUP BERHASIL! APLIKASI SIAP DIGUNAKAN
echo ==============================================================================
echo.
echo Akses aplikasi di:
echo   http://localhost/Website/Sistem%%20Manajemen%%20Gegerung/Manajemen%%20Data%%20Warga/
echo.
echo Catatan:
echo   - Pastikan Apache (atau web server) sudah berjalan.
echo   - Jika pakai XAMPP, buka XAMPP Control Panel lalu Start Apache + MySQL.
echo.
pause