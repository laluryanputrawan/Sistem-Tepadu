# MAINTENANCE & DEVELOPER GUIDE
## Sistem Manajemen Data Warga Gegerung

Dokumentasi teknis untuk pemeliharaan (*maintenance*), pengembangan ulang (*refactoring*), serta instruksi deployment aplikasi **Sistem Manajemen Data Warga (Gegerung)**.

---

## 1. System Requirements & Environment

| Dependency | Required Version | Extension / Module Requirement |
| :--- | :--- | :--- |
| **PHP** | `>= 8.0` (Recommended `8.1` / `8.2`) | `pdo`, `pdo_mysql`, `zip`, `gd`, `xml`, `mbstring` |
| **MySQL / MariaDB** | `>= 5.7` / `>= 10.4` | InnoDB engine, `utf8mb4_unicode_ci` charset |
| **Server Environment** | XAMPP / Apache / Nginx | `mod_rewrite` enabled, `file_uploads` enabled |
| **Package Manager** | Composer `>= 2.0` | `phpoffice/phpspreadsheet ^5.9`, `maennchen/zipstream-php` |
| **Client Stack** | Modern Browser | ES6 JS, Fetch API, Tailwind Utility CSS |

---

## 2. Directory & Architecture Structure

Proyek menggunakan arsitektur **MVC (Model-View-Controller)** murni tanpa framework berat untuk performa maksimal pada environment XAMPP:

```
Manajemen Data Warga/
├── app/
│   ├── Controllers/
│   │   ├── DashboardController.php   # Request handler untuk Beranda & pencarian cepat
│   │   ├── ResidentController.php    # CRUD Data Penduduk & AJAX Live Duplicate API
│   │   ├── DatasetController.php     # Detail dataset Excel, mapping kolom, & sync
│   │   ├── ExportController.php      # Export data ke Excel (.xlsx) / CSV
│   │   └── UploadController.php      # Upload handler dataset Excel baru
│   ├── Services/
│   │   ├── ResidentService.php       # Core business logic validasi & anti-duplikat
│   │   ├── ExcelReaderService.php    # Parsing & chunk reading file Excel
│   │   ├── ExcelExportService.php    # Builder dokumen spreadsheet export
│   │   └── UploadService.php         # Storing & verifikasi file upload
│   ├── Repositories/
│   │   ├── ResidentRepository.php    # Query builder SQL, chunk batch upsert, & stats
│   │   └── DatasetRepository.php     # File-system storage manager dataset Excel
│   ├── Validators/
│   │   ├── ResidentValidator.php     # Sanitizer & validator payload data warga
│   │   └── FileValidator.php         # Verifikasi extension, MIME type, & size
│   └── Helpers/
│       ├── Response.php              # JSON response helper
│       ├── Sanitizer.php             # XSS sanitizer (`htmlspecialchars`)
│       ├── Security.php              # CSRF Token generator & validator
│       └── Format.php                # Date & string formatter
├── config/
│   ├── app.php                       # Timezone, upload path, & Database credentials
│   ├── database.php                  # Singleton PDO Connection Manager
│   └── excel.php                     # Layout mapping kolom Excel default (Start Row: 8)
├── views/
│   ├── dashboard.php                 # UI Beranda, statistik dusun, & quick search
│   ├── list.php                      # UI Tabel Data Penduduk (CRUD & Filter)
│   ├── detail_dataset.php            # UI Detail Dataset & Pemetaan Kolom Excel
│   ├── upload_excel.php              # UI Form Upload Dataset Excel
│   ├── components/                   # Navbar & Sidebar layout
│   └── layouts/                      # Header & Footer wrapper
├── assets/
│   ├── js/
│   │   ├── anti-duplicate-live.js    # Live real-time AJAX check (NIK/KK/Nama)
│   │   ├── date-helper.js            # Auto-fill NIK -> DOB/Age/Gender & Year Dropdown
│   │   ├── toast.js                  # Top-center slide down/up toast notification
│   │   ├── dashboard.js              # Client-side table filter
│   │   └── datatable.js              # Sorting & pagination client logic
│   └── css/                          # Custom Vanilla CSS tokens
├── uploads/                          # Direktori penyimpanan file Excel dataset
├── composer.json                     # Dependency specification
├── setup.sh                          # Automated installation & migration script
└── MAINTENANCE.md                    # Developer maintenance documentation
```

---

## 3. Database Schema & Indexing Strategy

Tabel utama: `data_penduduk` pada database `db_manajemen_excel`.

```sql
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
```

### Penjelasan Index:
- `no_nik` (`UNIQUE`): Mencegah duplikasi data warga di tingkat database (Race-Condition Protection).
- `idx_no_kk`: Mengoptimalkan agregasi `jumlah_jiwa` se-keluarga dan pencarian KK.
- `idx_nama` & `idx_nama_tgl`: Mempercepat pencarian universal dan peringatan nama sama.
- `idx_dusun` & `idx_jk`: Mempercepat pengelompokan statistik per dusun & gender di Dashboard.

---

## 4. Anti-Duplicate Business Rules & Validation Architecture

