# FAQ — Pertanyaan yang Sering Diajukan

Kumpulan pertanyaan populer dari pemilik toko, kasir, dan teknisi. Untuk panduan lengkap lihat [PANDUAN-PENGGUNA.md](PANDUAN-PENGGUNA.md), [PANDUAN-INSTALASI.md](PANDUAN-INSTALASI.md), [PRINTER.md](PRINTER.md), dan [ARSITEKTUR.md](ARSITEKTUR.md).

---

## Umum

**Apakah aplikasi bisa dipakai lebih dari satu komputer/kasir?**
Bisa. Jalankan aplikasi di satu server/komputer (`php artisan serve --host=0.0.0.0 --port=8000` atau web server), lalu komputer lain di jaringan membuka `http://IP-SERVER:8000`. Setiap kasir login dengan akunnya masing-masing.

**Apakah data tersimpan di browser atau di server?**
Semua data tersimpan di database PostgreSQL di server, bukan di browser. Browser hanya menampilkan tampilan.

**Apakah butuh internet?**
Tidak untuk pemakaian dalam toko (jaringan lokal). Koneksi internet hanya tidak diperlukan kecuali Anda memilih printer/keperluan lain. Aplikasi tidak memanggil layanan luar; tombol "Ingatkan WA" membuka WhatsApp di perangkat yang dipakai.

**Apa bedanya akun Owner (Admin), Manager, dan Kasir?**
Kasir: jualan, lihat penjualannya sendiri, refund, hutang, buka/tutup kasir, ganti password. Manager: semua itu + semua transaksi semua kasir (termasuk laba) dan semua laporan (Ringkasan, Top Report, Tutup Kasir, Kas Kasir, Hutang), tanpa Gudang/Pelanggan/Voucher/User/Pengaturan/Audit Log. Owner: semua itu + semua menu.

**Bagaimana cara menambah kasir baru?**
Login sebagai Owner → menu **User** → **Tambah User** → isi data + role **Kasir**.

---

## Kasir & Penjualan

**Kenapa menu Kasir tidak ada di sidebar?**
Kasir belum dibuka hari ini. Klik **Buka Kasir** dan isi saldo awal. Sesi berlaku sampai Anda klik **Tutup Kasir**.

**Apakah kas keluar/masuk yang salah bisa diubah?**
Bisa, selama sesi kasir yang sama masih aktif. Di halaman **Tutup Kasir** panel **Mutasi Kas Sesi Ini**, klik **Edit** atau **Hapus** pada baris kas tersebut. Setelah sesi ditutup, kas tidak bisa dikoreksi lagi (hanya tercatat di riwayat).

**Saya membuka kasir kemarin dan lupa menutupnya. Kenapa tidak bisa buka kasir lagi?**
Sistem menganggap sesi kemarin masih terbuka. Buka menu **Tutup Kasir** untuk menutup sesi kemarin terlebih dahulu (kemudian buka kasir baru). Atau minta admin memeriksa laporan Tutup Kasir.

**Kenapa stok di daftar produk lebih kecil dari stok fisik gudang?**
Stok yang ditampilkan di kasir = stok fisik − barang yang sedang ada di transaksi terbuka (`proses`/`pending`) kasir lain. Angka di daftar tidak ikut berkurang saat Anda memasukkan item ke keranjang (agar tampilan tidak lag); bila melebihi stok, server menolak dengan pesan "Stok produk tidak mencukupi".

**Kenapa produk tidak muncul di pencarian?**
Stok tersedia sudah habis (atau tersembunyi karena produk sudah dihapus). Cek di menu **Gudang → Produk** atau **Mutasi Stok**.

**Bagaimana cara mengubah harga untuk pelanggan tertentu?**
Buka **Gudang → Produk** → Edit produk → isi **Harga Pelanggan** (berlaku untuk semua pelanggan terdaftar). Setelah itu, di kasir pilih pelanggan lalu klik **Terapkan**.

**Bagaimana cara mengatur harga grosir?**
Edit produk → bagian **Harga Grosir** → isi Minimal Pembelian dan Harga Grosir (bisa lebih dari satu tingkat) → Update. Harga otomatis berlaku saat qty di keranjang mencapai minimal.

**Pelanggan bayar sebagian QRIS sebagian tunai, bagaimana?**
Di modal **Bayar**, pilih QRIS pada baris pertama (nominal otomatis), lalu klik **Tambah Metode Pembayaran (split)** dan pilih Tunai untuk sisanya. Total non-tunai tidak boleh melebihi tagihan.

**Pelanggan bayar QRIS Rp 5.000 dari tagihan Rp 15.000, kenapa error?**
Aturan sistem: pembayaran non-tunai saja tidak bisa menghasilkan kembalian ataupun hutang; jika hanya QRIS/Transfer nominalnya harus pas. Bila ingin ada sisa hutang, tambahkan baris **Tunai** lewat split (boleh diisi 0) — sisa tagihan otomatis dicatat sebagai hutang.

**Bagaimana memberi diskon atau voucher?**
Klik tombol **Diskon / Voucher** di halaman Kasir. Isi kode voucher (dari menu **Voucher** milik Owner) atau persentase diskon manual, klik **Terapkan**. Total, struk, dan laporan otomatis memakai nilai setelah diskon.

