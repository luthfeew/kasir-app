<?php

namespace Tests\Feature;

use App\Models\Bayar;
use App\Models\Inventaris;
use App\Models\Kas;
use App\Models\Produk;
use App\Models\ProdukKategori;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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

    private function produk(int $stok = 10, int $hargaJual = 15000, int $hargaBeli = 10000): Produk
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

    private function buatPenjualanSelesai(User $user, int $total, string $kode): Transaksi
    {
        $transaksi = Transaksi::create([
            'user_id' => $user->id,
            'kode' => $kode,
            'status' => 'selesai',
            'waktu_transaksi' => now(),
        ]);

        TransaksiDetail::create([
            'transaksi_id' => $transaksi->id,
            'produk_id' => null,
            'jumlah_beli' => 1,
            'harga_satuan' => $total,
            'harga_total' => $total,
        ]);

        Bayar::create([
            'transaksi_id' => $transaksi->id,
            'metode_bayar' => 'tunai',
            'harga_total' => $total,
            'bayar' => $total,
            'kembalian' => 0,
            'hutang' => 0,
        ]);

        return $transaksi;
    }

    public function test_pembayaran_split_tunai_dan_qris(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);
        $produk = $this->produk(hargaJual: 15000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-SPLIT', 'status' => 'proses']);

        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [
                ['metode' => 'qris', 'nominal' => 5000],
                ['metode' => 'tunai', 'nominal' => 12000],
            ],
        ])->assertRedirect('/kasir');

        $transaksi->refresh();
        $bayar = $transaksi->bayar;

        $this->assertSame('selesai', $transaksi->status);
        $this->assertTrue($transaksi->is_lunas);
        $this->assertSame('split', $bayar->metode_bayar);
        $this->assertSame(17000, (int) $bayar->bayar);
        $this->assertSame(2000, (int) $bayar->kembalian);
        $this->assertSame(0, (int) $bayar->hutang);
        $this->assertCount(2, $bayar->pembayaran);
    }

    public function test_pembayaran_split_validasi_non_tunai(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);
        $produk = $this->produk(hargaJual: 15000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-SPLIT2', 'status' => 'proses']);

        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        // Non-tunai melebihi tagihan ditolak
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [['metode' => 'qris', 'nominal' => 20000]],
        ])->assertSessionHasErrors('bayar');

        // Non-tunai sebagian tanpa tunai ditolak
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [['metode' => 'qris', 'nominal' => 5000]],
        ])->assertSessionHasErrors('bayar');

        $this->assertSame('proses', $transaksi->fresh()->status);
    }

    public function test_kasir_bisa_menambah_pelanggan_cepat(): void
    {
        $kasir = $this->user('kasir', 'kasir');
        $this->bukaKasir($kasir);

        $response = $this->actingAs($kasir)->post('/kasir/pelanggan-baru', [
            'nama' => 'Ibu Sari',
            'alamat' => 'Jl. Melati 3',
            'telepon' => '08123456789',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('pelanggan_baru_id');
        $this->assertDatabaseHas('pelanggans', [
            'nama' => 'Ibu Sari',
            'telepon' => '08123456789',
        ]);
    }

    public function test_audit_log_dan_mutasi_stok_tercatat(): void
    {
        $admin = $this->user('admin');
        $kategori = ProdukKategori::create(['nama' => 'Makanan', 'urutan' => 1]);

        // Tambah produk
        $this->actingAs($admin)->post('/gudang/produk', [
            'nama' => 'Keripik Audit',
            'sku' => 'AUD-001',
            'stok' => 10,
            'harga_beli' => 5000,
            'harga_jual' => 8000,
            'satuan' => 'pcs',
            'produk_kategori_id' => $kategori->id,
        ])->assertRedirect('/gudang/produk');

        $produk = Produk::where('sku', 'AUD-001')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'produk.tambah']);

        // Update harga & stok lewat edit produk
        $this->actingAs($admin)->put('/gudang/produk/'.$produk->id, [
            'nama' => 'Keripik Audit',
            'sku' => 'AUD-001',
            'stok' => 7,
            'stok_minimum' => 3,
            'harga_beli' => 5000,
            'harga_jual' => 9000,
            'satuan' => 'pcs',
            'produk_kategori_id' => $kategori->id,
        ])->assertRedirect('/gudang/produk');

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'produk.update']);
        $this->assertDatabaseHas('inventaris', [
            'produk_id' => $produk->id,
            'stok' => -3,
            'user_id' => $admin->id,
        ]);
        $this->assertSame(7, (int) Inventaris::where('produk_id', $produk->id)->sum('stok'));

        // Stock opname
        $this->actingAs($admin)->post('/gudang/stok/opname', [
            'produk_id' => $produk->id,
            'stok_baru' => 5,
            'alasan' => 'Hitung fisik gudang',
        ])->assertRedirect();

        $this->assertSame(5, (int) Inventaris::where('produk_id', $produk->id)->sum('stok'));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'stok.opname']);
        $this->assertTrue(
            Inventaris::where('produk_id', $produk->id)->where('alasan', 'like', 'Stock opname:%')->exists()
        );

        // Hapus produk
        $this->actingAs($admin)->delete('/gudang/produk/'.$produk->id)->assertRedirect('/gudang/produk');
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'produk.hapus']);
    }

    public function test_admin_melihat_semua_penjualan_dan_filter_kasir(): void
    {
        $admin = $this->user('admin');
        $kasir1 = $this->user('kasir1', 'kasir');
        $kasir2 = $this->user('kasir2', 'kasir');

        $this->buatPenjualanSelesai($kasir1, 10000, 'TRX-K1');
        $this->buatPenjualanSelesai($kasir2, 20000, 'TRX-K2');

        // Admin lihat semua
        $this->actingAs($admin)->get('/penjualan')->assertInertia(
            fn (Assert $page) => $page->component('Penjualan/Index')->has('transaksis.data', 2)
        );

        // Filter kasir2 -> hanya 1 transaksi
        $this->actingAs($admin)->get('/penjualan?kasir_id='.$kasir2->id)->assertInertia(
            fn (Assert $page) => $page->component('Penjualan/Index')
                ->has('transaksis.data', 1)
                ->where('transaksis.data.0.kasir', 'Kasir2')
        );

        // Filter kata kunci
        $this->actingAs($admin)->get('/penjualan?q=TRX-K1')->assertInertia(
            fn (Assert $page) => $page->has('transaksis.data', 1)
        );

        // Kasir hanya lihat miliknya sendiri
        $this->actingAs($kasir1)->get('/penjualan')->assertInertia(
            fn (Assert $page) => $page->has('transaksis.data', 1)->where('transaksis.data.0.kasir', 'Kasir1')
        );

        // Admin bisa buka detail transaksi kasir lain
        $trxKasir2 = Transaksi::where('kode', 'TRX-K2')->firstOrFail();
        $this->actingAs($admin)->get('/penjualan/'.$trxKasir2->id)->assertOk();

        // Export CSV penjualan
        $response = $this->actingAs($admin)->get('/penjualan/export?kasir_id='.$kasir2->id);
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_refund_dengan_metode_dan_riwayat_refund(): void
    {
        $admin = $this->user('admin');
        $this->bukaKasir($admin);
        $produk = $this->produk(hargaJual: 10000, hargaBeli: 8000);
        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-RF', 'status' => 'proses']);

        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'set',
            'jumlah' => 2,
        ]);
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 20000]);

        $detail = TransaksiDetail::where('transaksi_id', $transaksi->id)->firstOrFail();

        $this->actingAs($admin)->post('/penjualan/'.$transaksi->id.'/refund', [
            'alasan_refund' => 'Rusak',
            'metode_refund' => 'transfer',
            'items' => [['detail_id' => $detail->id, 'jumlah' => 1]],
        ])->assertRedirect('/penjualan/'.$transaksi->id);

        $refund = Transaksi::where('is_refund', true)->firstOrFail();
        $this->assertSame($admin->id, $refund->user_id);
        $this->assertSame('transfer', $refund->bayar->metode_bayar);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'transaksi.refund']);

        $this->actingAs($admin)->get('/penjualan/'.$transaksi->id)->assertInertia(
            fn (Assert $page) => $page->component('Penjualan/Show')
                ->has('refunds', 1)
                ->where('refunds.0.metode', 'transfer')
                ->where('refunds.0.alasan', 'Rusak')
        );
    }

    public function test_laporan_filter_kasir_kas_sesi_dan_export_csv(): void
    {
        Carbon::setTestNow('2026-12-31 10:00:00');
        $admin = $this->user('admin');
        $kasir1 = $this->user('kasir1', 'kasir');
        $kasir2 = $this->user('kasir2', 'kasir');
        $this->buatPenjualanSelesai($kasir1, 10000, 'TRX-REP1');
        $this->buatPenjualanSelesai($kasir2, 20000, 'TRX-REP2');

        $sesi = $this->bukaKasir($admin, 100000);
        Kas::create([
            'user_id' => $admin->id,
            'sesi_id' => $sesi->id,
            'nama_transaksi' => 'Kas masuk',
            'nominal' => 50000,
            'jenis' => 'masuk',
        ]);

        $today = now()->format('Y-m-d');

        // Ringkasan semua kasir vs filter kasir
        $this->actingAs($admin)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0")
            ->assertOk()->assertJsonPath('totalPenjualan', 30000);

        $this->actingAs($admin)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0&kasir_id={$kasir1->id}")
            ->assertOk()->assertJsonPath('totalPenjualan', 10000);

        // Top report filter kasir
        $this->actingAs($admin)->getJson("/laporan/api/top-report?tanggal_awal={$today}&tanggal_akhir={$today}&kasir_id={$kasir2->id}")
            ->assertOk()->assertJsonPath('totalHargaTotal', 20000);

        // Detail kas per sesi
        $this->actingAs($admin)->getJson('/laporan/api/kas-sesi?sesi_id='.$sesi->id)
            ->assertOk()
            ->assertJsonPath('sesi.id', $sesi->id)
            ->assertJsonPath('masuk', 50000)
            ->assertJsonCount(1, 'data');

        // Tutup kasir data semua kasir
        $this->actingAs($admin)->getJson("/laporan/api/tutup-kasir?tanggal_awal={$today}&tanggal_akhir={$today}")
            ->assertOk()
            ->assertJsonPath('data.0.items.0.kasir', 'Admin');

        // Export CSV
        foreach ([
            "/laporan/export/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0",
            "/laporan/export/top-report?tanggal_awal={$today}&tanggal_akhir={$today}",
            '/laporan/export/hutang',
            "/laporan/export/tutup-kasir?tanggal_awal={$today}&tanggal_akhir={$today}",
        ] as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk();
            $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        }
    }
}
