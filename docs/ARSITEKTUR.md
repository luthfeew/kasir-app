# Arsitektur & Panduan Developer

Dokumen ini untuk developer atau pengelola teknis yang akan melanjutkan pengembangan aplikasi.

---

## 1. Teknologi

| Lapisan | Teknologi |
|---|---|
| Bahasa & Framework | PHP 8.3+ (teruji 8.5), Laravel 13 |
| Database | PostgreSQL (driver `pgsql`) |
| Jembatan Frontend | Inertia.js 3 (`inertiajs/inertia-laravel` + `@inertiajs/svelte`) |
| UI | Svelte 5 (runes), Tailwind CSS 4, `@lucide/svelte` |
| Build | Vite 8, `laravel-vite-plugin`, `@sveltejs/vite-plugin-svelte`, `@tailwindcss/vite` |
| Printer | Mode browser (HTML print) default; opsional `mike42/escpos-php` |
| Testing | PHPUnit 12 (PostgreSQL `kasir_app_test`), Playwright Core (E2E) |
| Formatter | Laravel Pint |
| CI | GitHub Actions (PostgreSQL service) |

---

## 2. Struktur Folder Penting

```
app/
  Console/Commands/PrinterTestCommand.php   # php artisan printer:test
  Http/Controllers/
    LoginController.php          # login/logout + rate limit (5x/menit)
    HomeController.php           # dashboard, buka/tutup kasir, grafik 7 hari
    KasirController.php          # kasir: index, search produk, item, bayar, simpan, batal, hutang
    PenjualanController.php      # daftar/detail/refund/cetak + admin filter & export
    LaporanController.php        # halaman laporan + audit
    LaporanApiController.php     # JSON laporan + detail kas sesi + export CSV
    ProdukController.php         # CRUD produk + grosir + stok_minimum
    ProdukKategoriController.php # CRUD kategori
    PelangganController.php      # CRUD pelanggan
    KaryawanController.php       # CRUD user + proteksi admin terakhir
    StokController.php           # mutasi stok & stock opname
    StrukController.php          # halaman struk browser (transaksi/pelunasan/tutup kasir)
    PrintController.php          # driver printer (browser/escpos/disabled) + format ESC/POS
    PengaturanController.php     # halaman /pengaturan + test print
    KasController.php            # catat kas masuk/keluar sesi
    ProfileController.php        # profil & ganti password
  Http/Middleware/
    HandleInertiaRequests.php    # share auth, flash, print, sesiAktif
    EnsureUserIsAdmin.php        # alias middleware 'admin'
    EnsureKasirSession.php       # alias middleware 'sesi'
  Models/                        # User, Produk, ProdukKategori, ProdukGrosir, Inventaris,
                                 # Pelanggan, Sesi, Kas, Transaksi, TransaksiDetail, Bayar,
                                 # PembayaranHutang, AuditLog
  Services/PenjualanService.php  # rumus ringkasan penjualan, rekap sesi, hutang per pelanggan
  Support/
    KasirSession.php             # sesi aktif & transaksi aktif user
    Struk.php                    # pembentuk data struk terstruktur
    Audit.php                    # helper Audit::log(...)
  Console/Commands/PrinterTestCommand.php

resources/
  css/app.css                    # Tailwind + @source
  js/app.js                      # createInertiaApp, resolve Pages, progress bar
  js/Layouts/AppLayout.svelte    # sidebar + topbar + Flash + PrinterAlert
  js/layouts/StrukLayout.svelte  # layout struk 58/80mm + auto window.print()
  js/components/                 # Card, Button, Input, Select, StatCard, Flash,
                                 # ConfirmDialog, Pagination, PrinterAlert
  js/Pages/                      # halaman Inertia (Svelte)
    Auth/Login, Dashboard, BukaKasir, TutupKasir, Kasir,
    Kasir/BayarHutang, Penjualan/{Index,Show,Refund},
    Gudang/Produk/{Index,Form}, Gudang/Kategori/{Index,Form}, Gudang/Stok/Index,
    Pelanggan/{Index,Form}, Karyawan/{Index,Form},
    Laporan/{RingkasanPenjualan,TopReport,TutupKasir,KasKasir,KasKasirCreate,Hutang,Audit},
    Struk/{Transaksi,Pelunasan,TutupKasir}, Profil, Pengaturan
  views/app.blade.php            # root Inertia (@vite, @inertia)

database/
  migrations/                    # skema lengkap (lihat bagian Database)
  factories/                     # factory semua model
  seeders/                       # DatabaseSeeder + ProdukKategoriSeeder

routes/web.php                   # seluruh route web
routes/console.php               # command inspire, db:backup, schedule harian

config/printing.php              # konfigurasi printer
tests/Feature/                   # test PHPUnit
tests/e2e/flow-test.mjs          # E2E Playwright (40 langkah)

docs/                            # dokumentasi
.github/workflows/ci.yml         # CI
```

