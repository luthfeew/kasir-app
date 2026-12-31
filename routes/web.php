<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanApiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProdukKategoriController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StrukController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.auth');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('dashboard');

    // Profil & ganti password
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    // Halaman struk/label untuk browser print
    Route::get('/struk/transaksi/{id}', [StrukController::class, 'transaksi'])->name('struk.transaksi');
    Route::get('/struk/pelunasan/{id}', [StrukController::class, 'pelunasan'])->name('struk.pelunasan');
    Route::get('/struk/tutup-kasir/{id}', [StrukController::class, 'tutupKasir'])->name('struk.tutup_kasir');
    Route::get('/struk/label/{id}', [StrukController::class, 'label'])->name('struk.label');

    // Buka / tutup kasir (per user)
    Route::get('/buka_kasir', [HomeController::class, 'bukaKasir'])->name('buka_kasir');
    Route::post('/buka_kasir', [HomeController::class, 'bukaKasirStore'])->name('buka_kasir.store');
    Route::get('/tutup_kasir', [HomeController::class, 'tutupKasir'])->name('tutup_kasir');
    Route::post('/tutup_kasir', [HomeController::class, 'tutupKasirStore'])->name('tutup_kasir.store');

    // Kasir (butuh sesi kasir aktif)
    Route::middleware('sesi')->group(function () {
        Route::get('/kasir/produk', [KasirController::class, 'searchProduk'])->name('kasir.produk');
        Route::get('/kasir/hutang/{id}', [KasirController::class, 'bayarHutangForm'])->name('kasir.hutang');
        Route::post('/kasir/hutang/{id}/bayar', [KasirController::class, 'bayarHutangStore'])->name('kasir.hutang.bayar');
        Route::post('/kasir/item', [KasirController::class, 'tambahItem'])->name('kasir.item');
        Route::delete('/kasir/item/{produkId}', [KasirController::class, 'hapusItem'])->name('kasir.item.hapus');
        Route::post('/kasir/pembeli', [KasirController::class, 'updatePembeli'])->name('kasir.pembeli');
        Route::post('/kasir/pelanggan-baru', [KasirController::class, 'quickPelanggan'])->name('kasir.pelanggan.baru');
        Route::post('/kasir/diskon', [KasirController::class, 'applyDiskon'])->name('kasir.diskon');
        Route::post('/kasir/bayar/{id?}', [KasirController::class, 'bayar'])->name('kasir.bayar');
        Route::post('/kasir/simpan/{id?}', [KasirController::class, 'simpan'])->name('kasir.simpan');
        Route::post('/kasir/hapus/{id?}', [KasirController::class, 'hapus'])->name('kasir.hapus');
        Route::post('/kas', [KasController::class, 'store'])->name('kas.store');
        Route::put('/kas/{id}', [KasController::class, 'update'])->name('kas.update');
        Route::delete('/kas/{id}', [KasController::class, 'destroy'])->name('kas.destroy');
        Route::get('/kasir/{id?}', [KasirController::class, 'index'])->name('kasir');
    });

    // Penjualan & refund (per user; admin & manager boleh semua)
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/export', [PenjualanController::class, 'export'])->name('penjualan.export');
    Route::get('/penjualan/{id}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::get('/penjualan/{id}/refund', [PenjualanController::class, 'refund'])->name('penjualan.refund');
    Route::post('/penjualan/{id}/refund', [PenjualanController::class, 'refundStore'])->name('penjualan.refund.store');
    Route::post('/penjualan/{id}/cetak', [PenjualanController::class, 'cetak'])->name('penjualan.cetak');

    // Laporan (admin & manager)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/laporan/ringkasan_penjualan', [LaporanController::class, 'ringkasanPenjualan'])->name('laporan.ringkasan_penjualan');
        Route::get('/laporan/top_report', [LaporanController::class, 'topReport'])->name('laporan.top_report');
        Route::get('/laporan/tutup_kasir', [LaporanController::class, 'tutupKasir'])->name('laporan.tutup_kasir');
        Route::get('/laporan/kas_kasir', [LaporanController::class, 'kasKasir'])->name('laporan.kas_kasir');
        Route::get('/laporan/hutang', [LaporanController::class, 'hutang'])->name('laporan.hutang');
        Route::get('/laporan/kas_kasir/create', [LaporanController::class, 'kasKasirCreate'])->name('laporan.kas_kasir.create');
        Route::post('/laporan/kas_kasir/create', [LaporanController::class, 'kasKasirStore'])->name('laporan.kas_kasir.store');

        Route::get('/laporan/api/ringkasan', [LaporanApiController::class, 'ringkasan'])->name('laporan.api.ringkasan');
        Route::get('/laporan/api/top-report', [LaporanApiController::class, 'topReportData'])->name('laporan.api.top_report');
        Route::get('/laporan/api/tutup-kasir', [LaporanApiController::class, 'tutupKasirData'])->name('laporan.api.tutup_kasir');
        Route::get('/laporan/api/kas-sesi', [LaporanApiController::class, 'kasSesi'])->name('laporan.api.kas_sesi');

        Route::get('/laporan/export/ringkasan', [LaporanApiController::class, 'exportRingkasan'])->name('laporan.export.ringkasan');
        Route::get('/laporan/export/top-report', [LaporanApiController::class, 'exportTopReport'])->name('laporan.export.top_report');
        Route::get('/laporan/export/hutang', [LaporanApiController::class, 'exportHutang'])->name('laporan.export.hutang');
        Route::get('/laporan/export/tutup-kasir', [LaporanApiController::class, 'exportTutupKasir'])->name('laporan.export.tutup_kasir');
    });

    // Master data, pengaturan & audit (admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::post('/pengaturan/test-print', [PengaturanController::class, 'testPrint'])->name('pengaturan.test_print');

        Route::get('/laporan/audit', [LaporanController::class, 'audit'])->name('laporan.audit');

        Route::get('/gudang/stok', [StokController::class, 'index'])->name('stok.index');
        Route::post('/gudang/stok/opname', [StokController::class, 'opname'])->name('stok.opname');

        Route::resource('gudang/kategori', ProdukKategoriController::class)->except('show');
        Route::resource('gudang/produk', ProdukController::class)->except('show');
        Route::resource('voucher', VoucherController::class)->except('show');
        Route::resource('karyawan', KaryawanController::class)->except('show');
        Route::resource('pelanggan', PelangganController::class);
    });
});
