import { chromium } from 'playwright-core';
import fs from 'node:fs';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const candidates = [
    process.env.CHROME_PATH,
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    '/usr/bin/google-chrome',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
].filter(Boolean);
const chrome = candidates.find((p) => fs.existsSync(p));

if (!chrome) {
    console.error('Browser Chrome/Edge tidak ditemukan. Set environment CHROME_PATH.');
    process.exit(1);
}

let passed = 0;
const log = (msg) => {
    passed++;
    console.log(`  [OK] ${msg}`);
};
const check = (cond, msg) => {
    if (!cond) throw new Error(`ASSERT GAGAL: ${msg}`);
    log(msg);
};

const browser = await chromium.launch({ executablePath: chrome, headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 950 }, locale: 'id-ID' });
const page = await context.newPage();
page.setDefaultTimeout(15000);

const consoleErrors = [];
page.on('pageerror', (e) => consoleErrors.push(`pageerror: ${e.message}`));
page.on('console', (m) => {
    if (m.type() === 'error') consoleErrors.push(`console: ${m.text()}`);
});
page.on('response', (res) => {
    if (res.status() >= 500) consoleErrors.push(`HTTP ${res.status()}: ${res.url()}`);
});

const goto = async (path) => {
    await page.goto(base + path, { waitUntil: 'domcontentloaded' });
    await page.waitForLoadState('networkidle').catch(() => {});
};
const waitText = async (text, timeout = 15000) => {
    await page.getByText(text, { exact: false }).first().waitFor({ timeout });
};
const waitPath = async (path, timeout = 15000) => {
    await page.waitForURL((u) => u.pathname === path, { timeout });
};

