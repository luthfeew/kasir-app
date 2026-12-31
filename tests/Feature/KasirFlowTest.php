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
use Tests\TestCase;

class KasirFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::create([
            'nama' => 'Admin',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }

    private function kasir(string $username = 'kasir'): User
    {
        return User::create([
            'nama' => 'Kasir',
            'alamat' => '-',
            'telepon' => '-',
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => 'kasir',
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

        Inventaris::create([
            'produk_id' => $produk->id,
            'stok' => $stok,
        ]);

        return $produk;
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

    private function transaksiProses(User $user, string $kode): Transaksi
    {
        return Transaksi::create([
            'user_id' => $user->id,
            'kode' => $kode,
            'status' => 'proses',
        ]);
    }

    public function test_kasir_tidak_bisa_akses_halaman_admin(): void
    {
        $kasir = $this->kasir();

        $this->actingAs($kasir)->get('/karyawan')->assertForbidden();
        $this->actingAs($kasir)->get('/laporan/ringkasan_penjualan')->assertForbidden();
        $this->actingAs($kasir)->get('/gudang/produk')->assertForbidden();
    }

    public function test_kasir_tidak_bisa_bayar_transaksi_milik_user_lain(): void
    {
        $kasir = $this->kasir();
        $admin = $this->admin();
        $this->bukaKasir($kasir);

        $transaksiAdmin = Transaksi::create([
            'user_id' => $admin->id,
            'kode' => 'TRX-ADMIN',
            'status' => 'pending',
        ]);

        $this->actingAs($kasir)
            ->post('/kasir/bayar/'.$transaksiAdmin->id, ['bayar' => 50000])
            ->assertNotFound();
    }

    public function test_alur_kasir_tambah_item_bayar_dan_hitung_laporan(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 10, hargaJual: 10000, hargaBeli: 8000);

        $this->actingAs($user)->get('/kasir')->assertOk();

        $transaksi = Transaksi::where('user_id', $user->id)->where('status', 'proses')->firstOrFail();

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ])->assertRedirect();

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'set',
            'jumlah' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('transaksi_details', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'jumlah_beli' => 3,
            'harga_total' => 30000,
        ]);

        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 50000])
            ->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertSame('selesai', $transaksi->status);
        $this->assertTrue($transaksi->is_lunas);
        $this->assertFalse($transaksi->is_hutang);
        $this->assertTrue($transaksi->is_counted);

        $bayar = Bayar::where('transaksi_id', $transaksi->id)->firstOrFail();
        $this->assertSame(30000, (int) $bayar->harga_total);
        $this->assertSame(20000, (int) $bayar->kembalian);
        $this->assertSame(0, (int) $bayar->hutang);

        // Stok berkurang 3
        $this->assertSame(7, (int) Inventaris::where('produk_id', $produk->id)->sum('stok'));

        // Laporan
        $response = $this->actingAs($user)->getJson('/laporan/api/ringkasan?tanggal_awal='.now()->format('Y-m-d').'&tanggal_akhir='.now()->format('Y-m-d').'&rentang=0');
        $response->assertOk();
        $response->assertJsonPath('totalPenjualan', 30000);
        $response->assertJsonPath('labaKotor', 6000);
        $response->assertJsonPath('terimaPembayaran', 30000);
        $response->assertJsonPath('totalTransaksi', 1);
    }

    public function test_pencarian_produk_kasir_dan_stok_tersedia(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 5, hargaJual: 12000);

        $transaksi = $this->transaksiProses($user, 'TRX-SEARCH');

        $response = $this->actingAs($user)->getJson('/kasir/produk?q='.urlencode($produk->nama).'&transaksi_id='.$transaksi->id);
        $response->assertOk()->assertJsonPath('produk.0.id', $produk->id)->assertJsonPath('produk.0.stok', 5);
    }

    public function test_bayar_kurang_mencatat_hutang_dan_pelunasan_bertahap(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 10, hargaJual: 10000);

        $transaksi = $this->transaksiProses($user, 'TRX-HUTANG');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        // Bayar 5000 dari tagihan 20000 -> hutang 15000
        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 5000])
            ->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertTrue($transaksi->is_hutang);
        $this->assertFalse($transaksi->is_lunas);
        $this->assertSame(15000, $transaksi->totalHutang());
        $this->assertSame(15000, $transaksi->sisaHutang());

        // Halaman pelunasan hutang
        $this->actingAs($user)->get('/kasir/hutang/'.$transaksi->id)->assertOk();

        // Nominal melebihi sisa hutang ditolak
        $this->actingAs($user)->post('/kasir/hutang/'.$transaksi->id.'/bayar', ['nominal' => 20000])
            ->assertSessionHasErrors('nominal');
        $this->assertSame(0, $transaksi->pembayaranHutang()->count());

        // Bayar sebagian 5000
        $this->actingAs($user)->post('/kasir/hutang/'.$transaksi->id.'/bayar', ['nominal' => 5000])
            ->assertRedirect('/kasir');
        $transaksi->refresh();
        $this->assertFalse($transaksi->is_lunas);
        $this->assertSame(10000, $transaksi->sisaHutang());
        $this->assertSame(15000, $transaksi->totalHutang());
        $this->assertSame(1, $transaksi->pembayaranHutang()->count());

        // Bayar sisa 10000
        $this->actingAs($user)->post('/kasir/hutang/'.$transaksi->id.'/bayar', ['nominal' => 10000])
            ->assertRedirect('/kasir');
        $transaksi->refresh();
        $this->assertTrue($transaksi->is_lunas);
        $this->assertSame(0, $transaksi->sisaHutang());
        $this->assertSame(15000, $transaksi->totalDibayar());
        $this->assertSame(0, Transaksi::where('parent_id', $transaksi->id)->count());

        // Laporan hari ini
        $today = now()->format('Y-m-d');
        $response = $this->actingAs($user)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0");
        $response->assertOk()
            ->assertJsonPath('totalPenjualan', 20000)
            ->assertJsonPath('sumHutang', 15000)
            ->assertJsonPath('sumPelunasan', 15000)
            ->assertJsonPath('terimaPembayaran', 20000);
    }

    public function test_laporan_historis_tidak_berubah_setelah_pelunasan(): void
    {
        Carbon::setTestNow('2026-12-30 10:00:00');
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 10, hargaJual: 10000);
        $transaksi = $this->transaksiProses($user, 'TRX-LINTAS');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 5000]);

        // Hari berikutnya lunasi hutang 15000
        Carbon::setTestNow('2026-12-31 09:00:00');
        $this->actingAs($user)->post('/kasir/hutang/'.$transaksi->id.'/bayar', ['nominal' => 15000])
            ->assertRedirect('/kasir');

        // Laporan tanggal 30 tidak berubah
        $res30 = $this->actingAs($user)->getJson('/laporan/api/ringkasan?tanggal_awal=2026-12-30&tanggal_akhir=2026-12-30&rentang=0');
        $res30->assertOk()
            ->assertJsonPath('totalPenjualan', 20000)
            ->assertJsonPath('sumHutang', 15000)
            ->assertJsonPath('sumPelunasan', 0)
            ->assertJsonPath('terimaPembayaran', 5000);

        // Laporan tanggal 31 mencatat pelunasan
        $res31 = $this->actingAs($user)->getJson('/laporan/api/ringkasan?tanggal_awal=2026-12-31&tanggal_akhir=2026-12-31&rentang=0');
        $res31->assertOk()
            ->assertJsonPath('totalPenjualan', 0)
            ->assertJsonPath('sumPelunasan', 15000)
            ->assertJsonPath('terimaPembayaran', 15000);
    }

    public function test_stok_direservasi_untuk_transaksi_aktif_lain(): void
    {
        $user1 = $this->kasir('kasir1');
        $user2 = $this->kasir('kasir2');
        $this->bukaKasir($user1);
        $this->bukaKasir($user2);
        $produk = $this->produk(stok: 2, hargaJual: 10000);

        $trx1 = $this->transaksiProses($user1, 'TRX-R1');
        $trx2 = $this->transaksiProses($user2, 'TRX-R2');

        $this->actingAs($user1)->post('/kasir/item', [
            'transaksi_id' => $trx1->id,
            'produk_id' => $produk->id,
            'aksi' => 'set',
            'jumlah' => 2,
        ])->assertRedirect();

        // User2 tidak bisa mengambil stok yang sudah direservasi transaksi aktif user1
        $this->actingAs($user2)->post('/kasir/item', [
            'transaksi_id' => $trx2->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ])->assertSessionHasErrors('produk');
        $this->assertDatabaseMissing('transaksi_details', ['transaksi_id' => $trx2->id]);

        // Pencarian produk untuk user2 menampilkan stok tersedia 0 (disembunyikan)
        $res = $this->actingAs($user2)->getJson('/kasir/produk?q='.urlencode($produk->nama).'&transaksi_id='.$trx2->id);
        $res->assertOk()->assertJsonCount(0, 'produk');
    }

    public function test_transaksi_dibatalkan_dengan_alasan_tanpa_menghapus_riwayat(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 5, hargaJual: 10000);
        $transaksi = $this->transaksiProses($user, 'TRX-BATAL');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        // Tanpa alasan ditolak
        $this->actingAs($user)->post('/kasir/hapus/'.$transaksi->id, [])
            ->assertSessionHasErrors('alasan_batal');

        $this->actingAs($user)->post('/kasir/hapus/'.$transaksi->id, [
            'alasan_batal' => 'Pembeli membatalkan pesanan',
        ])->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertSame('batal', $transaksi->status);
        $this->assertSame('Pembeli membatalkan pesanan', $transaksi->alasan_batal);
        $this->assertDatabaseHas('transaksis', ['id' => $transaksi->id, 'status' => 'batal']);

        // Laporan tidak menghitung transaksi batal
        $today = now()->format('Y-m-d');
        $this->actingAs($user)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0")
            ->assertOk()->assertJsonPath('totalPenjualan', 0);
    }

    public function test_refund_sebagian_mengembalikan_stok_dan_menghitung_laporan(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 10, hargaJual: 10000, hargaBeli: 8000);

        $transaksi = $this->transaksiProses($user, 'TRX-REFUND');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'set',
            'jumlah' => 4,
        ]);

        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 40000]);

        $detail = TransaksiDetail::where('transaksi_id', $transaksi->id)->firstOrFail();

        $this->actingAs($user)->get('/penjualan/'.$transaksi->id.'/refund')->assertOk();

        $this->actingAs($user)->post('/penjualan/'.$transaksi->id.'/refund', [
            'alasan_refund' => 'Rusak',
            'items' => [
                ['detail_id' => $detail->id, 'jumlah' => 1],
            ],
        ])->assertRedirect('/penjualan/'.$transaksi->id);

        $detail->refresh();
        $this->assertSame(1, (int) $detail->jumlah_refund);

        $refund = Transaksi::where('is_refund', true)->firstOrFail();
        $this->assertSame('RFN', substr($refund->kode, 0, 3));
        $this->assertTrue($refund->is_counted);

        // Stok akhir: 10 - 4 + 1 = 7
        $this->assertSame(7, (int) Inventaris::where('produk_id', $produk->id)->sum('stok'));

        $today = now()->format('Y-m-d');
        $response = $this->actingAs($user)->getJson("/laporan/api/ringkasan?tanggal_awal={$today}&tanggal_akhir={$today}&rentang=0");
        $response->assertOk();
        $response->assertJsonPath('totalPenjualan', 40000);
        $response->assertJsonPath('sumRefund', 10000);
        $response->assertJsonPath('terimaPembayaran', 30000);
        $response->assertJsonPath('totalProdukTerjual', 3);

        // Top report sudah dikurangi refund
        $top = $this->actingAs($user)->getJson("/laporan/api/top-report?tanggal_awal={$today}&tanggal_akhir={$today}");
        $top->assertOk();
        $top->assertJsonPath('totalProdukTerjual', 3);
        $top->assertJsonPath('totalHargaTotal', 30000);
    }

    public function test_item_melebihi_stok_ditolak(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 2, hargaJual: 10000);
        $transaksi = $this->transaksiProses($user, 'TRX-STOK');

        $this->actingAs($user)->postJson('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'set',
            'jumlah' => 5,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('transaksi_details', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
        ]);
    }

    public function test_produk_soft_deleted_nama_dan_sku_bisa_dipakai_lagi(): void
    {
        $admin = $this->admin();
        $this->bukaKasir($admin);
        $produk = $this->produk(stok: 5, hargaJual: 10000);
        $kategori = ProdukKategori::first();

        // Buat transaksi yang memakai produk agar destroy melakukan soft delete
        $transaksi = $this->transaksiProses($admin, 'TRX-DEL');
        $this->actingAs($admin)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 10000]);

        $this->actingAs($admin)->delete('/gudang/produk/'.$produk->id)->assertRedirect('/gudang/produk');
        $this->assertSoftDeleted('produks', ['id' => $produk->id]);

        // Nama & SKU yang sama bisa dipakai produk baru
        $this->actingAs($admin)->post('/gudang/produk', [
            'nama' => $produk->nama,
            'sku' => $produk->sku,
            'stok' => 3,
            'harga_beli' => 5000,
            'harga_jual' => 8000,
            'satuan' => 'pcs',
            'produk_kategori_id' => $kategori->id,
        ])->assertRedirect('/gudang/produk');

        $this->assertDatabaseHas('produks', ['nama' => $produk->nama, 'sku' => $produk->sku, 'deleted_at' => null]);
    }

    public function test_pembayaran_non_tunai_harus_sesuai_tagihan(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 5, hargaJual: 10000);
        $transaksi = $this->transaksiProses($user, 'TRX-QRIS');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);

        // Nominal tidak sesuai tagihan ditolak
        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, [
            'bayar' => 5000,
            'metode_bayar' => 'qris',
        ])->assertSessionHasErrors('bayar');

        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, [
            'bayar' => 10000,
            'metode_bayar' => 'qris',
        ])->assertRedirect('/kasir');

        $transaksi->refresh();
        $this->assertSame('selesai', $transaksi->status);
        $this->assertSame('qris', $transaksi->bayar->metode_bayar);
        $this->assertSame(0, (int) $transaksi->bayar->kembalian);
    }

    public function test_refund_ditolak_untuk_hutang_belum_lunas(): void
    {
        $user = $this->admin();
        $this->bukaKasir($user);
        $produk = $this->produk(stok: 5, hargaJual: 10000);
        $transaksi = $this->transaksiProses($user, 'TRX-HUT-REFUND');

        $this->actingAs($user)->post('/kasir/item', [
            'transaksi_id' => $transaksi->id,
            'produk_id' => $produk->id,
            'aksi' => 'tambah',
        ]);
        $this->actingAs($user)->post('/kasir/bayar/'.$transaksi->id, ['bayar' => 4000]);

        $detail = TransaksiDetail::where('transaksi_id', $transaksi->id)->firstOrFail();

        $this->actingAs($user)->get('/penjualan/'.$transaksi->id.'/refund')
            ->assertRedirect('/penjualan/'.$transaksi->id);

        $this->actingAs($user)->post('/penjualan/'.$transaksi->id.'/refund', [
            'alasan_refund' => 'Rusak',
            'items' => [['detail_id' => $detail->id, 'jumlah' => 1]],
        ])->assertForbidden();

        $this->assertSame(0, (int) $detail->fresh()->jumlah_refund);
    }

    public function test_kasir_bisa_catat_kas_dan_tutup_kasir(): void
    {
        $user = $this->kasir();
        $sesi = $this->bukaKasir($user, 50000);

        $this->actingAs($user)->post('/kas', [
            'nama_transaksi' => 'Beli plastik',
            'nominal' => 10000,
            'jenis' => 'keluar',
            'catatan' => 'Operasional',
        ])->assertRedirect();

        $kas = Kas::where('user_id', $user->id)->firstOrFail();
        $this->assertSame($sesi->id, $kas->sesi_id);
        $this->assertSame(10000, $kas->nominal);

        // Halaman tutup kasir menampilkan data
        $this->actingAs($user)->get('/tutup_kasir')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('TutupKasir')
                ->where('kasMasuk', 50000)
                ->where('kasKeluar', 10000)
                ->where('saldoAkhir', 40000));

        $this->actingAs($user)->post('/tutup_kasir', ['saldo_akhir' => 40000])
            ->assertRedirect('/');

        $sesi->refresh();
        $this->assertSame('selesai', $sesi->status);
        $this->assertSame(40000, (int) $sesi->saldo_akhir);
    }

    public function test_user_bisa_mengubah_password_sendiri(): void
    {
        $user = $this->kasir();

        $this->actingAs($user)->put('/profil/password', [
            'password_lama' => 'salah',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHasErrors('password_lama');

        $this->actingAs($user)->put('/profil/password', [
            'password_lama' => 'password',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
    }
}