---

## 3. Database (tabel utama)

| Tabel | Isi penting |
|---|---|
| `users` | nama, alamat, telepon, username (unik), password, role (`admin`/`manager`/`kasir`), soft deletes |
| `produks` | produk_kategori_id, nama & sku (unik aktif via partial unique index PG), harga_beli, harga_jual, harga_pelanggan, satuan, stok_minimum, soft deletes |
| `produk_kategoris` | nama (unik), urutan |
| `produk_grosirs` | produk_id, minimal, harga_grosir |
| `inventaris` | mutasi stok: produk_id, transaksi_id (nullable), stok (+/−), alasan, user_id, timestamps |
| `pelanggans` | nama, alamat, telepon |
| `sesis` | sesi kasir: user_id, status (`mulai`/`selesai`), waktu_mulai, waktu_selesai, saldo_awal, saldo_akhir |
| `kas` | kas masuk/keluar: user_id, sesi_id, nama_transaksi, nominal, jenis (`masuk`/`keluar`), catatan |
| `transaksis` | kode (unik), parent_id (untuk refund), user_id, pelanggan_id, status (`proses`/`selesai`/`pending`/`batal`), nama_pembeli, is_counted, is_lunas, is_hutang, is_refund, alasan_refund, alasan_batal, diskon, diskon_persen, kode_voucher, waktu_transaksi |
| `vouchers` | kode (unik), tipe (`persen`/`nominal`), nilai, minimal_belanja, aktif, berlaku_sampai, soft deletes |
| `transaksi_details` | transaksi_id, produk_id, jumlah_beli, harga_satuan, harga_total, jumlah_refund |
| `bayars` | transaksi_id, metode_bayar (`tunai`/`qris`/`transfer`/`split`), pembayaran (JSON rincian split), harga_total, bayar, kembalian, hutang, is_refund |
| `pembayaran_hutangs` | transaksi_id (transaksi hutang), user_id, nominal, catatan, timestamps |
| `audit_logs` | user_id, aksi, model_type, model_id, deskripsi, data (JSON) |
| `failed_jobs` | bawaan Laravel |

Catatan migrasi penting:
- `2026_12_30_000001_add_indexes_and_unique_kode_to_transaksis.php` — unique kode + index performa.
- `2026_12_31_000002_add_debt_payments_void_and_session_kas.php` — tabel `pembayaran_hutangs`, `kas.sesi_id`, `transaksis.alasan_batal`, status `batal`, partial unique index produk aktif.
- `2026_12_31_000003_add_metode_bayar_to_bayars.php` — kolom `metode_bayar`.
- `2026_12_31_000004_add_audit_stock_split_refund_fields.php` - `produks.stok_minimum`, `inventaris.alasan/user_id`, `bayars.pembayaran`, tabel `audit_logs`.
- `2026_12_30_000005_...`/`000006_...` - partial unique username, `remember_token`.
- `2026_12_31_000007_add_diskon_voucher_and_manager_role.php` - `transaksis.diskon/diskon_persen/kode_voucher`, tabel `vouchers`, constraint role `admin/manager/kasir`.

Semua model uang memakai `decimal(15,0)` (rupiah tanpa sen) dan di-cast/di-map ke integer di controller/service.

---

## 4. Alur & Rumus Penting

### 4.1 Kapasitas & reservasi stok
- Stok fisik = `SUM(inventaris.stok)` per produk.
- Stok tersedia untuk suatu transaksi = stok fisik - qty di transaksi lain berstatus `proses`/`pending`.
- Di UI kasir, angka stok daftar produk bersifat statis (tidak ikut berkurang saat item masuk keranjang) agar tidak lag; validasi stok tetap di server. Aksi keranjang (tambah/kurang/set qty, diskon, pembeli) memakai partial reload Inertia (`only: ['transaksi', 'flash']`) sehingga query berat (`produk`, `pelanggan`, `kategori`, pending, hutang) tidak dihitung ulang.
- Stok fisik dikurangi saat transaksi **dibayar** (baris inventaris baru dengan `stok = -qty`).
- Refund menambah baris inventaris `stok = +qty`.
- Edit stok di form produk / stock opname menambah baris penyesuaian dengan `alasan` & `user_id`.