async function run() {
    // 1. Login
    await goto('/login');
    check((await page.title()).includes('Kasir SiMas'), 'Halaman login termuat dengan judul benar');
    await page.locator('input[name="username"]').fill('admin');
    await page.locator('input[name="password"]').fill('password');
    await page.getByRole('button', { name: /^Login$/i }).click();
    await waitPath('/');
    await waitText('Status Kasir');
    log('Login admin berhasil dan masuk dashboard');

    // 2. Buka kasir
    await page.getByRole('link', { name: /Buka Kasir/ }).first().click();
    await waitPath('/buka_kasir');
    await page.locator('input[name="saldo_awal"]').fill('100000');
    await page.getByRole('button', { name: /Simpan/ }).click();
    await waitPath('/');
    await waitText('Kasir Aktif');
    log('Buka kasir dengan saldo awal 100.000 berhasil');

    // 3. Kasir: tambah produk, qty, harga pelanggan, bayar QRIS
    await goto('/kasir');
    await waitText('Cari Produk');
    await page.getByRole('button', { name: /Contoh Produk/ }).first().waitFor();
    log('Halaman kasir memuat daftar produk dari endpoint pencarian');

    await page.getByRole('button', { name: /Contoh Produk/ }).first().click();
    await page.locator('tfoot').getByText('Rp 10.000').waitFor();
    log('Tambah produk ke keranjang (Rp 10.000)');

    await page.getByRole('button', { name: 'Tambah qty' }).click();
    await page.locator('tfoot').getByText('Rp 20.000').waitFor();
    log('Tombol + menambah qty menjadi 2 (Rp 20.000)');

    await page.locator('select').first().selectOption({ label: 'Pelanggan Umum' });
    await page.getByRole('button', { name: /Terapkan/ }).click();
    await page.locator('tfoot').getByText('Rp 19.000').waitFor();
    log('Harga pelanggan otomatis diterapkan (2 × Rp 9.500 = Rp 19.000)');

    await page.getByRole('button', { name: 'Bayar', exact: true }).click();
    const dialog = page.locator('[role="dialog"]');
    await dialog.waitFor();
    await dialog.locator('select').first().selectOption('qris');
    check((await dialog.locator('input[type="number"]').first().inputValue()) === '19000', 'Metode QRIS otomatis mengisi nominal sesuai tagihan');
    const popupPromise = context.waitForEvent('page', { timeout: 8000 }).catch(() => null);
    await dialog.getByRole('button', { name: 'Bayar', exact: true }).click();
    await waitText('Transaksi berhasil dibayar');
    await waitText('Belum ada produk dipilih');
    const strukPage = await popupPromise;
    check(!!strukPage, 'Halaman struk otomatis terbuka di tab baru (mode browser print)');
    await strukPage.waitForLoadState('domcontentloaded');
    check(strukPage.url().includes('/struk/transaksi/'), 'URL halaman struk benar');
    await strukPage.getByText('STRUK PEMBAYARAN').waitFor();
    await strukPage.getByText('QRIS').waitFor();
    await strukPage.close();
    log('Struk browser tampil lengkap dengan metode QRIS');
    log('Pembayaran QRIS berhasil dan keranjang dikosongkan');

    // 4. Hutang & pelunasan
    await page.getByRole('button', { name: /Contoh Produk/ }).first().click();
    await page.locator('tfoot').getByText('Rp 10.000').waitFor();
    await page.getByRole('button', { name: 'Tambah qty' }).click();
    await page.locator('tfoot').getByText('Rp 20.000').waitFor();
    await page.getByRole('button', { name: 'Bayar', exact: true }).click();
    await dialog.waitFor();
    await dialog.locator('input[type="number"]').first().fill('5000');
    await dialog.getByText('Rp 15.000').waitFor();
    log('Modal bayar tunai menghitung hutang Rp 15.000 dari bayar Rp 5.000');
    await dialog.getByRole('button', { name: 'Bayar', exact: true }).click();
    await waitText('Transaksi berhasil dibayar');

    const hutangCard = page.locator('section', { hasText: 'Transaksi Hutang' }).last();
    await hutangCard.getByText('Rp 15.000').waitFor();
    await hutangCard.getByRole('link', { name: /Bayar Hutang/ }).click();
    await page.waitForURL((u) => u.pathname.startsWith('/kasir/hutang/'));
    await waitText('Informasi Hutang');
    await waitText('Riwayat Pembayaran');
    await page.locator('input[name="nominal"]').fill('5000');
    await page.getByRole('button', { name: 'Bayar', exact: true }).click();
    await waitPath('/kasir');
    await waitText('Pembayaran hutang berhasil dicatat');
    await hutangCard.getByText('Rp 10.000').waitFor();
    log('Pelunasan sebagian Rp 5.000 tercatat, sisa hutang menjadi Rp 10.000');

    await hutangCard.getByRole('link', { name: /Bayar Hutang/ }).click();
    await page.waitForURL((u) => u.pathname.startsWith('/kasir/hutang/'));
    await waitText('Rp 10.000');
    await page.getByRole('button', { name: 'Bayar Penuh' }).click();
    check((await page.locator('input[name="nominal"]').inputValue()) === '10000', 'Tombol Bayar Penuh mengisi sisa hutang Rp 10.000');
    await page.getByRole('button', { name: 'Bayar', exact: true }).click();
    await waitPath('/kasir');
    await waitText('Pembayaran hutang berhasil dicatat');
    await hutangCard.getByText('Tidak ada data').waitFor();
    log('Pelunasan penuh berhasil, daftar transaksi hutang kosong');

    // 5. Pending, lanjutkan, batalkan
    await page.getByRole('button', { name: /Contoh Produk/ }).first().click();
    await page.locator('tfoot').getByText('Rp 10.000').waitFor();
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await waitText('Transaksi berhasil disimpan');
    const pendingCard = page.locator('section', { hasText: 'Transaksi Pending' }).last();
    await pendingCard.getByRole('link', { name: /Lanjutkan/ }).click();
    await page.waitForURL((u) => /^\/kasir\/\d+$/.test(u.pathname));
    await page.getByRole('button', { name: 'Batalkan' }).click();
    const cancelDialog = page.locator('[role="dialog"]');
    await cancelDialog.locator('textarea').fill('Pembeli membatalkan pesanan');
    await cancelDialog.getByRole('button', { name: /Ya, Batalkan/ }).click();
    await waitPath('/kasir');
    await waitText('Transaksi dibatalkan');
    log('Simpan pending, lanjutkan, lalu batalkan dengan alasan berhasil');

    // 6. Refund
    await goto('/penjualan');
    await waitText('Daftar Penjualan');
    const saleRow = page.locator('tbody tr').filter({ hasText: 'Selesai' }).filter({ hasNotText: 'Hutang' }).filter({ hasNotText: 'Refund' }).first();
    await saleRow.waitFor();
    await saleRow.getByRole('link', { name: 'Detail' }).click();
    await page.waitForURL((u) => /^\/penjualan\/\d+$/.test(u.pathname));
    await waitText('Detail Penjualan');
    await page.getByRole('link', { name: 'Refund' }).click();
    await page.waitForURL((u) => u.pathname.endsWith('/refund'));
    await waitText('Detail Refund');
    const qtyRefund = page.locator('table tbody input[type="number"]').first();
    await qtyRefund.fill('1');
    await qtyRefund.dispatchEvent('input');
    await page.locator('input[name="alasan_refund"]').fill('Barang rusak');
    await page.locator('select').filter({ hasText: 'Tunai' }).first().selectOption('transfer');
    await page.getByRole('button', { name: 'Refund', exact: true }).click();
    await waitText('Refund berhasil');
    await page.waitForURL((u) => /^\/penjualan\/\d+$/.test(u.pathname));
    await waitText('Riwayat Refund');
    log('Refund sebagian dengan metode transfer berhasil dan riwayat tampil');

    // 7. Kas & tutup kasir
    await goto('/tutup_kasir');
    await waitText('Tutup Kasir');
    await page.locator('input[name="nama_transaksi"]').fill('Beli plastik');
    await page.locator('input[name="nominal"]').fill('5000');
    await page.locator('input[name="catatan"]').fill('Operasional');
    await page.locator('input[type="radio"][value="keluar"]').check();
    await page.getByRole('button', { name: /Simpan Kas/ }).click();
    await waitText('Transaksi kas berhasil dicatat');
    await waitText('Beli plastik');
    log('Kasir mencatat kas keluar Rp 5.000 di sesi aktif');

    const saldoTeks = await page.locator('div.rounded-xl.bg-emerald-50').filter({ hasText: 'Saldo Akhir Sistem' }).locator('div').last().innerText();
    const saldoSistem = Number(saldoTeks.replace(/[^\d]/g, ''));
    check(saldoSistem === 124500, `Saldo akhir sistem sesuai perhitungan (Rp 124.500), aktual: ${saldoTeks}`);

    await page.locator('input[name="saldo_akhir"]').fill(String(saldoSistem));
    await page.getByText('Selisih: Rp 0').waitFor();
    await page.getByRole('button', { name: /Simpan & Tutup Kasir/ }).click();
    await waitPath('/');
    await waitText('Berhasil menutup kasir');
    await waitText('Kasir Tidak Aktif');
    log('Tutup kasir berhasil dengan selisih Rp 0');

    // 8. Laporan
    await goto('/laporan/ringkasan_penjualan');
    await waitText('Ringkasan Penjualan');
    await waitText('Rp 39.000');
    await waitText('Rp 29.500');
    log('Laporan ringkasan menampilkan total penjualan Rp 39.000 dan terima pembayaran Rp 29.500');
    await page.getByRole('button', { name: '7 Hari Terakhir' }).click();
    await waitText('Rincian per Periode');
    await page.locator('a', { hasText: 'Export CSV' }).first().waitFor();
    log('Filter preset 7 Hari Terakhir menampilkan rincian per periode + tombol Export CSV');

    await goto('/laporan/top_report');
    await waitText('Top Report');
    await page.locator('tbody tr', { hasText: 'Contoh Produk' }).waitFor();
    await waitText('3 Produk');
    log('Top report menampilkan produk terjual bersih refund (3 produk)');

    await goto('/laporan/hutang');
    await waitText('Tidak ada hutang');
    await waitText('Total Piutang Berjalan');
    log('Laporan hutang kosong setelah pelunasan');

    await goto('/laporan/tutup_kasir');
    await waitText('Riwayat Tutup Kasir');
    await page.locator('tbody tr', { hasText: 'Rp 124.500' }).waitFor();
    await page.getByRole('button', { name: 'Detail Kas' }).first().click();
    await waitText('Detail Kas Sesi');
    await waitText('Beli plastik');
    await page.getByRole('button', { name: 'Tutup' }).click();
    log('Laporan tutup kasir menampilkan sesi selesai Rp 124.500 + detail kas sesi');

    await goto('/laporan/audit');
    await waitText('Riwayat Aktivitas');
    await waitText('transaksi.refund');
    log('Halaman Audit Log menampilkan aktivitas terbaru');

    await goto('/laporan/kas_kasir');
    check(page.url().includes('/laporan/kas_kasir') || page.url() === base + '/', 'Halaman kas kasir dapat diakses');

    // 9. Produk CRUD (dengan konfirmasi hapus)
    await goto('/gudang/produk');
    await waitText('Daftar Produk');
    await page.getByRole('link', { name: /Tambah Produk/ }).click();
    await waitPath('/gudang/produk/create');
    await page.locator('input[name="nama"]').fill('Produk E2E');
    await page.locator('input[name="sku"]').fill('E2E-001');
    await page.locator('select[name="produk_kategori_id"]').selectOption({ label: 'Makanan' });
    await page.locator('input[name="stok"]').fill('7');
    await page.locator('input[name="stok_minimum"]').fill('2');
    await page.locator('input[name="harga_beli"]').fill('4000');
    await page.locator('input[name="harga_jual"]').fill('6000');
    await page.locator('input[name="satuan"]').fill('pcs');
    await page.getByRole('button', { name: /^Simpan$/ }).click();
    await waitPath('/gudang/produk');
    await waitText('Produk berhasil ditambahkan');
    const produkRow = page.locator('tbody tr', { hasText: 'Produk E2E' });
    await produkRow.waitFor();
    log('Tambah produk baru berhasil (dengan stok minimum)');

    await produkRow.getByRole('link', { name: 'Edit' }).click();
    await page.waitForURL((u) => /\/edit$/.test(u.pathname));
    await page.locator('input[name="harga_jual"]').fill('6500');
    await page.getByRole('button', { name: /^Update$/ }).click();
    await waitPath('/gudang/produk');
    await waitText('Produk berhasil diupdate');
    await page.locator('tbody tr', { hasText: 'Produk E2E' }).getByText('Rp 6.500').waitFor();
    log('Edit harga produk berhasil');

    await page.locator('tbody tr', { hasText: 'Produk E2E' }).getByRole('button', { name: 'Hapus' }).click();
    const confirmDialog = page.locator('[role="dialog"]');
    await confirmDialog.waitFor();
    await confirmDialog.getByRole('button', { name: /Ya, Hapus/ }).click();
    await waitText('Produk berhasil dihapus');
    check(await page.locator('tbody tr', { hasText: 'Produk E2E' }).count() === 0, 'Dialog konfirmasi hapus produk bekerja');
    log('Hapus produk berhasil setelah konfirmasi');

    await goto('/gudang/stok');
    await waitText('Riwayat Mutasi Stok');
    await waitText('Penjualan transaksi');
    log('Halaman Mutasi Stok menampilkan riwayat mutasi');

    await goto('/gudang/kategori');
    await waitText('Daftar Kategori Produk');
    await goto('/pelanggan');
    await waitText('Pelanggan Umum');
    await goto('/karyawan');
    await waitText('Owner');
    log('Halaman kategori, pelanggan, dan user dapat dirender');

    // 10. Profil ganti password
    await goto('/profil');
    await waitText('Ganti Password');
    await page.locator('input[name="password_lama"]').fill('password');
    await page.locator('input[name="password"]').fill('passwordbaru123');
    await page.locator('input[name="password_confirmation"]').fill('passwordbaru123');
    await page.getByRole('button', { name: /Simpan Password/ }).click();
    await waitText('Password berhasil diubah');
    log('Ganti password sendiri berhasil');

    await page.getByRole('button', { name: /Logout/ }).click();
    await waitPath('/login');
    await page.locator('input[name="username"]').fill('admin');
    await page.locator('input[name="password"]').fill('passwordbaru123');
    await page.getByRole('button', { name: /^Login$/i }).click();
    await waitPath('/');
    await waitText('Status Kasir');
    log('Login ulang dengan password baru berhasil');

    // 11. Role kasir
    await page.getByRole('button', { name: /Logout/ }).click();
    await waitPath('/login');
    await page.locator('input[name="username"]').fill('kasir');
    await page.locator('input[name="password"]').fill('password');
    await page.getByRole('button', { name: /^Login$/i }).click();
    await waitPath('/');
    await waitText('Status Kasir');
    const sidebarKasir = await page.locator('aside').innerText();
    check(!sidebarKasir.includes('Laporan') && !sidebarKasir.includes('Gudang'), 'Sidebar kasir tidak menampilkan Laporan/Gudang');
    const respLaporan = await page.request.get(base + '/laporan/ringkasan_penjualan');
    check(respLaporan.status() === 403, 'Kasir ditolak (403) saat akses laporan langsung');
    const respProduk = await page.request.get(base + '/gudang/produk');
    check(respProduk.status() === 403, 'Kasir ditolak (403) saat akses gudang langsung');
    log('Pembatasan role kasir berjalan baik');
}

let failed = false;
try {
    await run();
} catch (e) {
    failed = true;
    console.error('\n' + (e.stack || e.message));
    try {
        await page.screenshot({ path: 'tests/e2e/failure.png', fullPage: true });
        console.error('URL saat gagal:', page.url());
        const body = await page.locator('body').innerText().catch(() => '');
        console.error('Teks halaman (potongan):\n' + body.slice(0, 800));
    } catch {}
}

await browser.close();

if (consoleErrors.length) {
    console.log('\nError console/network yang terekam:');
    [...new Set(consoleErrors)].forEach((e) => console.log('  - ' + e));
} else {
    console.log('\nTidak ada error console/network (5xx) yang terekam.');
}

console.log(`\nSelesai: ${passed} langkah OK${failed ? ', ADA YANG GAGAL' : ''}`);
process.exit(failed ? 1 : 0);


