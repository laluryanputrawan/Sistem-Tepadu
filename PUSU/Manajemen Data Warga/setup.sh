#!/usr/bin/env bash
# ==============================================================================
# Setup Script - Sistem Manajemen Data Warga (Gegerung)
# ==============================================================================

set -e

# Color definitions
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}==============================================================================${NC}"
echo -e "${BLUE}        SETUP & INITIALIZATION ENVIRONMENT SISTEM MANAJEMEN DATA WARGA       ${NC}"
echo -e "${BLUE}==============================================================================${NC}\n"

# 1. Environment & Dependency Checks
echo -e "${YELLOW}[1/5] Checking System Environment & Requirements...${NC}"

# Check PHP Version (>= 8.0)
if ! command -v php &> /dev/null; then
    echo -e "${RED}ERROR: PHP is not installed or not in PATH.${NC}"
    exit 1
fi

PHP_VER=$(php -r "echo PHP_VERSION_ID;")
if [ "$PHP_VER" -lt 80000 ]; then
    echo -e "${RED}ERROR: PHP 8.0 or higher is required. Found version ID: $PHP_VER${NC}"
    exit 1
else
    echo -e "${GREEN}✓ PHP Version: $(php -r 'echo PHP_VERSION;') OK${NC}"
fi

# Check PHP Extensions
REQUIRED_EXTS=("pdo" "pdo_mysql" "zip" "gd" "xml" "mbstring")
for ext in "${REQUIRED_EXTS[@]}"; do
    if ! php -m | grep -qi "^$ext$"; then
        echo -e "${RED}ERROR: Required PHP extension '$ext' is missing.${NC}"
        exit 1
    else
        echo -e "${GREEN}✓ Extension '$ext' OK${NC}"
    fi
done

# 2. Check XAMPP & MySQL Binaries
echo -e "\n${YELLOW}[2/5] Detecting MySQL Binary...${NC}"

MYSQL_BIN=""
if [ -f "/Applications/XAMPP/xamppfiles/bin/mysql" ]; then
    MYSQL_BIN="/Applications/XAMPP/xamppfiles/bin/mysql"
elif command -v mysql &> /dev/null; then
    MYSQL_BIN="mysql"
else
    echo -e "${RED}ERROR: MySQL client binary not found in XAMPP or system PATH.${NC}"
    echo -e "${YELLOW}Please ensure XAMPP MySQL is running.${NC}"
    exit 1
fi

echo -e "${GREEN}✓ Found MySQL binary at: $MYSQL_BIN${NC}"

# 3. Check Composer & Install Vendor Packages
echo -e "\n${YELLOW}[3/5] Installing Package Dependencies (Composer)...${NC}"

if command -v composer &> /dev/null; then
    composer install --no-interaction --prefer-dist
elif [ -f "composer.phar" ]; then
    php composer.phar install --no-interaction --prefer-dist
else
    echo -e "${YELLOW}Composer CLI not found. Downloading composer.phar locally...${NC}"
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --quiet
    php -r "unlink('composer-setup.php');"
    php composer.phar install --no-interaction --prefer-dist
fi

echo -e "${GREEN}✓ Composer packages installed successfully.${NC}"

# 4. Setup Uploads Directory & Permissions
echo -e "\n${YELLOW}[4/5] Setting up Directory Permissions...${NC}"
mkdir -p uploads
chmod 777 uploads 2>/dev/null || true
chmod -R 777 uploads 2>/dev/null || true
echo -e "${GREEN}✓ Directory 'uploads/' ready with full read/write permissions.${NC}"

# 5. Initialize MySQL Database & Schema Migration
echo -e "\n${YELLOW}[5/5] Initializing Database & Schema Migration...${NC}"

DB_HOST="127.0.0.1"
DB_NAME="db_manajemen_excel"
DB_USER="root"
DB_PASS=""

# Test MySQL Connection
if ! $MYSQL_BIN -h "$DB_HOST" -u "$DB_USER" -e "SELECT 1;" &> /dev/null; then
    echo -e "${RED}ERROR: Cannot connect to MySQL server at $DB_HOST as '$DB_USER'.${NC}"
    echo -e "${YELLOW}Make sure XAMPP MySQL / MariaDB service is turned ON.${NC}"
    exit 1
fi

# Create Database if Not Exists
$MYSQL_BIN -h "$DB_HOST" -u "$DB_USER" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Execute Table Migration
$MYSQL_BIN -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" << 'SQL_MIGRATION'
CREATE TABLE IF NOT EXISTS data_penduduk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_urut INT NULL,
    no_kk VARCHAR(30) NULL,
    jumlah_jiwa INT DEFAULT 1,
    nama VARCHAR(255) NOT NULL,
    no_nik VARCHAR(30) NULL UNIQUE,
    umur INT NULL,
    tgl_lahir DATE NULL,
    status_dalam_keluarga VARCHAR(100) NULL,
    jenis_kelamin VARCHAR(20) NULL,
    pekerjaan VARCHAR(150) NULL,
    dusun VARCHAR(150) NULL,
    desa VARCHAR(150) DEFAULT 'GEGERUNG',
    kecamatan VARCHAR(150) DEFAULT 'LINGSAR',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_no_urut (no_urut),
    INDEX idx_no_kk (no_kk),
    INDEX idx_nama (nama),
    INDEX idx_nama_tgl (nama, tgl_lahir),
    INDEX idx_jk (jenis_kelamin),
    INDEX idx_dusun (dusun),
    INDEX idx_desa (desa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_MIGRATION

echo -e "${GREEN}✓ Database '$DB_NAME' & table 'data_penduduk' migrated successfully.${NC}"

echo -e "\n${BLUE}==============================================================================${NC}"
echo -e "${GREEN}              SETUP COMPLETED SUCCESSFULLY! APP IS READY TO RUN               ${NC}"
echo -e "${BLUE}==============================================================================${NC}"
echo -e "Access the web app at: http://localhost/Website/Sistem%20Manajemen%20Gegerung/Manajemen%20Data%20Warga/\n"