**Kenapa kembalian saya tidak muncul di pilihan QRIS?**
QRIS/Transfer dianggap pembayaran pas (non-tunai), sehingga tidak ada kembalian.

**Saya salah input transaksi yang belum dibayar, bagaimana?**
Klik **Batalkan** di halaman kasir, tulis alasan, konfirmasi. Transaksi berstatus Batal dan tidak dihitung di laporan.

**Bisa tidak menghapus transaksi yang sudah dibayar?**
Tidak dihapus. Gunakan **Refund** di detail penjualan. Syarat: transaksi selesai, bukan hasil refund, dan hutangnya sudah lunas.

**Refund saya tolak dengan pesan "Hutang transaksi belum lunas".**
Lunasi dulu hutangnya (di halaman Kasir → Transaksi Hutang → Bayar Hutang), baru refund.

**Apakah refund mengembalikan stok?**
Ya. Stok bertambah dan laporan omzet/top report bersih dari refund.

**Bagaimana cara melihat hutang yang belum lunas?**
Di halaman Kasir bagian **Transaksi Hutang**, atau untuk admin di **Laporan → Hutang**.

**Pelunasan sebagian bagaimana caranya?**
Klik **Bayar Hutang** → isi Jumlah Bayar lebih kecil dari sisa hutang → Bayar. Sisa hutang berkurang, dan pembayaran berikutnya bisa melanjutkan sisanya. Riwayat tercatat.

**Nominal pelunasan saya lebih dari sisa hutang dan ditolak.**
Memang dibatasi maksimal sebesar sisa hutang. Gunakan tombol **Bayar Penuh** untuk mengisi otomatis pas sebesar sisa.

**Kenapa laporan tanggal kemarin berubah setelah saya terima pelunasan hari ini?**
Seharusnya tidak berubah. Pelunasan dicatat di tanggal pembayaran, penjualan lama tetap seperti semula. Pastikan Anda melihat laporan dengan filter tanggal yang benar.

**Saya simpan transaksi pending, tapi tidak ketemu lagi?**
Pesanan pending tampil di tabel **Transaksi Pending** halaman kasir untuk akun yang sama. Bila transaksi pending dibuat akun kasir lain, login dengan akun tersebut.

**Ada dua transaksi terbuka milik saya?**
Sistem otomatis merapikan: hanya satu transaksi berstatus `proses` per akun; transaksi lain yang berisi item akan menjadi `pending` saat Anda memulai/menambah item transaksi baru.

---

## Kas & Tutup Kasir

**Dari mana angka Saldo Akhir Sistem dihitung?**
`Terima Pembayaran + Kas Masuk + Saldo Awal − Kas Keluar`. Terima Pembayaran sudah memperhitungkan penjualan tunai, pelunasan hutang, dan refund.

**Uang di laci berbeda dengan sistem, apakah tidak bisa tutup kasir?**
Tetap bisa. Isi **Saldo Akhir Aktual** sesuai uang fisik; aplikasi menampilkan selisih dan menyimpan keduanya di laporan tutup kasir.

**Bagaimana mencatat beli plastik/operasional dari laci?**
Di halaman **Tutup Kasir** (sebelum menutup) atau **Laporan → Kas Kasir → Tambah Transaksi**: isi nama transaksi, nominal, pilih **Uang Keluar**, simpan.

**Kenapa transaksi yang belum dibayar hilang setelah tutup kasir?**
Transaksi kosong (tanpa item) dihapus otomatis; transaksi berisi item diubah menjadi **Pending** sehingga bisa dilanjutkan saat buka kasir berikutnya.

**Setelah tutup kasir, menu Kas Kasir kosong?**
Halaman Kas Kasir menampilkan sesi yang sedang aktif milik Anda. Untuk melihat riwayat sesi yang sudah ditutup (semua kasir), buka **Laporan → Tutup Kasir**, lalu klik **Detail Kas** / **Cetak Laporan**.

---

## Struk & Printer

**Saat bayar, tab struk terbuka tapi dialog print tidak muncul.**
Klik tombol **Cetak Struk** di halaman struk. Pastikan popup tidak diblokir browser dan printer terpasang di komputer.

**Bagaimana mencetak ulang struk?**
Detail Penjualan → **Cetak Struk**; atau Riwayat Pelunasan → **Cetak**; atau Detail Kas sesi → **Cetak Laporan**.