Sistem anti-duplikat terintegrasi pada **Client-Side (AJAX Real-Time)** dan **Server-Side (`ResidentService.php`)**.

### Level Validasi:

| Level | Kategori | Syarat Trigger | Status Simpan | Respon & Visual UI |
| :---: | :--- | :--- | :---: | :--- |
| **Level 1** | **MERAH** | NIK (16 digit) sudah terdaftar di database | **DITOLAK / BLOCKED** | Alert Merah (`alert-danger`), Toast Slide Down Red, Input Border Merah (`#e11d48`), Tombol Submit **Disabled**. |
| **Level 2** | **KUNING** | NIK unik/kosong, namun Nama lengkap sama dengan warga lain | **BERHASIL DENGAN CATATAN** | Alert Kuning (`bg-amber-50`), Toast Slide Down Yellow, Input Border Kuning (`#f59e0b`), Peringatan Nama Sama. |
| **Level 3** | **HIJAU** | No. KK sama dengan anggota keluarga di database | **BERHASIL** | Alert Hijau (`alert-success`), Toast Slide Down Green, Input Border Hijau (`#059669`), Info Anggota KK. |

### Endpoint AJAX Live Check:
- **URL**: `index.php?ajax=check_duplicate_live` atau `list.php?ajax=check_duplicate_live`
- **Method**: `GET`
- **Params**: `no_nik`, `no_kk`, `nama`, `id` (opsional jika mode edit)
- **Response Format**:
```json
{
  "nik": { "exists": true, "color": "red", "message": "❌ NIK GANDA..." },
  "kk": { "exists": true, "color": "green", "message": "📌 Info No. KK..." },
  "nama": { "exists": true, "color": "yellow", "message": "⚠️ Peringatan Nama Sama..." }
}
```

---

## 5. NIK Auto-Extraction Engine (`assets/js/date-helper.js`)

Sistem mengekstrak informasi Tanggal Lahir, Umur, dan Gender secara otomatis dari 16 digit NIK berdasarkan struktur nasional NIK Indonesia (`DDMMYY` pada digit ke-7 sampai 12):

1. **Laki-laki**: Digit 7-8 $\rightarrow$ Tanggal `01` s/d `31`.
2. **Perempuan**: Digit 7-8 $\rightarrow$ Tanggal $+40$ (`41` s/d `71` $\rightarrow$ Tanggal sebenarnya = `Digit - 40`).
3. **Tahun Lahir**: Digit 11-12. Jika $\le \text{Tahun Berjalan \% 100}$, dianggap abad 2000-an (`20YY`), selain itu 1900-an (`19YY`).

Selain NIK, tersedia **Quick Year Selector Dropdown (`1930 - Tahun Berjalan`)** di bawah kolom Tanggal Lahir untuk mempermudah pemilihan tahun lahir tanpa batasan mask bawaan browser.

---

## 6. Maintenance Commands & Quick Troubleshooting

### Menjalankan Interactive Maintenance Tool (Windows & Linux/Mac):
- **Windows (Interactive Menu - MT Tool)**:
  ```cmd
  maintenance.bat
  ```
- **Linux / macOS**:
  ```bash
  ./setup.sh
  ```

### Menjalankan Automated Setup Environment:
- **Windows (Command Prompt / PowerShell)**:
  ```cmd
  setup.bat
  ```
- **Linux / macOS (Terminal)**:
  ```bash
  ./setup.sh
  ```

### Menjalankan Lint Check PHP Syntax:
- **Windows**:
  Pilih menu `1` pada `maintenance.bat` atau jalankan via PHP CLI:
  ```cmd
  php -r "$files=array_merge(glob('*.php'),glob('app/*.php'),glob('app/*/*.php'),glob('config/*.php'),glob('views/*.php'),glob('views/*/*.php')); foreach($files as $f){ system('php -l \"'.$f.'\"'); }"
  ```
- **Linux / macOS**:
  ```bash
  find app config views -name "*.php" -exec php -l {} \; && php -l index.php && php -l upload_excel.php && php -l detail_dataset.php && php -l list.php && php -l export.php
  ```

### Reset Database & Migration Ulang (Fresh Initial State):
- **Windows**:
  Pilih menu `2` pada `maintenance.bat` atau jalankan via CMD:
  ```cmd
  "C:\xampp\mysql\bin\mysql.exe" -u root -e "DROP DATABASE IF EXISTS db_manajemen_excel;"
  setup.bat
  ```
- **Linux / macOS**:
  ```bash
  /Applications/XAMPP/xamppfiles/bin/mysql -u root -e "DROP DATABASE IF EXISTS db_manajemen_excel;"
  ./setup.sh
  ```

### Pengaturan Izin Direktori Uploads:
- **Windows**:
  ```cmd
  if not exist uploads mkdir uploads
  ```
- **Linux / macOS**:
  ```bash
  chmod -R 777 uploads/
  ```

---

## 7. Configuration Files

- Database & Upload Config: `config/app.php`
- Pemetaan Default Excel (Start Row: 8, Index Kolom 0-12): `config/excel.php`
- Database Singleton Connection: `config/database.php`
