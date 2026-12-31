# Panduan Printer Struk (Thermal)

Aplikasi bisa mencetak struk dengan dua cara. **Mode browser** adalah bawaan dan paling mudah; **mode ESC/POS** opsional untuk cetak langsung tanpa dialog.

```
PRINT_DRIVER = browser  → struk lewat halaman struk + dialog print browser (paling gampang)
PRINT_DRIVER = escpos   → cetak langsung ke printer thermal (Windows share atau LAN port 9100)
PRINT_DRIVER = disabled → tidak mencetak apa-apa
```

Semua pengaturan ada di file `.env`. Setelah mengubah `.env`, jalankan:

```bash
php artisan config:clear
```

Cek cepat konfigurasi & koneksi dari terminal:

```bash
php artisan printer:test
php artisan printer:test "Tes dari kasir pagi"
```

---

## 1. Mode Browser (Default — Direkomendasikan)

**Tidak perlu printer saat mengembangkan/mencoba.** Printer cukup terpasang dan driver-nya terinstal di Windows seperti printer biasa.

### Cara kerja
1. Setelah transaksi **dibayar**, **pelunasan hutang**, atau **tutup kasir**, aplikasi membuka halaman struk di tab baru (`/struk/transaksi/{id}`, `/struk/pelunasan/{id}`, `/struk/tutup-kasir/{id}`) lalu memanggil dialog print browser.
2. Halaman struk memakai CSS cetak `@page { size: 58mm auto; margin: 0 }` (atau 80mm) dan font monospace sehingga rapi di kertas thermal.
3. Di dialog print browser: pilih printer thermal → pilih ukuran kertas → matikan header/footer → **Print**.

### Pengaturan yang relevan
```env
PRINT_DRIVER=browser
PRINT_PAPER_WIDTH=58            # 58 atau 80 (mm)
PRINT_HEADER_LINES="Toko SiMas|Jl. Toyareka Raya"
PRINT_FOOTER_LINES="Terima kasih telah berbelanja|Insya Allah Penuh Berkah"
```
Header = baris pertama tampil besar di tengah (nama toko), baris berikutnya tampil biasa. Footer = baris penutup di bawah struk. Pisahkan baris dengan tanda `|`.

### Cetak ulang manual
- **Detail Penjualan** → tombol **Cetak Struk** (tab baru)
- **Riwayat pelunasan** (halaman Bayar Hutang) → tautan **Cetak**
- **Laporan Tutup Kasir** → **Detail Kas** → **Cetak Laporan**
- Riwayat Refund di detail penjualan → tautan **Cetak**

### Tips agar sekali set tidak perlu diulang
- Di dialog print Chrome/Edge, pilih printer thermal dan ukuran kertas 58mm/80mm. Chrome biasanya mengingat pilihan terakhir per situs.
- Bila popup/tab baru diblokir browser, izinkan popup untuk alamat aplikasi.
- Untuk pengalaman paling mulus, jadikan printer thermal sebagai **default printer** Windows.

---

## 2. Mode ESC/POS (Cetak Langsung Tanpa Dialog)

Memakai library `mike42/escpos-php`. Cocok bila ingin struk langsung keluar otomatis. Ada dua jenis koneksi:

### 2a. Koneksi Windows (printer USB di-share)
Printer harus dibagikan (share) di Windows.

1. Buka **Control Panel → Devices and Printers** → klik kanan printer thermal → **Printer properties** → tab **Sharing** → centang **Share this printer** → beri nama share (misal `Thermal`).
2. Atur `.env`:
   ```env
   PRINT_DRIVER=escpos
   PRINT_CONNECTION=windows
   PRINT_PRINTER_NAME=\\localhost\Thermal
   PRINT_PAPER_WIDTH=58
   PRINT_CUT=true
   ```
3. Jalankan `php artisan config:clear` lalu `php artisan printer:test`.

> Nama share di `.env` ditulis dengan **dua backslash di awal**, contoh `\\localhost\Thermal`. Di file `.env` tidak perlu escape tambahan.

### 2b. Koneksi Network (printer LAN/WiFi, port 9100)
Paling andal untuk toko dengan printer jaringan (tidak tergantung share Windows).

