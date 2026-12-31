# Panduan Pengguna — Kasir SiMas

Panduan ini ditulis untuk **pemilik toko, admin, dan kasir**. Semua langkah dijelaskan seperti Anda berbicara dengan aplikasi, tanpa istilah teknis rumit.

> Catatan: tombol yang disebut di sini biasanya tampil dengan nama yang sama persis di layar. Bila berbeda sedikit (misalnya karena ukuran layar), cari tombol dengan fungsi yang mirip.

---

## 1. Masuk (Login)

1. Buka alamat aplikasi di browser (misalnya `http://localhost:8000` atau alamat yang diberikan teknisi Anda).
2. Isi **Username** dan **Password**, lalu klik **Login**.
3. Centang **Ingat saya** bila ingin tetap masuk di komputer pribadi.
4. Setelah login, Anda akan melihat halaman **Dashboard**.

**Lupa/salah password berkali-kali?** Setelah 5 kali salah, aplikasi meminta Anda menunggu sebentar. Mintalah admin untuk mereset password lewat menu **User**.

**Keamanan:** Jangan bagikan akun. Setiap transaksi tercatat atas nama akun yang dipakai.

---

## 2. Mengenal Layar Utama

Di sisi kiri ada menu (sidebar). Menu yang tampil berbeda sesuai peran akun:

| Menu | Admin (Owner) | Manager | Kasir |
|---|---|---|---|
| Dashboard | ✅ | ✅ | ✅ |
| Kasir | ✅ (setelah buka kasir) | ✅ (setelah buka kasir) | ✅ (setelah buka kasir) |
| Penjualan | ✅ (semua kasir) | ✅ (semua kasir) | ✅ (hanya milik sendiri) |
| Gudang → Produk, Kategori, Mutasi Stok | ✅ | ❌ | ❌ |
| Laporan → Ringkasan Penjualan, Top Report, Tutup Kasir, Kas Kasir, Hutang | ✅ | ✅ | ❌ |
| Laporan → Audit Log | ✅ | ❌ | ❌ |
| Pelanggan | ✅ | ❌ | ❌ |
| Voucher | ✅ | ❌ | ❌ |
| User | ✅ | ❌ | ❌ |
| Pengaturan Printer | ✅ | ❌ | ❌ |
| Profil & Password | ✅ | ✅ | ✅ |
| Buka Kasir / Tutup Kasir | ✅ | ✅ | ✅ |
| Logout | ✅ | ✅ | ✅ |

Menu **Gudang** dan **Laporan** bisa diklik untuk membuka submenu.

**Apa bedanya Manager dan Owner?**
- **Owner (Admin)** bisa membuka semua menu.
- **Manager** bisa melihat dan mengelola **Penjualan** semua kasir (termasuk detail, laba, refund) serta semua **Laporan penjualan/hutang/kas/tutup kasir**, tetapi tidak bisa membuka Gudang, Pelanggan, Voucher, User, Pengaturan Printer, maupun Audit Log. Manager berguna untuk kepala toko/supervisor yang perlu memantau angka tanpa bisa mengubah data master.
- **Kasir** hanya bisa berjualan, menagih hutang, refund transaksinya sendiri, dan melihat penjualannya sendiri.

---

## 3. Membuka Kasir (Awal Shift)

Setiap kasir harus **membuka kasir** sebelum bisa berjualan.

1. Klik **Buka Kasir** di sidebar (atau tombol di Dashboard).
2. Isi **Saldo Awal** — jumlah uang tunai yang ada di laci kasir saat shift dimulai.
3. Klik **Simpan**.
4. Dashboard akan menampilkan **Kasir Aktif** beserta waktu mulai dan saldo awal.

Selama kasir aktif, menu **Kasir** dan **Tutup Kasir** muncul di sidebar. Anda hanya bisa membuka satu sesi kasir per hari per akun.

---

## 4. Berjualan di Halaman Kasir

Buka menu **Kasir**.

