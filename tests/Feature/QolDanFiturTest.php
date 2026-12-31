<?php

namespace Tests\Feature;

use App\Models\Inventaris;
use App\Models\Kas;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\ProdukKategori;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QolDanFiturTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role = 'admin'): User
    {
        return User::create([
            'nama' => ucfirst($username),
            'alamat' => '-',
            'telepon' => '-',
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    private function bukaKasir(User $user, int $saldoAwal = 100000): Sesi
    {
        return Sesi::create([
            'user_id' => $user->id,
            'status' => 'mulai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->endOfDay(),
            'saldo_awal' => $saldoAwal,
        ]);
    }

    private function produk(int $stok = 10, int $hargaJual = 10000, int $hargaBeli = 8000): Produk
    {
        $kategori = ProdukKategori::firstOrCreate(['nama' => 'Umum'], ['urutan' => 1]);

        $produk = Produk::create([
            'produk_kategori_id' => $kategori->id,
            'nama' => 'Produk '.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'harga_beli' => $hargaBeli,
            'harga_jual' => $hargaJual,
            'satuan' => 'pcs',
        ]);

        Inventaris::create(['produk_id' => $produk->id, 'stok' => $stok]);

        return $produk;
    }

    public function test_kas_bisa_diedit_dan_dihapus_dalam_sesi_aktif(): void
    {
        $admin = $this->user('admin');
        $sesi = $this->bukaKasir($admin);

        $this->actingAs($admin)->post('/kas', [
            'nama_transaksi' => 'Beli plastik',
            'nominal' => 5000,
            'jenis' => 'keluar',
        ])->assertRedirect();

        $kas = Kas::firstOrFail();

        $this->actingAs($admin)->put('/kas/'.$kas->id, [
            'nama_transaksi' => 'Beli plastik besar',
            'nominal' => 7500,
            'jenis' => 'keluar',
            'catatan' => 'koreksi',
        ])->assertRedirect();

        $this->assertDatabaseHas('kas', [
            'id' => $kas->id,
            'nama_transaksi' => 'Beli plastik besar',
            'nominal' => 7500,
            'catatan' => 'koreksi',
        ]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'kas.update']);

        $this->actingAs($admin)->delete('/kas/'.$kas->id)->assertRedirect();
        $this->assertSoftDeleted('kas', ['id' => $kas->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'kas.hapus']);

        // Kas di luar sesi aktif tidak bisa dikoreksi
        $kasLama = Kas::create([
            'user_id' => $admin->id,
            'sesi_id' => null,
            'nama_transaksi' => 'Kas lama',
            'nominal' => 1000,
            'jenis' => 'masuk',
        ]);
        $this->actingAs($admin)->put('/kas/'.$kasLama->id, [
            'nama_transaksi' => 'x',
            'nominal' => 2,
            'jenis' => 'masuk',
        ])->assertForbidden();
    }

    public function test_diskon_persen_dan_voucher_diterapkan_di_transaksi(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);
        $produk = $this->produk(hargaJual: 10000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-DISKON', 'status' => 'proses']);

        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        // Diskon persen 10%
        $this->actingAs($admin)->post('/kasir/diskon', [
            'transaksi_id' => $transaksi->id,
            'diskon_persen' => 10,
        ])->assertRedirect();

        $transaksi->refresh();
        $this->assertSame(2000, (int) $transaksi->diskon);

        // Ganti dengan voucher nominal
        Voucher::create([
            'kode' => 'HEMAT5K',
            'tipe' => 'nominal',
            'nilai' => 5000,
            'minimal_belanja' => 10000,
            'aktif' => true,
        ]);
        $this->actingAs($admin)->post('/kasir/diskon', [
            'transaksi_id' => $transaksi->id,
            'kode_voucher' => 'hemat5k',
        ])->assertRedirect();

        $transaksi->refresh();
        $this->assertSame(5000, (int) $transaksi->diskon);
        $this->assertSame('HEMAT5K', $transaksi->kode_voucher);

        // Voucher minimal tidak terpenuhi ditolak
        Voucher::create([
            'kode' => 'MINIMAL',
            'tipe' => 'persen',
            'nilai' => 50,
            'minimal_belanja' => 50000,
            'aktif' => true,
        ]);
        $this->actingAs($admin)->post('/kasir/diskon', [
            'transaksi_id' => $transaksi->id,
            'kode_voucher' => 'minimal',
        ])->assertSessionHasErrors('kode_voucher');

        // Bayar: tagihan = 20.000 - 5.000 = 15.000
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [['metode' => 'tunai', 'nominal' => 15000]],
        ])->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertSame(15000, (int) $transaksi->bayar->harga_total);
        $this->assertSame(15000, (int) $transaksi->bayar->bayar);

        // Laporan: totalPenjualan sudah dikurangi diskon
        $today = now()->format('Y-m-d');
        $this->actingAs($admin)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0")
            ->assertOk()
            ->assertJsonPath('totalPenjualan', 15000)
            ->assertJsonPath('sumDiskon', 5000)
            ->assertJsonPath('terimaPembayaran', 15000);
    }

    public function test_split_payment_non_tunai_plus_tunai_nol_bisa_hutang(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);
        $produk = $this->produk(hargaJual: 20000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-SPLITHUTANG', 'status' => 'proses']);

        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [
                ['metode' => 'qris', 'nominal' => 12000],
                ['metode' => 'tunai', 'nominal' => 0],
            ],
        ])->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertTrue($transaksi->is_hutang);
        $this->assertSame(8000, (int) $transaksi->bayar->hutang);
        $this->assertSame(12000, (int) $transaksi->bayar->bayar);
        $this->assertSame('split', $transaksi->bayar->metode_bayar);
    }

    public function test_role_manager_bisa_laporan_tapi_tidak_ke_gudang_dan_audit(): void
    {
        $manager = $this->user('manager', 'manager');
        $this->bukaKasir($manager);

        $this->actingAs($manager)->get('/laporan/ringkasan_penjualan')->assertOk();
        $this->actingAs($manager)->get('/penjualan')->assertOk();
        $this->actingAs($manager)->get('/')->assertOk();

        $this->actingAs($manager)->get('/gudang/produk')->assertForbidden();
        $this->actingAs($manager)->get('/laporan/audit')->assertForbidden();
        $this->actingAs($manager)->get('/pengaturan')->assertForbidden();
        $this->actingAs($manager)->get('/karyawan')->assertForbidden();
        $this->actingAs($manager)->get('/voucher')->assertForbidden();

        // Membuat user manager lewat admin
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/karyawan', [
            'nama' => 'Manajer Dua',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'manager2',
            'password' => 'rahasia123',
            'role' => 'manager',
        ])->assertRedirect('/karyawan');
        $this->assertDatabaseHas('users', ['username' => 'manager2', 'role' => 'manager']);
    }

    public function test_crud_voucher_dan_validasi(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/voucher', [
            'kode' => 'promo10',
            'tipe' => 'persen',
            'nilai' => 10,
            'minimal_belanja' => 20000,
            'aktif' => true,
        ])->assertRedirect('/voucher');

        $voucher = Voucher::firstOrFail();
        $this->assertSame('PROMO10', $voucher->kode);

        // Persen > 100 ditolak
        $this->actingAs($admin)->post('/voucher', [
            'kode' => 'SALAH',
            'tipe' => 'persen',
            'nilai' => 150,
        ])->assertSessionHasErrors('nilai');

        $this->actingAs($admin)->put('/voucher/'.$voucher->id, [
            'kode' => 'PROMO10',
            'tipe' => 'nominal',
            'nilai' => 15000,
            'minimal_belanja' => 30000,
            'aktif' => true,
        ])->assertRedirect('/voucher');
        $this->assertSame('nominal', $voucher->fresh()->tipe);
        $this->assertSame(15000, (int) $voucher->fresh()->nilai);

        $this->actingAs($admin)->delete('/voucher/'.$voucher->id)->assertRedirect('/voucher');
        $this->assertSoftDeleted('vouchers', ['id' => $voucher->id]);
    }

    public function test_detail_pelanggan_dan_pencil_pelanggan(): void
    {
        $admin = $this->user('admin');
        $pelanggan = Pelanggan::create(['nama' => 'Budi', 'alamat' => 'Jl. A', 'telepon' => '0812']);

        $transaksi = Transaksi::create([
            'user_id' => $admin->id,
            'pelanggan_id' => $pelanggan->id,
            'kode' => 'TRX-PEL',
            'status' => 'selesai',
            'waktu_transaksi' => now(),
        ]);
        $transaksi->bayar()->create([
            'metode_bayar' => 'tunai',
            'harga_total' => 50000,
            'bayar' => 50000,
            'kembalian' => 0,
            'hutang' => 0,
        ]);

        $this->actingAs($admin)->get('/pelanggan/'.$pelanggan->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Pelanggan/Show')
                ->where('ringkasan.total_transaksi', 1)
                ->where('ringkasan.total_belanja', 50000));

        $this->actingAs($admin)->get('/pelanggan?q=Budi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Pelanggan/Index')->has('data.data', 1));
    }

    public function test_label_barcode_produk_bisa_dirender(): void
    {
        $admin = $this->user('admin');
        $produk = $this->produk(hargaJual: 12000);

        $this->actingAs($admin)->get('/struk/label/'.$produk->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Struk/Label')
                ->where('produk.sku', $produk->sku));
    }

    public function test_filter_metode_bayar_di_penjualan_dan_laba_di_detail(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);

        $produk = $this->produk(stok: 5, hargaJual: 10000, hargaBeli: 6000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-LABA', 'status' => 'proses']);
        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 10000]);

        $this->actingAs($admin)->get('/penjualan?metode=tunai')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Penjualan/Index')
                ->has('transaksis.data', 1)
                ->where('filters.metode', 'tunai'));

        $this->actingAs($admin)->get('/penjualan?metode=qris')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Penjualan/Index')
                ->has('transaksis.data', 0));

        $this->actingAs($admin)->get('/penjualan/'.$transaksi->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Penjualan/Show')
                ->where('bisaLihatLaba', true)
                ->where('transaksi.hpp', 6000)
                ->where('transaksi.laba', 4000));
    }
}