1. Cari IP printer (dari menu printer, router, atau aplikasi printer vendor). Pastikan printer dan server di jaringan yang sama.
2. Atur `.env`:
   ```env
   PRINT_DRIVER=escpos
   PRINT_CONNECTION=network
   PRINT_HOST=192.168.1.50
   PRINT_PORT=9100
   PRINT_PAPER_WIDTH=80
   ```
3. Jalankan `php artisan config:clear` lalu `php artisan printer:test`.

### Pengaturan ESC/POS lengkap

| Variabel | Nilai | Keterangan |
|---|---|---|
| `PRINT_DRIVER` | `browser` / `escpos` / `disabled` | driver aktif |
| `PRINT_CONNECTION` | `windows` / `network` | hanya untuk escpos |
| `PRINT_PRINTER_NAME` | `\\localhost\Thermal` | nama share printer (koneksi windows) |
| `PRINT_HOST` | `192.168.1.50` | IP printer (koneksi network) |
| `PRINT_PORT` | `9100` | port printer jaringan |
| `PRINT_PAPER_WIDTH` | `58` / `80` | lebar kertas mm |
| `PRINT_LINE_LENGTH` | otomatis 32/48 | bisa di-override manual (jumlah karakter per baris) |
| `PRINT_HEADER_LINES` | `Toko SiMas\|Jl. Toyareka Raya` | pisahkan dengan `\|` |
| `PRINT_FOOTER_LINES` | `Terima kasih\|...` | pisahkan dengan `\|` |
| `PRINT_CUT` | `true` / `false` | potong kertas otomatis |

> Variabel lama `PRINT_ENABLED` masih dibaca untuk kompatibilitas (bila diisi `true` tanpa `PRINT_DRIVER`, driver menjadi `escpos`).

---

## 3. Halaman Pengaturan Printer (`/pengaturan`)

Khusus admin. Isinya:
- **Status Konfigurasi Aktif** — menampilkan driver yang terbaca dari `.env`, aktif/tidak, koneksi, tujuan printer, lebar kertas, potong kertas.
- **Generator Konfigurasi .env** — pilih opsi (driver, koneksi, host/port, lebar, header, footer), lalu salin blok teks yang muncul ke file `.env` di server.
- Ingat: setelah menyalin ke `.env`, jalankan `php artisan config:clear`.

---

## 4. Bila Printer Gagal (mode ESC/POS)

- Saat pembayaran/pelunasan/tutup kasir, aplikasi tetap menyimpan transaksi (tidak gagal).
- Muncul **peringatan kuning** di atas halaman: "Printer gagal: …" beserta tautan **Cetak lewat browser** untuk cetak lewat halaman struk.
- Cek `storage/logs/laravel.log` untuk detail error.
- Jalankan `php artisan printer:test` untuk diagnosis cepat.

Penyebab umum:
| Pesan | Solusi |
|---|---|
| printer tidak ditemukan / tidak bisa dibuka (Windows) | Pastikan nama share benar (`\\localhost\NamaShare`), printer menyala, dan Share aktif. |
| connection refused / timeout (network) | Pastikan IP & port benar, printer dan server satu jaringan, firewall tidak memblokir. Coba buka `http://IP_PRINTER` di browser (banyak printer punya halaman status). |
| Struk terpotong/berantakan | Sesuaikan `PRINT_PAPER_WIDTH` (58 atau 80) dengan kertas; atau atur `PRINT_LINE_LENGTH` manual. |
| Karakter aneh | Hindari emoji/karakter khusus pada nama toko/header/footer. |

---

## 5. Ringkasan Cepat Memilih

| Situasi | Saran |
|---|---|
| Belum punya printer / sering ganti printer / ingin paling mudah | `PRINT_DRIVER=browser` |
| Printer USB terpasang di komputer kasir | `browser` (paling mudah) atau `escpos` + `PRINT_CONNECTION=windows` |
| Printer LAN/WiFi | `escpos` + `PRINT_CONNECTION=network` (cetak otomatis tanpa dialog) |
| Ingin struk juga bisa disimpan jadi PDF | `browser` (pilih "Save as PDF" di dialog print) |