### 4.2 Harga
- Dasar: `harga_jual`.
- Jika pelanggan dipilih dan `harga_pelanggan` tidak null → pakai `harga_pelanggan`.
- Harga grosir (`minimal <= qty`, urut `minimal` terbesar) dipakai hanya jika lebih murah dari harga dasar.

### 4.3 Pembayaran & split
- Normalisasi pembayaran menjadi daftar `[{metode, nominal}]` (legacy single `bayar`/`metode_bayar` tetap didukung).
- `tagihan = subtotal - diskon` (diskon dibatasi maksimal sebesar subtotal).
- `nonTunai = Σ(metode != tunai)`, `tunai = Σ(metode == tunai)`.
- Validasi: `nonTunai <= tagihan`; jika tidak ada baris tunai sama sekali maka `nonTunai` harus sama dengan tagihan (pembayaran non-tunai saja tidak boleh menimbulkan kembalian/hutang). Bila ada baris `tunai` (termasuk bernilai 0), sisa tagihan menjadi hutang — jadi QRIS sebagian + tunai 0 sah untuk mencatat hutang. Minimal total dibayar > 0.
- `kembalian = max(0, tunai - (tagihan - nonTunai))`; `hutang = max(0, (tagihan - nonTunai) - tunai)`.
- Disimpan ke `bayars`: `harga_total` = tagihan setelah diskon, `bayar` = total diterima, `hutang`, `kembalian`, `metode_bayar` (`split` bila >1 metode), `pembayaran` JSON.
- Transaksi selesai; jika `hutang > 0` → `is_hutang=true`, `is_lunas=false`.

### 4.3a Diskon & voucher
- Endpoint `POST /kasir/diskon` (`KasirController::applyDiskon`) menerima `transaksi_id`, `kode_voucher` ATAU `diskon_persen` (0-100).
- Voucher (`App\Models\Voucher::hitungDiskon($subtotal)`) valid bila `aktif`, belum lewat `berlaku_sampai`, dan `subtotal >= minimal_belanja`; tipe `persen` = `floor(subtotal * nilai / 100)`, tipe `nominal` = `nilai`, keduanya dibatasi `0..subtotal`.
- Hasil disimpan di `transaksis.diskon` (nominal), `diskon_persen` (nullable, hanya diskon manual), `kode_voucher` (nullable). Mengirim keduanya kosong menghapus diskon.
- Refund proporsional: setiap detail refund memakai harga satuan asal dikali rasio `(subtotal - diskon) / subtotal` (dibulatkan ke bawah).
- Struk, detail penjualan, laporan, dan export CSV menampilkan/menghitung diskon.

### 4.4 Hutang & pelunasan
- Hutang awal tersimpan di `bayars.hutang` transaksi penjualan (tidak dimutasi).
- Pelunasan dicatat di `pembayaran_hutangs` (nominal, user, catatan, created_at).
- Sisa hutang = `bayar.hutang - SUM(pembayaran_hutangs.nominal)`; `is_lunas` di-set true saat sisa ≤ 0.
- Pembayaran tidak mengubah laporan tanggal penjualan lama; pelunasan dihitung di tanggal pembayaran.

### 4.5 Refund
- Syarat: transaksi `status=selesai`, `is_refund=false`, dan hutang sudah lunas.
- Detail yang direfund: `jumlah_refund += jumlah`; dibuat transaksi baru bertipe `is_refund=true` + kode `RFN{ymd}{seq}` + `parent_id` transaksi asal + detail baru + bayar `is_refund=true` + `metode_bayar` pilihan refund.
- `hitungStokLogic($refund, refund: true)` menambah stok.

### 4.6 Laporan (`PenjualanService::ringkasan`)
Mengambil transaksi `status=selesai` dalam rentang `waktu_transaksi` (opsional `user_id`):