### 4.1 Mencari dan menambah produk
- Ketik nama produk atau SKU di kotak **Cari Produk**.
- Pintasan keyboard: tekan **/** untuk langsung fokus ke kotak **Cari Produk**, **Enter** untuk menambah produk, dan **F2** untuk membuka jendela **Bayar**. Tekan **Esc** untuk menutup jendela yang sedang terbuka.
- Klik produk pada daftar untuk menambahkannya ke keranjang.
- Bila hanya ada satu produk yang cocok (atau Anda mengetik SKU/nama persis), tekan **Enter** untuk langsung menambah.
- Gunakan tombol kategori (Semua, Makanan, Minuman, …) untuk mempersempit daftar.
- Angka **stok** di daftar produk tidak berubah otomatis saat keranjang diisi (sengaja dibuat statis agar halaman kasir tetap cepat). Angka tersebut sudah memperhitungkan barang di transaksi terbuka kasir lain; bila jumlah di keranjang melebihi stok, server akan menolak dengan pesan **Stok produk tidak mencukupi.**

### 4.2 Mengatur keranjang
- Tombol **+** / **−** menambah atau mengurangi jumlah.
- Anda juga bisa mengetik angka jumlah langsung di kotak QTY.
- Tombol tempat sampah menghapus item dari keranjang.
- **Total** di bawah tabel menunjukkan jumlah yang harus dibayar.

### 4.3 Pelanggan & nama pembeli
- Ketik di kotak **Cari pelanggan...** untuk menyaring daftar pelanggan dengan cepat, lalu pilih pelanggan di daftar **Pelanggan** dan klik **Terapkan**. Bila pelanggan punya harga khusus atau harga grosir, harga di keranjang otomatis menyesuaikan.
- Untuk pembeli yang belum terdaftar, isi **Nama Pembeli** (tersimpan di struk).
- Belum ada daftar pelanggannya? Klik **Pelanggan Baru**, isi Nama, Alamat, No Telepon, lalu **Simpan Pelanggan**. Pelanggan baru langsung terpilih.

### 4.4 Diskon & Voucher
- Klik tombol **Diskon / Voucher** di bawah keranjang.
- Isi **Kode Voucher** (contoh `HEMAT10`) *atau* **Diskon Manual (%)** — pilih salah satu. Voucher memiliki aturan minimal belanja dan tanggal berlaku yang diatur Owner di menu **Voucher**.
- Klik **Terapkan**. Total di keranjang langsung berkurang, dan baris **Diskon** tampil di rincian.
- Untuk menghapus diskon, buka lagi jendela **Diskon / Voucher** lalu klik **Hapus Diskon**.
- Diskon juga tercetak di struk, tersimpan di riwayat transaksi, dan mengurangi **Total Penjualan** serta **Laba Kotor** di laporan.

### 4.5 Menyimpan pesanan (Pending)
- Klik **Simpan** untuk menunda pembayaran. Pesanan pindah ke bagian **Transaksi Pending** di bawah.
- Untuk melanjutkan, klik **Lanjutkan** pada baris pesanan tersebut.
- Catatan: bila Anda mulai transaksi baru sementara masih ada transaksi lain berisi item, transaksi lama otomatis menjadi pending (tidak hilang).

### 4.6 Membatalkan pesanan
- Klik **Batalkan**, tulis **alasan pembatalan**, lalu **Ya, Batalkan**.
- Transaksi berstatus **Batal** dan tetap terlihat di riwayat Penjualan (tidak dihitung di laporan).

### 4.7 Membayar
Klik **Bayar** (atau tekan **F2**). Di jendela pembayaran:

1. **Total Tagihan** terlihat di atas (sudah dipotong diskon/voucher).
2. Pilih metode pembayaran:
   - **Tunai** - masukkan uang yang diterima. Gunakan tombol cepat **Uang Pas**, **10rb**, **20rb**, **50rb**, **100rb**. Aplikasi menghitung **Kembalian** atau **Hutang** secara otomatis.
   - **QRIS** atau **Transfer** - nominal otomatis sama dengan tagihan (tidak ada kembalian dan tidak bisa hutang).
   - **Tambah Metode Pembayaran (split)** - misalnya pelanggan bayar sebagian QRIS lalu sisanya tunai. Isi nominal masing-masing. Aturan: total non-tunai tidak boleh melebihi tagihan; bila hanya non-tunai, nominalnya harus pas. Bila ada baris **Tunai** (termasuk bernilai 0), sisa tagihan yang belum dibayar otomatis dicatat sebagai **Hutang**.
3. Klik **Bayar**.

Setelah berhasil:
- Muncul pesan **"Transaksi berhasil dibayar."**
- Keranjang kosong dan siap untuk pembeli berikutnya.
- Struk terbuka di tab baru lalu dialog cetak browser muncul (lihat bagian [Cetak Struk](#8-mencetak-struk)).
- Bila ada tagihan tersisa, transaksi masuk daftar **Transaksi Hutang** di bawah halaman kasir.

---

## 5. Menagih Hutang

Semua transaksi yang belum lunas tampil di tabel **Transaksi Hutang** pada halaman Kasir (kolom **Sisa Hutang**).

1. Klik **Bayar Hutang** pada baris transaksi.
2. Halaman **Bayar Hutang** menampilkan:
   - Info transaksi (pembeli, kasir, tanggal)
   - Total Belanja, Sudah Dibayar, Sisa Hutang, dan progress bar
   - Daftar item yang dibeli
   - Form **Catat Pembayaran** dan **Riwayat Pembayaran**
3. Isi **Jumlah Bayar** (boleh sebagian) atau klik **Bayar Penuh** untuk mengisi otomatis sisa hutang.
4. Tambahkan **Catatan** bila perlu (contoh: "transfer BCA").
5. Klik **Bayar**.

Aturan penting:
- Nominal tidak boleh melebihi sisa hutang.
- Bila sudah dibayar penuh, status hutang menjadi **Lunas** dan hilang dari daftar hutang.
- Setiap pembayaran bisa dicetak buktinya lewat tautan **Cetak** di riwayat pembayaran.
- Laporan penjualan tanggal lama **tidak berubah** ketika hutang dilunasi di tanggal lain; pelunasan tercatat di tanggal pembayarannya.

---

## 6. Melihat Penjualan & Refund

### 6.1 Daftar Penjualan
Buka menu **Penjualan**.

- **Owner/Admin** dan **Manager** melihat semua transaksi dari semua kasir; **Kasir** hanya melihat transaksinya sendiri.
- Gunakan pencarian (kode / nama pembeli), filter **Status**, filter **Metode** (Tunai/QRIS/Transfer/Split), dan (untuk admin/manager) filter **Kasir** untuk menyaring data. Klik **Reset** untuk mengosongkan semua filter.
- Klik ikon mata **Detail** untuk membuka detail transaksi.
- Tombol **Export CSV** mengunduh daftar sesuai filter (bisa dibuka dengan Excel/Google Sheets).
- Tombol **Cetak / PDF** membuka dialog print browser; pilih printer atau "Save as PDF".

### 6.2 Detail & cetak ulang
Di halaman detail penjualan:
- Terlihat No Transaksi, Kasir, Waktu, Pelanggan, Status, Subtotal, Diskon (bila ada), Total Tagihan, Dibayar (beserta metode), Kembalian/Sisa Hutang.
- Untuk **Owner/Admin dan Manager** tampil juga **HPP** (modal barang) dan **Laba Kotor** transaksi tersebut.
- Bila split payment, rincian tiap metode tampil dalam badge.
- Bila ada refund, riwayat refund tampil beserta tautan **Cetak** struk refund.
- Tombol **Cetak Struk** membuka struk di tab baru (browser).
- Tombol **Print Thermal** mengirim langsung ke printer thermal (hanya berfungsi bila driver ESC/POS diaktifkan).
- Tombol **Kembali ke Kasir** untuk cepat lanjut berjualan.

### 6.3 Refund
Refund hanya bisa dilakukan bila:
- Transaksi berstatus **Selesai** dan bukan hasil refund
- Hutang transaksi sudah **Lunas**

Cara:
1. Buka detail penjualan → klik **Refund**.
2. Isi **QTY Refund** untuk item yang dikembalikan (maksimal sisa yang belum direfund).
3. Pilih **Metode Refund** (Tunai/QRIS/Transfer).
4. Isi **Alasan Refund** (wajib).
5. Klik **Refund**.

Setelah berhasil, stok produk bertambah kembali, omzet & laporan produk terlaris otomatis dikurangi, dan transaksi refund (kode `RFN…`) tercatat.

---

## 7. Kas Keluar / Masuk & Tutup Kasir

### 7.1 Menutup kasir
Buka menu **Tutup Kasir** (saat sesi aktif).

Di halaman ini terlihat:
- **Kasir**: nomor sesi, waktu mulai, modal awal
- **Saldo Akhir Sistem**: jumlah uang laci yang seharusnya ada (penjualan tunai & pelunasan + kas masuk + modal awal − refund tunai − kas keluar)
- Rincian: Total Penjualan, Terima Pembayaran, Pelunasan Hutang, Hutang Baru, Refund, Kas Masuk, Kas Keluar, Total Transaksi, Transaksi Hutang

Langkah:
1. Hitung uang fisik di laci kasir.
2. Isi **Saldo Akhir Aktual (uang di laci)**.
3. Aplikasi menampilkan kotak **Selisih** berwarna: hijau (pas), biru (uang lebih), atau merah (uang kurang).
4. Klik **Simpan & Tutup Kasir**.

Setelah ditutup:
- Pesan **"Berhasil menutup kasir."** muncul.
- Struk laporan tutup kasir terbuka di tab baru untuk dicetak.
- Transaksi yang masih terbuka dirapikan otomatis (yang berisi item menjadi Pending, yang kosong dihapus).

### 7.2 Mencatat kas masuk/keluar
Di halaman **Tutup Kasir** ada panel **Catat Kas Masuk / Keluar** (sebelum menutup):
- Isi **Nama Transaksi** (contoh: "Beli plastik"), **Nominal**, pilih **Jenis** (Uang Masuk/Uang Keluar), dan **Catatan**.
- Klik **Simpan Kas**.

Mutasi kas sesi ini langsung tampil di panel **Mutasi Kas Sesi Ini** dan memengaruhi Saldo Akhir Sistem.

**Koreksi saat sesi masih aktif:** setiap baris di **Mutasi Kas Sesi Ini** punya tombol **Edit** (ubah nama/nominal/jenis/catatan) dan **Hapus** (dengan konfirmasi). Koreksi hanya bisa dilakukan oleh pemilik kas dan hanya selama sesi kasir yang sama masih aktif; semua koreksi tercatat di Audit Log (`kas.update`, `kas.hapus`).

---

## 8. Mencetak Struk

Aplikasi mendukung dua cara cetak:

### Cara utama (default): cetak lewat browser
Ini paling mudah dan tidak perlu setelan khusus.
1. Setelah transaksi dibayar (atau pelunasan, atau tutup kasir), **tab baru terbuka** berisi tampilan struk dan dialog print browser.
2. Pada dialog print:
   - **Destination/Printer**: pilih printer thermal Anda
   - **Paper size**: pilih ukuran sesuai kertas (58mm atau 80mm)
   - Matikan **Headers and footers** bila tersedia
3. Klik **Print**.

Jika dialog tidak muncul otomatis, klik tombol **Cetak Struk** di halaman struk.

Cetak ulang kapan saja:
- Detail Penjualan → **Cetak Struk**
- Riwayat pelunasan → **Cetak**
- Laporan → Tutup Kasir → **Detail Kas** → **Cetak Laporan**
- Halaman laporan/penjualan → tombol **Cetak / PDF** (mencetak daftar yang sedang tampil)

**Label harga & barcode produk:**
- Buka **Gudang → Produk**, klik ikon **Tag** (Cetak Label) pada baris produk.
- Halaman label menampilkan nama produk, harga jual, satuan, barcode dari **SKU**, dan teks SKU. Gunakan printer label atau cetak ke kertas biasa, lalu tempel di rak/barang. Tekan **Cetak** di halaman label untuk membuka dialog print browser.

> Catatan: printer thermal harus terpasang dan driver-nya terinstal di komputer kasir (sama seperti cara mencetak dokumen biasa).

### Cara opsional: cetak langsung (ESC/POS)
Bila ingin struk langsung keluar tanpa dialog (misalnya printer terhubung jaringan/LAN), minta admin/teknisi mengatur `PRINT_DRIVER=escpos` di file `.env`. Detailnya ada di [PRINTER.md](PRINTER.md).

Bila printer ESC/POS gagal dihubungi, akan muncul peringatan kuning di atas halaman dengan tautan **Cetak lewat browser** — Anda tetap bisa mencetak.

---

## 9. Mengelola Produk & Kategori (Admin)

### 9.1 Kategori
Menu **Gudang → Kategori**.
- **Tambah Kategori**: isi Nama dan Urutan (angka urutan tampilan), klik Simpan.
- **Edit**: klik ikon pensil.
- **Hapus**: klik ikon tempat sampah → konfirmasi. Kategori yang masih dipakai produk tidak bisa dihapus.

### 9.2 Produk
Menu **Gudang → Produk**.
- Gunakan kotak **Cari** (nama/SKU) dan tombol **Cari** untuk mencari produk.
- **Tambah Produk** membuka form:
  - **Nama Produk**, **Kategori**, **Nomor SKU** (kode unik barang/barcode), **Stok** awal, **Stok Minimum** (batas peringatan stok menipis), **Harga Beli**, **Harga Jual**, **Satuan** (pcs, kg, liter, …)
  - **Harga Pelanggan** (opsional) — harga khusus untuk pelanggan terdaftar (harus di antara harga beli dan harga jual)
  - **Harga Grosir** (opsional) — isi Minimal Pembelian + Harga Grosir, klik **+ Tambah Harga Grosir** untuk beberapa tingkatan
- **Edit** produk: ubah data/harga. Bila Anda mengubah **Stok** di form edit, itu dianggap penyesuaian stok manual dan tercatat di Mutasi Stok beserta nama Anda.
- **Hapus**: klik ikon tempat sampah → **Ya, Hapus**. Produk yang pernah terjual tidak benar-benar dihapus (disembunyikan) agar riwayat transaksi tetap utuh.
- Produk dengan stok di bawah/di samakan **Stok Minimum** akan diberi tanda peringatan kuning.

> Nama produk dan SKU yang pernah dihapus boleh dipakai lagi untuk produk baru.

---

## 10. Stok & Stock Opname (Admin)

Menu **Gudang → Mutasi Stok**.

Halaman ini berisi:
- **Peringatan stok menipis** di bagian atas (bila ada produk yang stoknya ≤ stok minimum).
- **Stock Opname / Penyesuaian**:
  1. Pilih **Produk**
  2. Isi **Stok Baru** (hasil hitung fisik di rak/gudang)
  3. Isi **Alasan Penyesuaian** (contoh: "Hitung fisik gudang", "Barang rusak")
  4. Klik **Simpan Stock Opname**
- **Riwayat Mutasi Stok**: daftar semua keluar-masuk stok (penjualan, refund, penyesuaian edit produk, stock opname) lengkap dengan waktu, produk, perubahan (+/−), alasan, dan nama user yang melakukannya. Bisa dicari berdasarkan nama/SKU.

---

## 11. Pelanggan, Voucher & User (Admin)

### 11.1 Pelanggan
Menu **Pelanggan**.
- Kotak **Cari** menyaring berdasarkan nama, telepon, atau alamat. Daftar ditampilkan 20 per halaman.
- **Tambah Pelanggan**: Nama, Alamat, No Telepon.
- Ikon mata **Detail** membuka halaman riwayat pelanggan: total transaksi, total belanja, sisa hutang aktif, daftar hutang aktif, dan 50 transaksi terakhir beserta tautan struk.
- **Edit** / **Hapus** (dengan konfirmasi). Nomor telepon pelanggan dipakai untuk tombol **Ingatkan WA** di Laporan Hutang.

### 11.2 Voucher Diskon
Menu **Voucher**.
- **Tambah Voucher**: **Kode** (huruf besar, unik), **Tipe** (Persen / Nominal), **Nilai**, **Minimal Belanja**, **Berlaku Sampai** (kosongkan = selamanya), dan centang **Aktif**.
- Validasi: diskon persen maksimal 100; tanggal berlaku tidak boleh mundur.
- **Edit** / **Hapus** (dengan konfirmasi). Voucher yang dihapus tidak bisa dipakai lagi, tetapi kode lama tetap tercatat di transaksi yang sudah memakainya.
- Voucher aktif otomatis muncul sebagai saran saat kasir membuka jendela **Diskon / Voucher**.

### 11.3 User (Karyawan)
Menu **User**.
- **Tambah User**: Nama, Alamat, No Telepon, Username, Password (minimal 6 karakter), dan **Role**:
  - **Kasir** - hanya bisa kasir, penjualan sendiri, refund, buka/tutup kasir, profil
  - **Manager** - bisa kasir + melihat/mengelola semua **Penjualan** dan semua **Laporan** (kecuali Audit Log), tanpa akses Gudang/Pelanggan/Voucher/User/Pengaturan
  - **Owner (Admin)** - akses semua menu
- **Edit**: bisa ganti password (kosongkan bila tidak diubah) dan role.
- **Hapus** (dengan konfirmasi). Anda tidak bisa menghapus/menurunkan role akun sendiri, dan aplikasi mencegah menghapus admin terakhir.

---

## 12. Laporan (Admin & Manager)

Semua laporan punya tombol **Export CSV** untuk diunduh dan dibuka di Excel/Google Sheets, serta tombol **Cetak / PDF** untuk mencetak atau menyimpan laporan yang sedang tampil sebagai PDF lewat dialog print browser. Halaman **Laporan → Audit Log** hanya bisa dibuka Owner (Admin).

### 12.1 Ringkasan Penjualan
Menu **Laporan → Ringkasan Penjualan**.

- Pilih periode dengan tombol cepat: **Hari Ini**, **Kemarin**, **7 Hari Terakhir**, **30 Hari Terakhir**, **Bulan Ini**, **Bulan Lalu**, **Tahun Ini**, atau **Kustom** (isi tanggal mulai dan akhir).
- Filter **Kasir** untuk melihat data kasir tertentu, atau **Semua Kasir**.
- Klik **Tampilkan** (tanggal/kasir berubah otomatis memuat data).
- Kartu angka utama:
  - **Total Penjualan** - omzet barang yang terjual setelah diskon/voucher (belum dikurangi refund)
  - **Laba Kotor** - omzet - modal barang (HPP) - refund
  - **Terima Pembayaran** - uang yang benar-benar diterima = uang dari penjualan + pelunasan hutang - refund
  - **Refund**, **Hutang Baru**, **Pelunasan Hutang**, **Diskon**, **Rata-Rata Transaksi**, **Total Transaksi**, **Total Produk Terjual**
- Tabel **Rincian per Periode** menampilkan angka yang sama per hari/minggu/bulan sesuai rentang tanggal.
- Grafik batang **Grafik Omzet per Periode** membantu melihat naik-turun omzet.
- Semua transaksi dipotong diskon lebih dulu, jadi omzet dan laba sudah bersih dari diskon/voucher.

### 12.2 Top Report
Menu **Laporan → Top Report**.
- Pilih periode, filter **Kategori**, dan filter **Kasir**.
- Menampilkan daftar produk terlaris (terjual bersih setelah refund) beserta total harga.
- Ringkasan: Total Produk Terjual dan Harga Total.

### 12.3 Laporan Hutang
Menu **Laporan → Hutang**.
- Menampilkan **Total Piutang Berjalan** (semua sisa hutang).
- Kartu **Umur Piutang**: 0–7 hari, 8–30 hari, lebih dari 30 hari.
- Tabel per pembeli: nama, telepon, tanggal, total hutang, tombol **Ingatkan WA** (membuka WhatsApp dengan pesan pengingat otomatis), dan **Detail** untuk melihat rincian per transaksi (kode, tanggal, umur hari, total beli, total hutang, dibayar, sisa).
- **Export CSV** tersedia di kanan atas.

### 12.4 Laporan Tutup Kasir
Menu **Laporan → Tutup Kasir**.
- Menampilkan semua sesi kasir (semua kasir; bisa difilter per kasir) pada rentang tanggal.
- Kolom: Tanggal, Kasir, Waktu mulai–selesai, Saldo Awal, Saldo Akhir, Status.
- Tombol **Detail Kas** membuka rincian mutasi kas sesi tersebut (saldo awal, kas masuk, kas keluar, daftar transaksi kas) dan tombol **Cetak Laporan** untuk mencetak ulang laporan tutup kasir.

### 12.5 Laporan Kas Kasir
Menu **Laporan → Kas Kasir**.
- Menampilkan mutasi kas sesi kasir yang sedang aktif milik Anda (saldo awal, kas masuk, kas keluar).
- Tombol **Tambah Transaksi** untuk mencatat kas masuk/keluar (hanya aktif saat sesi kasir terbuka).

### 12.6 Audit Log (khusus Owner/Admin)
Menu **Laporan → Audit Log**.
- Menampilkan riwayat aktivitas penting: siapa, kapan, aksi apa, dan deskripsinya.
- Contoh aksi: `produk.tambah`, `produk.update`, `produk.hapus`, `stok.opname`, `transaksi.bayar`, `transaksi.refund`, `transaksi.batal`, `hutang.bayar`, `kasir.buka`, `kasir.tutup`, `kas.tambah`, `kas.update`, `kas.hapus`, `user.tambah`, `user.update`, `user.hapus`, `kategori.*`, `pelanggan.*`, `voucher.*`.

### 12.7 Ringkasan Dashboard
Di Dashboard, kartu **Penjualan Hari Ini**, **Terima Pembayaran**, dan **Transaksi Hari Ini** menampilkan perbandingan singkat dengan hari kemarin (▲/▼ beserta persentase).

---

## 13. Profil & Password

Menu **Profil & Password** (atau klik nama/avatars di kanan atas).
- Melihat info akun (nama, username, role, telepon, alamat).
- **Ganti Password**: isi Password Lama, Password Baru (min. 8 karakter), Konfirmasi Password Baru, klik **Simpan Password**.

---

## 14. Pengaturan Printer (Admin)

Menu **Pengaturan Printer** (`/pengaturan`).
- Menampilkan konfigurasi printer yang sedang aktif (driver, koneksi, tujuan, lebar kertas, potong kertas).
- **Generator Konfigurasi .env**: pilih driver/koneksi/ukuran/header/footer, lalu salin teks yang dihasilkan ke file `.env` di server (minta bantuan teknisi bila tidak terbiasa).
- Setelah mengubah `.env`, jalankan `php artisan config:clear` di server.
- **Tes cetak** tersedia lewat perintah `php artisan printer:test` di server atau tombol di halaman pengaturan (tombol memanggil tes yang sama).

Penjelasan lengkap printer ada di [PRINTER.md](PRINTER.md).

---

## 15. Tanya-Jawab Cepat

**Kenapa menu Kasir tidak muncul?**
Anda belum membuka kasir hari ini. Klik **Buka Kasir** dulu.

**Kenapa produk tidak bisa ditambah ke keranjang?**
Stok tersedia habis atau habis karena dipakai transaksi lain yang masih terbuka. Periksa angka stok di daftar produk atau selesaikan/batalkan transaksi pending lain.

**Kenapa harga berubah saat memilih pelanggan?**
Pelanggan terdaftar bisa memakai **harga pelanggan** atau **harga grosir** (bila jumlah melewati minimal grosir). Itu normal dan tercantum di struk.

**Saya salah memasukkan transaksi; bagaimana?**
Bila belum dibayar: klik **Batalkan** dan isi alasan. Bila sudah dibayar: lakukan **Refund** di detail penjualan (syarat refund terpenuhi).

**Kenapa hutang tidak bisa direfund?**
Refund hanya untuk transaksi yang hutangnya sudah lunas. Lunasi dulu hutangnya lewat menu Bayar Hutang.

**Selisih kas tidak nol saat tutup kasir?**
Periksa kembali uang fisik vs Saldo Akhir Sistem; pastikan semua kas masuk/keluar sudah dicatat. Anda tetap bisa menyimpan saldo aktual; selisih akan tercatat di laporan.

**Di mana struk yang tadi?**
Tab struk terbuka otomatis saat pembayaran. Bila tertutup, cetak ulang dari Detail Penjualan → **Cetak Struk**.

**Bagaimana memberi diskon atau memakai voucher?**
Di halaman Kasir, klik **Diskon / Voucher**, lalu isi kode voucher atau persentase diskon manual, kemudian **Terapkan**. Owner dapat mengelola daftar voucher di menu **Voucher**.

**Saya Manager, kenapa menu Gudang/User tidak muncul?**
Memang begitu. Role Manager hanya untuk memantau Penjualan dan Laporan (tanpa Audit Log). Minta Owner bila perlu akses lebih.

**Bagaimana mencetak label harga beserta barcode?**
Buka **Gudang → Produk**, klik ikon **Tag** pada produk. Barcode diambil dari **SKU** produk.

Masih ada pertanyaan lain? Lihat [FAQ.md](FAQ.md) atau hubungi admin/teknisi Anda.