**Struk tidak keluar dari printer thermal (mode ESC/POS).**
Muncul peringatan kuning dengan tautan **Cetak lewat browser** — gunakan itu. Untuk memperbaiki ESC/POS: jalankan `php artisan printer:test` di server dan ikuti solusi di [PRINTER.md](PRINTER.md#4-bila-printer-gagal-mode-escpos).

**Belum punya printer, apakah aplikasi tetap jalan?**
Ya. Mode default (browser) akan membuka pratinjau struk; Anda bisa menutupnya atau menyimpannya sebagai PDF. Tidak ada error.

**Ingin struk otomatis tanpa dialog print?**
Gunakan `PRINT_DRIVER=escpos` dengan printer Windows share atau printer LAN (port 9100). Lihat [PRINTER.md](PRINTER.md).

**Bagaimana mencetak label harga/barcode?**
Buka **Gudang → Produk** lalu klik ikon **Tag** pada produk. Halaman label menampilkan nama, harga, dan barcode dari SKU; gunakan tombol **Cetak** untuk membuka dialog print.

**Ingin ubah nama toko/alamat di struk?**
Ubah `PRINT_HEADER_LINES` di `.env` (pisahkan baris dengan `|`), lalu `php artisan config:clear`. Bisa juga melalui generator di menu **Pengaturan Printer**.

**Ingin ukuran kertas 80mm?**
Set `PRINT_PAPER_WIDTH=80` di `.env` lalu `php artisan config:clear`. Di dialog print browser pilih juga ukuran kertas 80mm.

**Mengubah `.env` tapi tidak ada efek?**
Jalankan `php artisan config:clear` (atau `php artisan optimize:clear`), lalu refresh browser.

---

## Laporan

**Apa arti "Laba Kotor" dan "Terima Pembayaran"?**
- **Laba Kotor** = omzet penjualan − modal barang (HPP) − refund. Ini laba kotor dagang (belum termasuk biaya operasional).
- **Terima Pembayaran** = uang yang benar-benar masuk = uang dari penjualan + pelunasan hutang − refund.

**Kenapa "Hutang Baru" dan "Pelunasan Hutang" terpisah?**
Hutang Baru = hutang yang timbul dari penjualan pada periode itu. Pelunasan Hutang = pembayaran hutang (dari penjualan periode mana pun) yang diterima pada periode itu.

**Apakah admin bisa melihat transaksi kasir lain?**
Bisa di menu **Penjualan** (semua transaksi + filter kasir), detail, refund, cetak struk, dan semua laporan.

**Bagaimana cara mengunduh laporan ke Excel?**
Klik tombol **Export CSV** di halaman laporan/penjualan. File `.csv` bisa dibuka di Excel (pemisah `;` dan sudah ada BOM UTF-8 agar huruf/format rapi).

**Top Report saya tidak menampilkan produk tertentu?**
Top Report hanya menampilkan produk yang terjual bersih (setelah refund) pada periode, kategori, dan kasir yang dipilih. Produk dengan penjualan 0 (misal semua direfund) tidak muncul.

**Apa fungsi tombol "Ingatkan WA"?**
Membuka WhatsApp (web/desktop) ke nomor telepon pelanggan dengan pesan pengingat sisa hutang otomatis. Hanya muncul jika pelanggan punya nomor telepon.

**Bagaimana melihat siapa yang mengubah harga/stok?**
Menu **Laporan → Audit Log** mencatat aktivitas penting (tambah/ubah/hapus produk beserta ringkasan perubahan, stock opname, pembayaran, refund, pembatalan, dll).

---

## Akun & Keamanan

**Lupa password?**
Minta admin (Owner) membuka menu **User** → Edit user → isi **Password Baru** → Update.

**Kenapa saya logout sendiri?**
Sesi login disimpan di cookie browser; jika cookie dihapus/dibersihkan atau melewati batas waktu, Anda perlu login ulang.

**Kenapa setelah 5x salah password muncul pesan tunggu?**
Perlindungan dari percobaan tebak password. Tunggu ±1 menit lalu coba lagi.

**Kenapa admin terakhir tidak bisa dihapus/diturunkan?**
Untuk mencegah aplikasi kehilangan pengelola. Buat admin lain dulu bila ingin mengganti.

---

## Instalasi & Teknis

**Aplikasi error "Vite manifest not found".**
Jalankan `npm install` lalu `npm run build` (atau `npm run dev` saat pengembangan).

**Port 8000 sudah dipakai aplikasi lain.**
Jalankan dengan port lain: `php artisan serve --host=127.0.0.1 --port=8010`.

**Bagaimana backup database?**
Jalankan `php artisan db:backup` — file SQL tersimpan di `storage/backups/`. Detail restore ada di [PANDUAN-INSTALASI.md](PANDUAN-INSTALASI.md#11-backup--restore-database).

**Bagaimana menjalankan test?**
`php artisan test` (butuh PostgreSQL database `kasir_app_test`) dan `npm run test:e2e` (butuh server jalan + Chrome/Edge). Detail di [ARSITEKTUR.md](ARSITEKTUR.md#6-testing--kualitas-kode).

**Apakah aplikasi bisa dipakai di HP/tablet?**
Tampilan dibuat responsif (Tailwind), tombol dan tabel bisa di-scroll di layar kecil. Untuk kasir sehari-hari layar komputer/tablet landscape lebih nyaman. Uji tampilan mobile secara menyeluruh belum dilakukan otomatis.

**Apakah ada fitur cetak PDF?**
Untuk struk, gunakan mode browser lalu pilih "Save as PDF" di dialog print. Untuk laporan dan daftar penjualan, klik tombol **Cetak / PDF** di halaman tersebut lalu pilih "Save as PDF" di dialog print browser. Untuk data mentah, tersedia **Export CSV**.