- `totalPenjualan` = Σ detail transaksi non-refund − `sumDiskon` (diskon/voucher mengurangi omzet)
- `sumDiskon` = Σ `transaksis.diskon` transaksi non-refund
- `sumRefund` = Σ detail transaksi refund
- `hpp` = Σ `produk.harga_beli × jumlah_beli` transaksi non-refund; `hppRefund` untuk transaksi refund
- `sumHutang` = Σ `bayars.hutang` transaksi non-refund yang `is_hutang`
- `kasDariPenjualan` = Σ (`bayar.bayar - bayar.kembalian`) transaksi non-refund
- `kasRefund` = Σ (`bayar.bayar - bayar.kembalian`) transaksi refund
- `sumPelunasan` = Σ `pembayaran_hutangs.nominal` dalam rentang (difilter user bila ada)
- `labaKotor` = `totalPenjualan - (hpp - hppRefund) - sumRefund`
- `terimaPembayaran` = `kasDariPenjualan + sumPelunasan - kasRefund`
- `totalTransaksi` = jumlah transaksi non-refund; `totalTransaksiHutang` = yang `is_hutang`
- `rataTransaksi` = `totalPenjualan / totalTransaksi`
- `totalProdukTerjual` = qty non-refund − qty refund

Ringkasan untuk ringkasan penjualan admin tidak memfilter user kecuali `kasir_id` dipilih. Top report memakai query join `transaksi_details` + `transaksis` (sumber yang sama, bersih refund) dan filter kategori/user.

Rekap sesi (`rekapSesi`): KAS milik user pada sesi (by `sesi_id`, fallback rentang waktu untuk data lama). Saldo akhir sistem = `terimaPembayaran + (kasMasuk + saldoAwal) - kasKeluar` — dipakai di controller tutup kasir, struk, dan ESC/POS.

### 4.7 Audit
`App\Support\Audit::log($aksi, $deskripsi, $model = null, $data = [])` — gagal menulis log tidak menggagalkan aksi utama (hanya dicatat di log Laravel). Kategori aksi: `produk.*`, `kategori.*`, `pelanggan.*`, `user.*`, `stok.opname`, `kasir.buka/tutup`, `kas.tambah`, `transaksi.bayar/simpan/batal/refund`, `hutang.bayar`.

### 4.8 Printer
- `config/printing.php` membaca env; fallback `PRINT_ENABLED` lama.
- `PrintController::resolvePrinter()` mengembalikan `['ok','mode','message','printer']`; semua method publik mengembalikan array serupa + metadata `type/id/at` dari controller.
- Controller pembayaran/pelunasan/tutup kasir memanggil PrintController lalu mengirim flash `print` ke Inertia; `PrinterAlert.svelte` di `AppLayout` membuka tab struk (`window.open`) untuk mode `browser` atau menampilkan peringatan + tautan cetak browser bila ESC/POS gagal.
- Halaman struk memakai `StrukController` + `App\Support\Struk` + `StrukLayout.svelte` (auto `window.print()` kecuali saat automated browser `navigator.webdriver`). Struk memuat subtotal, diskon/kode voucher, total tagihan.
- Label harga + barcode: `GET /struk/label/{id}` → `Struk/Label.svelte`, barcode Code128 dirender sebagai SVG dari SKU (tanpa dependensi npm tambahan). Tombol **Cetak / PDF** di halaman laporan/penjualan memakai `window.print()`; CSS `@media print` di `resources/css/app.css` menyembunyikan sidebar/header dan `.no-print`.
- `php artisan printer:test` memanggil `PrintController::testPrint()`.

---

## 5. Hak Akses & Keamanan

- Middleware `auth` untuk semua route setelah login; `guest` untuk login.
- Alias `role` (`EnsureRole`, parameter `role:admin` / `role:admin,manager`):
  - `role:admin`: `/gudang/*`, `/laporan/audit`, `/pengaturan*`, `/karyawan*`, `/pelanggan*`, `/voucher*`.
  - `role:admin,manager`: semua `/laporan/*` selain audit (Ringkasan, Top Report, Tutup Kasir, Kas Kasir, Hutang, API, export).
  - Middleware `sesi` (`EnsureKasirSession`): route `/kasir*`, `/kas*`, dan form pelunasan — memastikan kasir sudah membuka sesi.
