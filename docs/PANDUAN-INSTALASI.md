# Panduan Instalasi & Menjalankan Aplikasi

Panduan ini untuk teknisi atau siapa pun yang memasang Kasir SiMas di komputer toko/server. Ditulis langkah demi langkah.

---

## 1. Yang Dibutuhkan

| Kebutuhan | Versi minimal | Keterangan |
|---|---|---|
| PHP | 8.3 ke atas (disarankan 8.5) | ekstensi: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `gd`, `zip`, `intl`, `fileinfo`, `curl` |
| Composer | 2.x | pengelola paket PHP |
| Node.js | 20 ke atas (teruji 26) | untuk membangun tampilan |
| npm | 10 ke atas | termasuk dengan Node.js |
| PostgreSQL | 14 ke atas (teruji 19) | database utama |
| Browser | Chrome/Edge versi terbaru | untuk memakai aplikasi |

Opsional: Git (untuk mengambil kode), `pg_dump` (untuk backup database).

> **Catatan EnvKit (lingkungan Windows di komputer ini):** PHP 8.5 ada di `C:\ProgramData\envkit\services\php\8.5.13`, PostgreSQL di `C:\ProgramData\envkit\services\postgres\19.0\bin`, dan PostgreSQL sudah berjalan sebagai service EnvKit di `127.0.0.1:5432` (user `postgres`, password `postgres`).

---

## 2. Membuat Database

Buka terminal lalu jalankan (sesuaikan user/password bila berbeda):

```powershell
# Windows PowerShell + PostgreSQL di C:\ProgramData\envkit\services\postgres\19.0\bin
$psql = "C:\ProgramData\envkit\services\postgres\19.0\bin\createdb.exe"
$env:PGPASSWORD = "postgres"
& $psql -h 127.0.0.1 -p 5432 -U postgres kasir_app
& $psql -h 127.0.0.1 -p 5432 -U postgres kasir_app_test
```

Atau lewat `psql`/pgAdmin:

```sql
CREATE DATABASE kasir_app;
CREATE DATABASE kasir_app_test;
```

- `kasir_app` dipakai untuk data aplikasi sehari-hari.
- `kasir_app_test` dipakai otomatis oleh `php artisan test` (isinya akan dikosongkan setiap test berjalan, **jangan** pakai database produksi).

---

## 3. Mengambil & Menyiapkan Kode

```bash
cd D:\Project\kasir-app
composer install
cp .env.example .env
php artisan key:generate
```

Di Windows PowerShell, `cp` bisa diganti `Copy-Item .env.example .env`.

---

## 4. Mengatur File `.env`

Buka file `.env` dengan Notepad/VS Code. Bagian terpenting:

```env
APP_NAME="Kasir SiMas"
APP_ENV=local
APP_KEY=...                     # terisi otomatis oleh key:generate
APP_DEBUG=true                  # set false saat dipakai toko (produksi)
APP_URL=http://localhost:8000

APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kasir_app
DB_USERNAME=postgres
DB_PASSWORD=postgres

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

# Printer struk (detail di docs/PRINTER.md)
PRINT_DRIVER=browser
PRINT_CONNECTION=windows
PRINT_PRINTER_NAME=test
PRINT_HOST=127.0.0.1
PRINT_PORT=9100
PRINT_PAPER_WIDTH=58
PRINT_HEADER_LINES="Toko SiMas|Jl. Toyareka Raya"
PRINT_FOOTER_LINES="Terima kasih telah berbelanja|Insya Allah Penuh Berkah"
PRINT_CUT=true
```

Setelah mengubah `.env` saat aplikasi sudah pernah dijalankan, jalankan:

```bash
php artisan config:clear
```

---

## 5. Menyiapkan Database & Data Awal

```bash
php artisan migrate:fresh --seed
```

Perintah ini membuat semua tabel dan mengisi data awal:
- Akun `admin` / `password` (Owner)
- Akun `kasir` / `password` (Kasir)
- 5 kategori produk (Makanan, Minuman, Snack, Perlengkapan, Lainnya)
- Pelanggan "Pelanggan Umum"
- Produk contoh "Contoh Produk" (SKU-001) dengan stok 50

> **PERHATIAN:** `migrate:fresh` **menghapus semua data** lalu membuat ulang dari nol. Hanya gunakan saat pemasangan pertama atau saat ingin reset data. Untuk database yang sudah berisi data, upgrade tabel memakai `php artisan migrate` saja.

---

## 6. Membangun Tampilan

```bash
npm install
npm run build
```

`npm run build` menghasilkan file di `public/build` yang dipakai aplikasi. Untuk pengembangan yang sering mengubah tampilan, bisa pakai `npm run dev` (jalankan bersamaan dengan `php artisan serve`).

---

## 7. Menjalankan Aplikasi

### Untuk mencoba di komputer sendiri
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
Buka browser ke `http://127.0.0.1:8000`.

> Jika port 8000 sudah dipakai program lain, ganti `--port=8010` dan buka `http://127.0.0.1:8010`, atau hentikan program yang memakai port 8000.

### Agar bisa diakses komputer lain di jaringan toko (WiFi/LAN)
```bash
php artisan serve --host=0.0.0.0 --port=8000
```
Lalu komputer kasir membuka `http://IP-KOMPUTER-SERVER:8000` (contoh `http://192.168.1.10:8000`). Cari IP server dengan `ipconfig` (Windows).

