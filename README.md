# Kasir SiMas — Aplikasi Kasir Toko

Selamat datang! Dokumen ini menjelaskan apa itu aplikasi Kasir SiMas, siapa saja penggunanya, dan ke mana harus membaca selanjutnya. Semua panduan di sini ditulis dengan bahasa sederhana agar mudah diikuti walaupun belum terbiasa dengan istilah teknis.

---

## Apa itu Kasir SiMas?

Kasir SiMas adalah **aplikasi kasir (Point of Sale)** berbasis web untuk toko. Dari satu browser, karyawan bisa:

- Mencatat penjualan (tunai, QRIS, transfer, campuran, atau hutang)
- Mencetak struk belanja untuk pembeli
- Menagih dan melacak hutang pelanggan
- Mengelola produk, kategori, harga grosir, harga khusus pelanggan, dan stok
- Membuka dan menutup kasir setiap shift dengan rekap uang laci
- Melihat laporan penjualan, produk terlaris, kas, dan hutang
- Mencatat siapa mengubah atau menghapus data apa (Audit Log)

Aplikasi ini dijalankan di komputer/server toko (misalnya laptop kasir atau mini PC) dan diakses lewat browser seperti Chrome atau Edge. Semua data tersimpan di database **PostgreSQL**.

---

## Daftar Panduan

| Dokumen | Untuk siapa | Isi |
|---|---|---|
| [README.md](README.md) | Semua | Ringkasan dan pintu masuk |
| [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md) | Owner, kasir, admin toko | Cara pakai sehari-hari: login, buka kasir, jualan, bayar, cetak struk, hutang, refund, stok, laporan, pengaturan |
| [docs/PANDUAN-INSTALASI.md](docs/PANDUAN-INSTALASI.md) | Teknisi / yang memasang | Cara memasang dari nol, konfigurasi `.env`, menjalankan di jaringan toko, memperbarui, troubleshooting |
| [docs/PRINTER.md](docs/PRINTER.md) | Teknisi / pemilik printer | Memilih printer thermal, mode cetak browser (paling mudah), auto-print ESC/POS, tes printer |
| [docs/ARSITEKTUR.md](docs/ARSITEKTUR.md) | Developer / pengelola berikutnya | Struktur kode, database, rumus laporan, keamanan, testing, backup, CI |
| [docs/FAQ.md](docs/FAQ.md) | Semua | Pertanyaan dan masalah yang sering muncul |

---

## Ringkasan Cepat (untuk yang terburu-buru)

### Akun awal setelah instalasi
- `admin` / `password` - pemilik toko (lihat semua menu)
- `kasir` / `password` - kasir (kasir, penjualan, profil)

Role **Manager** dapat dibuat dari menu **User**; manager bisa membuka Penjualan & Laporan (tanpa Audit Log, Gudang, User, Pengaturan).

**Penting:** segera ganti password setelah login pertama lewat menu **Profil & Password**.

### Alur harian paling singkat
1. Login → klik **Buka Kasir** → isi modal awal (uang di laci) → Simpan
2. Klik menu **Kasir** → cari produk → klik produk untuk menambah ke keranjang
3. Pilih pelanggan bila perlu → klik **Bayar** → pilih metode → masukkan uang → Bayar
4. Struk otomatis terbuka di tab baru → pilih printer lalu Print
5. Selesai jualan → menu **Tutup Kasir** → catat kas keluar/masuk bila ada → hitung uang laci → isi **Saldo Akhir Aktual** → Simpan & Tutup Kasir

---

## Fitur Utama

- **Kasir cepat**: cari produk dengan nama/SKU, filter kategori, tambah qty, harga pelanggan & harga grosir otomatis, pintasan keyboard (`/`, `Enter`, `F2`, `Esc`), pencarian pelanggan cepat
- **Beberapa metode bayar**: Tunai (dengan kembalian/hutang), QRIS, Transfer, atau Split (gabungan beberapa metode, termasuk non-tunai + tunai 0 untuk hutang)
- **Diskon & voucher**: diskon persen manual atau kode voucher dengan minimal belanja & masa berlaku; tercatat di struk, detail transaksi, dan laporan
- **Hutang pelanggan**: halaman pelunasan tersendiri, pembayaran sebagian, riwayat, dan bukti pelunasan
- **Refund**: per item, hanya untuk transaksi lunas, dengan metode refund dan riwayat
- **Transaksi pending**: simpan pesanan yang belum dibayar lalu lanjutkan kapan saja; batalkan dengan alasan
- **Stok aman**: stok tersedia otomatis dikurangi item di transaksi lain yang masih terbuka, peringatan stok menipis, stock opname, label harga + barcode produk
- **Laporan lengkap**: ringkasan penjualan (grafik & tabel, perbandingan dengan kemarin di dashboard), top report, laporan hutang dengan umur piutang dan pengingat WhatsApp, tutup kasir, kas kasir, audit log; Export CSV dan Cetak/PDF via browser
- **Tiga peran**: Owner (semua menu), Manager (Penjualan + Laporan), Kasir (kasir, penjualan sendiri, profil)
- **Pengaturan printer**: halaman `/pengaturan` untuk melihat konfigurasi printer, generator isi `.env`, dan tes cetak
- **Keamanan**: hak akses berbasis role (`role:admin`, `role:admin,manager`), konfirmasi sebelum hapus data, proteksi minimal satu admin, audit log aktivitas, koreksi kas hanya di sesi aktif milik sendiri

---

## Teknologi yang Dipakai (ringkas)

- Laravel 13 (PHP 8.3+) dan PostgreSQL
- Inertia.js + Svelte 5 + Tailwind CSS 4 (tampilan web modern)
- Vite (pengelola aset)
- Printer: mode browser (default) atau ESC/POS via `mike42/escpos-php`

Penjelasan lengkap untuk developer ada di [docs/ARSITEKTUR.md](docs/ARSITEKTUR.md).
