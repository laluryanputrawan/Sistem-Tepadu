@echo off
setlocal enabledelayedexpansion
title Windows Maintenance Tool (MT) - Sistem Manajemen Data Warga Gegerung

:menu
cls
echo ==============================================================================
echo        WINDOWS MAINTENANCE TOOL (MT) - SISTEM MANAJEMEN DATA WARGA
echo ==============================================================================
echo  1. [LINT]     Jalankan Diagnostik PHP Syntax & Lint Check
echo  2. [MIGRATE]  Reset Database & Migration Ulang (Fresh Initial State)
echo  3. [CHECK]    Cek Status Server XAMPP, PHP & MySQL
echo  4. [COMPOSER] Install / Update Paket Composer (PhpSpreadsheet, ZipStream)
echo  5. [CLEAN]    Bersihkan Berkas Upload Dataset Sementara (Folder uploads/)
echo  6. [OPEN]     Buka Aplikasi di Browser Default
echo  7. [EXIT]     Keluar dari Maintenance Tool
echo ==============================================================================
set /p opt="Pilih Menu Maintenance [1-7]: "

if "%opt%"=="1" goto lint_check
if "%opt%"=="2" goto reset_db
if "%opt%"=="3" goto check_status
if "%opt%"=="4" goto update_composer
if "%opt%"=="5" goto clean_uploads
if "%opt%"=="6" goto open_browser
if "%opt%"=="7" goto end

echo.
echo [Peringatan] Pilihan tidak valid! Silakan masukkan angka 1-7.
timeout /t 2 >nul
goto menu

:lint_check
cls
echo ==============================================================================
echo                       MENJALANKAN DIAGNOSTIK PHP LINT                       
echo ==============================================================================
echo.
php -r "
$files = array_merge(
    glob('*.php'),
    glob('app/*.php'),
    glob('app/*/*.php'),
    glob('config/*.php'),
    glob('views/*.php'),
    glob('views/*/*.php')
);
$errors = 0;
foreach ($files as $f) {
    $out = [];
    $ret = 0;
    exec('php -l \"' . $f . '\"', $out, $ret);
    if ($ret !== 0) {
        echo '[FAIL] ' . $f . PHP_EOL;
        $errors++;
    } else {
        echo '[OK]   ' . $f . PHP_EOL;
    }
}
if ($errors === 0) {
    echo PHP_EOL . '>>> BERHASIL! Tidak ada sintaks PHP yang bermasalah. <<<' . PHP_EOL;
} else {
    echo PHP_EOL . '>>> DITEMUKAN ' . $errors . ' ERROR SINTAKS! <<<' . PHP_EOL;
}
"
echo.
pause
goto menu

:reset_db
cls
echo ==============================================================================
echo                 RESET DATABASE & MIGRATION ULANG (WINDOWS)                   
echo ==============================================================================
echo.
echo PERINGATAN: Tindakan ini akan menghapus database 'db_manajemen_excel'
echo dan membuat tabel 'data_penduduk' kembali dari nol!
echo.
set /p confirm="Apakah Anda yakin ingin melanjutkan? (y/n): "
if /i "%confirm%" neq "y" goto menu

set MYSQL_BIN=mysql
if exist "C:\xampp\mysql\bin\mysql.exe" set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"

"%MYSQL_BIN%" -u root -e "DROP DATABASE IF EXISTS `db_manajemen_excel`;"
echo Database lama berhasil dihapus.
call setup.bat
goto menu

:check_status
cls
echo ==============================================================================
echo                       CEK STATUS PHP & MYSQL XAMPP                           
echo ==============================================================================
echo.
where php >nul 2>nul
if %errorlevel% equ 0 (
    echo [OK] PHP CLI terdeteksi.
    php -v
) else (
    echo [ERROR] PHP CLI tidak ditemukan di PATH!
)
echo.

set MYSQL_BIN=mysql
if exist "C:\xampp\mysql\bin\mysql.exe" set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"

"%MYSQL_BIN%" -u root -e "SELECT VERSION() as 'MySQL Version', NOW() as 'Server Time';" 2>nul
if %errorlevel% equ 0 (
    echo [OK] Layanan MySQL XAMPP Aktif & Terhubung.
) else (
    echo [ERROR] Layanan MySQL XAMPP Tidak Aktif atau Gagal Terhubung!
)
echo.
pause
goto menu

:update_composer
cls
echo ==============================================================================
echo                       MEMPERBARUI DEPENDENSI COMPOSER                         
echo ==============================================================================
echo.
where composer >nul 2>nul
if %errorlevel% equ 0 (
    call composer update --no-interaction
) else if exist "composer.phar" (
    php composer.phar update --no-interaction
) else (
    echo Download composer.phar...
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --quiet
    php -r "unlink('composer-setup.php');"
    php composer.phar update --no-interaction
)
echo.
echo [OK] Proses Composer Selesai.
pause
goto menu

:clean_uploads
cls
echo ==============================================================================
echo                   MEMBERSINKAN BERKAS UPLOAD SEMENTARA                       
echo ==============================================================================
echo.
if exist "uploads" (
    del /q /f "uploads\*.*" 2>nul
    echo [OK] Seluruh berkas dataset di folder 'uploads/' berhasil dibersihkan.
) else (
    echo [INFO] Folder 'uploads/' belum ada.
)
echo.
pause
goto menu

:open_browser
cls
echo Membuka aplikasi di browser default...
start http://localhost/Website/Sistem%%20Manajemen%%20Gegerung/Manajemen%%20Data%%20Warga/
goto menu

:end
echo.
echo Terimakasih! Maintenance Tool ditutup.
exit /b 0
