<?php

namespace Tests\Feature;

use App\Models\Kas;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\ProdukKategori;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        Sesi::create([
            'user_id' => $this->admin->id,
            'status' => 'mulai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->endOfDay(),
            'saldo_awal' => 50000,
        ]);

        $kategori = ProdukKategori::create(['nama' => 'Umum', 'urutan' => 1]);
        Pelanggan::create(['nama' => 'Budi', 'alamat' => 'Jl. A', 'telepon' => '0812']);

        $produk = Produk::create([
            'produk_kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'sku' => 'KOPI-1',
            'harga_beli' => 5000,
            'harga_jual' => 8000,
            'satuan' => 'pcs',
        ]);
        $produk->inventaris()->create(['stok' => 10]);

        Kas::create([
            'user_id' => $this->admin->id,
            'nama_transaksi' => 'Tambah modal',
            'nominal' => 20000,
            'jenis' => 'masuk',
        ]);

        Transaksi::create([
            'user_id' => $this->admin->id,
            'kode' => 'TRX-1',
            'status' => 'pending',
        ]);
    }

    public function test_semua_halaman_utama_dapat_dirender(): void
    {
        $urls = [
            '/',
            '/profil',
            '/kasir',
            '/penjualan',
            '/buka_kasir',
            '/tutup_kasir',
            '/gudang/produk',
            '/gudang/produk/create',
            '/gudang/kategori',
            '/gudang/kategori/create',
            '/gudang/stok',
            '/laporan/audit',
            '/pengaturan',
            '/voucher',
            '/voucher/create',
            '/pelanggan/create',
            '/pelanggan',
            '/pelanggan/create',
            '/karyawan',
            '/karyawan/create',
            '/laporan/ringkasan_penjualan',
            '/laporan/top_report',
            '/laporan/tutup_kasir',
            '/laporan/kas_kasir',
            '/laporan/hutang',
            '/laporan/kas_kasir/create',
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_endpoint_laporan_mengembalikan_data(): void
    {
        $today = now()->format('Y-m-d');

        $this->actingAs($this->admin)
            ->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0")
            ->assertOk()
            ->assertJsonPath('totalPenjualan', 0);

        $this->actingAs($this->admin)
            ->getJson("/laporan/api/top-report?tanggal_awal={$today}&tanggal_akhir={$today}")
            ->assertOk()
            ->assertJsonPath('totalProdukTerjual', 0);

        $this->actingAs($this->admin)
            ->getJson("/laporan/api/tutup-kasir?tanggal_awal={$today}&tanggal_akhir={$today}")
            ->assertOk();
    }
}