Bila ingin lebih stabil untuk pemakaian toko setiap hari, gunakan web server seperti Nginx/Apache dengan document root di folder `public/` aplikasi (bukan folder utama). Panduan spesifik web server bisa dicari di dokumentasi Laravel.

Agar otomatis berjalan saat Windows menyala, buat shortcut/startup yang menjalankan `php artisan serve` atau gunakan Task Scheduler Windows.

---

## 8. Login Pertama

1. Buka alamat aplikasi → halaman login.
2. Masuk dengan `admin` / `password`.
3. **Segera ganti password** lewat menu **Profil & Password**.
4. Buat akun kasir di menu **User** (atau ubah password akun `kasir` bawaan).
5. Isi data toko/produk sesuai kebutuhan.

---

## 9. Mode Toko (Produksi) — Disarankan

Saat aplikasi dipakai sungguhan:

1. Di `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://alamat-toko:8000
   ```
2. Jalankan:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   npm run build
   ```
3. Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulis oleh user yang menjalankan PHP.
4. Backup database secara rutin (lihat bagian Backup di bawah).
5. Saat memperbarui kode di mode produksi, jangan lupa `php artisan config:clear` dulu sebelum `config:cache` ulang.

---

## 10. Memperbarui Aplikasi (Update)

1. Backup database dulu: `php artisan db:backup`.
2. Ambil kode terbaru / timpa folder kode (tanpa menghapus `.env` dan `storage/`).
3. Jalankan:
   ```bash
   composer install
   npm install
   npm run build
   php artisan migrate       # hanya menjalankan migrasi baru, data aman
   php artisan config:clear
   php artisan optimize:clear
   ```
4. Cek ulang aplikasi di browser dan tes cetak `php artisan printer:test`.

---

## 11. Backup & Restore Database

**Backup** (database PostgreSQL):
```bash
php artisan db:backup
```
File `.sql` tersimpan di `storage/backups/` dengan nama `backup-kasir_app-YYYYMMDD-HHMMSS.sql`.

- Bisa dijadwalkan harian: aplikasi sudah mendaftarkan jadwal `db:backup` pukul 02:00 di `routes/console.php`. Jalankan `php artisan schedule:work` (untuk Windows, lihat panduan Task Scheduler bila ingin tetap jalan walau terminal ditutup).
- Bila `pg_dump` bukan di PATH, set environment `PG_DUMP_BINARY` ke path lengkap `pg_dump.exe` (contoh `C:\ProgramData\envkit\services\postgres\19.0\bin\pg_dump.exe`).

**Restore** (mengembalikan dari file backup):
```bash
# Windows PowerShell + PostgreSQL EnvKit
$env:PGPASSWORD = "postgres"
& "C:\ProgramData\envkit\services\postgres\19.0\bin\psql.exe" -h 127.0.0.1 -U postgres -d kasir_app -f storage\backups\backup-kasir_app-20261231-100522.sql
```

Simpan salinan file backup ke tempat lain (flashdisk/Google Drive) minimal seminggu sekali.

---

## 12. Masalah yang Sering Ditemui

| Gejala | Penyebab & solusi |
|---|---|
| Halaman putih / error 500 | Cek `storage/logs/laravel.log`; biasanya `.env` salah, `storage/` tidak bisa ditulis, atau `key:generate` belum dijalankan. |
| `could not find driver` | Ekstensi `pdo_pgsql` belum aktif di `php.ini`. |
| `Connection refused` / database error | PostgreSQL belum berjalan atau `DB_HOST/DB_PORT/DB_USERNAME/DB_PASSWORD` salah. |
| `Failed to listen on 127.0.0.1:8000` | Port 8000 dipakai program lain. Pakai `--port=8010` atau hentikan program tersebut. |
| Error `Vite manifest not found` | `npm run build` belum dijalankan (atau `npm run dev` belum jalan). |
| Tampilan tidak berubah setelah update | Jalankan `npm run build` ulang dan hard refresh browser (Ctrl+Shift+R). |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`. |
| Tes gagal karena database | Pastikan database `kasir_app_test` ada di PostgreSQL. |

---

## 13. Akun & Kredensial Default

Ubah semuanya sebelum dipakai sungguhan:

| Akun | Password awal | Role |
|---|---|---|
| admin | password | Owner (Admin) |
| kasir | password | Kasir |

Password minimal 6 karakter saat dibuat admin lewat menu User; untuk ganti password sendiri minimal 8 karakter.

---

## 14. Akses Aplikasi dari Jaringan Toko — Checklist

- [ ] Server dan komputer kasir dalam jaringan yang sama (WiFi/LAN)
- [ ] Aplikasi dijalankan dengan `--host=0.0.0.0`
- [ ] Firewall Windows mengizinkan port yang dipakai (misal 8000) untuk jaringan privat
- [ ] Login berhasil dari komputer kasir
- [ ] `APP_URL` di `.env` disesuaikan dengan alamat yang dipakai (misal `http://192.168.1.10:8000`)
- [ ] Printer thermal terpasang di komputer kasir (untuk mode browser) atau bisa diakses lewat jaringan (untuk mode ESC/POS network)
