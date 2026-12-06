# Panduan Deploy `sistem-desa-terpadu` ke cPanel

Aplikasi ini sudah disesuaikan agar dapat berjalan pada shared hosting cPanel tanpa memerlukan Node.js di server dan tetap berfungsi meskipun fungsi PHP `symlink()` dinonaktifkan oleh penyedia hosting.

## 1. Persyaratan Server cPanel
- **Versi PHP:** Minimal **PHP 8.3** atau **8.4** (atur melalui **MultiPHP Manager** di cPanel).
- **Ekstensi PHP Wajib (cPanel -> Select PHP Version):**
  `pdo_mysql`, `mbstring`, `xml`, `dom`, `gd`, `zip`, `fileinfo`, `ctype`, `openssl`, `tokenizer`, `json`.
- **Database:** MySQL 5.7+ / MariaDB 10.2+ (InnoDB / `utf8mb4`).

## 2. Persiapan Sebelum Upload (Dari Komputer Lokal)
Jika melakukan perubahan CSS/JS pada resource Vite, jalankan build aset di komputer lokal terlebih dahulu agar folder `public/build/` siap pakai:

```bash
npm install
npm run build
```

> Catatan: Jangan unggah file `public/hot` maupun symlink lokal `public/storage` yang mengarah ke path komputer lokal. Route `/storage/{path}` sudah disiapkan untuk melayani file dari `storage/app/public/` secara otomatis jika symlink tidak tersedia.

## 3. Opsi Struktur Upload di cPanel

### Opsi A — Upload Satu Folder (Paling Praktis, via Addon/Subdomain atau Root `.htaccess`)
1. Unggah seluruh isi folder `sistem-desa-terpadu` ke direktori domain (misalnya `/home/cpaneluser/sistem-desa-terpadu` atau langsung ke `/home/cpaneluser/public_html`).
2. Jika menggunakan **Domains / Addon Domain**, arahkan **Document Root** ke folder `public/` (disarankan).
3. Jika Document Root tidak bisa diubah (tetap di root folder proyek), file `.htaccess` di root proyek sudah disiapkan untuk meneruskan request ke `public/` sekaligus memblokir akses ke `.env`, `.git`, `vendor/`, `storage/`, dan file sensitif lain.

### Opsi B — Pemisahan Folder `public_html` (Direkomendasikan untuk cPanel Berbayar / Domain Utama)
1. Letakkan seluruh folder proyek **kecuali** isi `public/` ke `/home/cpaneluser/sistem-desa-terpadu/`.
2. Pindahkan **seluruh isi** folder `public/` (termasuk `.htaccess`, `index.php`, `build/`, `assets/`) ke `/home/cpaneluser/public_html/`.
3. File `public/index.php` sudah otomatis mendeteksi struktur `../sistem-desa-terpadu/` maupun `../`, sehingga tidak perlu mengubah path secara manual apabila nama foldernya `sistem-desa-terpadu`.

> **Penting untuk InfinityFree / Free Hosting (`htdocs/`):**
> Di InfinityFree (`open_basedir`), PHP **tidak boleh** membaca folder di luar `htdocs/`, dan Anda tidak dapat mengubah DocumentRoot. Gunakan **Opsi A**: letakkan **isi** proyek (`.htaccess`, `.env`, `app/`, `bootstrap/`, `config/`, `public/`, `vendor/`, dll.) **langsung di dalam `htdocs/`** — jangan memasukkannya ke subfolder `htdocs/sistem-desa-terpadu/`, dan hapus file bawaan `index2.html` jika ada. Gunakan `DB_HOST` sesuai panel MySQL InfinityFree (mis. `sqlXXX.infinityfree.com`), bukan `localhost`.

## 4. Konfigurasi `.env` & Database di cPanel
1. Buat database dan user MySQL di **MySQL® Databases**, lalu beri **All Privileges**.
2. Salin `.env.cpanel.example` menjadi `.env` di root proyek cPanel.
3. Isi kredensial database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), `APP_URL=https://domain-anda.com`, dan `TENANT_SSO_SECRET` (samakan dengan PESE).
4. Jika mempunyai akses **Terminal / SSH** di cPanel, jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan optimize
   ```
5. Jika **tidak ada akses Terminal/SSH**:
   - Sertakan folder `vendor/` dan `public/build/` dalam paket upload (pastikan sudah dijalankan `composer install --no-dev --optimize-autoloader` dan `npm run build` di lokal).
   - Isi `APP_KEY` secara manual dari hasil `php artisan key:generate --show` di komputer lokal.
   - Import file SQL hasil export lokal via **phpMyAdmin**.

## 5. Izin Folder & Storage Link
Pastikan permission direktori berikut writable (`755` atau `775`):
- `storage/` (beserta seluruh subfoldernya)
- `bootstrap/cache/`

Jika symlink lokal ikut terunggah di `public/storage`, hapus symlink lama tersebut lalu:
- Jalankan `php artisan storage:link` jika diizinkan hosting, **atau**
- Biarkan `public/storage` tidak ada — route `/storage/{path}` (`StorageFileController`) akan otomatis melayani file dari `storage/app/public/` dengan proteksi path traversal.