- Kepemilikan data dicek di controller: transaksi kasir hanya milik user (admin & manager boleh semua di Penjualan/Struk); struk pelunasan/tutup kasir mengecek pemilik/admin-manager; kasir tidak bisa akses halaman admin (403); koreksi/hapus kas hanya pemilik dalam sesi aktif (`KasController::ownedKasAktif`).
- `HandleInertiaRequests` membagikan `auth.user`, `flash`, `print`, `sesiAktif`, dan `badge` (`pending` & `hutang`) untuk angka di sidebar.
- Login dibatasi 5 percobaan/menit per username+IP; session diregenerasi saat login; logout meng-invalidate session.
- Semua input divalidasi di server; pembayaran, stok, total, diskon, kembalian, hutang dihitung ulang di server (tidak memercayai data form).
- Pesan validasi & flash ditampilkan lewat `HandleInertiaRequests` (`flash.success/error/pelanggan_baru_id/print`).

---

## 6. Testing & Kualitas Kode

```bash
php artisan test          # 45 test, 485 assertion (PostgreSQL kasir_app_test)
composer lint             # Pint auto-format
vendor/bin/pint --test    # cek gaya tanpa mengubah (dipakai CI)
npm run build             # build aset
npm run test:e2e          # E2E Playwright, butuh server jalan
```

- `tests/Feature/ExampleTest.php` — login, halaman login/dashboard.
- `tests/Feature/KasirFlowTest.php` — alur kasir, harga pelanggan, hutang & pelunasan bertahap, laporan historis lintas tanggal, reservasi stok, pembatalan, refund, SKU reuse, split/non-tunai, kas & tutup kasir, ganti password.
- `tests/Feature/FiturBaruTest.php` — split payment, pelanggan cepat, audit & stok opname, admin filter penjualan & export, refund metode, laporan filter kasir/kas sesi/export.
- `tests/Feature/PrinterTest.php` - driver browser/escpos gagal/disabled, test print, halaman struk, otorisasi struk, flash print.
- `tests/Feature/QolDanFiturTest.php` - edit/hapus kas, diskon persen & voucher di transaksi/laporan, split non-tunai + tunai 0 menjadi hutang, hak akses role manager, CRUD voucher, pencarian & detail pelanggan, label barcode, filter metode penjualan & HPP/laba di detail.
- `tests/Feature/PageRenderTest.php` - smoke test semua halaman admin/API laporan (termasuk voucher & pelanggan).
- `tests/e2e/flow-test.mjs` — 40 langkah alur nyata di browser Chrome/Edge (termasuk popup struk otomatis).

Menjalankan E2E:
```bash
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8010
$env:BASE_URL = "http://127.0.0.1:8010"   # PowerShell
npm run test:e2e
```
Browser yang dipakai: Chrome/Edge yang terinstal (deteksi otomatis; override dengan env `CHROME_PATH`). E2E mengubah data dev, jadi setelah selesai jalankan `php artisan migrate:fresh --seed` bila ingin database bersih.

CI (`.github/workflows/ci.yml`): PostgreSQL 16 service, PHP 8.4, Node 22 → composer install, build, `pint --test`, `php artisan test`.

---

## 7. Backup, Maintenance & Deployment

- **Backup**: `php artisan db:backup` → file SQL di `storage/backups/` (sudah dijadwalkan harian 02:00 lewat `routes/console.php`; jalankan `php artisan schedule:work` atau Task Scheduler untuk eksekusi otomatis di Windows). Override path pg_dump via env `PG_DUMP_BINARY`.
- **Update produksi**: lihat [PANDUAN-INSTALASI.md](PANDUAN-INSTALASI.md) bagian Update.
- **Log**: `storage/logs/laravel.log` (termasuk kegagalan printer & audit log fallback).
- **Cache**: setelah mengubah `.env`/config jalankan `php artisan config:clear`; saat produksi bisa `php artisan optimize` lalu ulangi setelah perubahan.

---

## 8. Ide Pengembangan Lanjutan (belum dikerjakan)

- Alur approval berlapis untuk void/refund/diskon (saat ini role `manager` sudah memisahkan akses laporan & penjualan)
- Export laporan native ke `.xlsx`/PDF server-side (saat ini CSV + Cetak/PDF via dialog print browser)
- Poin/loyalty pelanggan & harga khusus per pelanggan (selain harga_pelanggan global)
- Docker Compose untuk deployment seragam
- PHPStan/Larastan & svelte-check di CI
- Uji visual mobile/tablet menyeluruh
- Kunci sesi/Lock untuk pencegahan race request bersamaan (saat ini session file tanpa lock; auto-print dibuat tidak memicu request tambahan saat submit)
