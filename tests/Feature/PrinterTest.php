<?php

namespace Tests\Feature;

use App\Models\Bayar;
use App\Models\PembayaranHutang;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrinterTest extends TestCase
{
    use RefreshDatabase;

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

    private function buatTransaksi(User $user, string $kode): Transaksi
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
            'jumlah_beli' => 2,
            'harga_satuan' => 10000,
            'harga_total' => 20000,
        ]);

        Bayar::create([
            'transaksi_id' => $transaksi->id,
            'metode_bayar' => 'qris',
            'harga_total' => 20000,
            'bayar' => 20000,
            'kembalian' => 0,
            'hutang' => 0,
        ]);

        return $transaksi;
    }

    public function test_default_driver_browser_dan_test_print(): void
    {
        config(['printing.driver' => 'browser']);

        $this->artisan('printer:test')
            ->expectsOutputToContain('Driver browser aktif')
            ->assertSuccessful();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/pengaturan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Pengaturan')
                ->where('printer.driver', 'browser'));

        $this->actingAs($admin)->post('/pengaturan/test-print', ['message' => 'Halo'])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_driver_escpos_gagal_menghubungi_printer_mengembalikan_error_jelas(): void
    {
        config([
            'printing.driver' => 'escpos',
            'printing.connection' => 'network',
            'printing.host' => '127.0.0.1',
            'printing.port' => 1, // port tertutup -> koneksi gagal cepat
        ]);

        $this->artisan('printer:test')->assertFailed();

        $admin = $this->admin();
        $this->actingAs($admin)->post('/pengaturan/test-print')
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_driver_disabled_tidak_mencetak_dan_tidak_error(): void
    {
        config(['printing.driver' => 'disabled']);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/')->assertOk();

        $this->artisan('printer:test')->assertFailed();
    }

    public function test_halaman_struk_penjualan_pelunasan_dan_tutup_kasir_bisa_dirender(): void
    {
        config(['printing.driver' => 'browser']);

        $admin = $this->admin();
        $transaksi = $this->buatTransaksi($admin, 'TRX-STRUK');

        $this->actingAs($admin)->get('/struk/transaksi/'.$transaksi->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Struk/Transaksi')
                ->where('struk.kode', 'TRX-STRUK')
                ->where('struk.total_tagihan', 20000)
                ->where('struk.pembayaran.0.label', 'QRIS'));

        $pembayaran = PembayaranHutang::create([
            'transaksi_id' => $transaksi->id,
            'user_id' => $admin->id,
            'nominal' => 5000,
        ]);

        $this->actingAs($admin)->get('/struk/pelunasan/'.$pembayaran->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Struk/Pelunasan')
                ->where('struk.dibayar', 5000));

        $sesi = Sesi::create([
            'user_id' => $admin->id,
            'status' => 'selesai',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
            'saldo_awal' => 100000,
            'saldo_akhir' => 120000,
        ]);

        $this->actingAs($admin)->get('/struk/tutup-kasir/'.$sesi->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Struk/TutupKasir')
                ->where('struk.kasir', 'Admin'));
    }

    public function test_transaksi_user_lain_tidak_bisa_dibuka_lewat_url_struk(): void
    {
        config(['printing.driver' => 'browser']);

        $admin = $this->admin();
        $kasir = User::create([
            'nama' => 'Kasir',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'kasir',
            'password' => Hash::make('password'),
            'role' => 'kasir',
        ]);

        $transaksi = $this->buatTransaksi($admin, 'TRX-ADMIN');

        $this->actingAs($kasir)->get('/struk/transaksi/'.$transaksi->id)->assertNotFound();
    }

    public function test_bayar_menyimpan_data_print_untuk_auto_open_struk(): void
    {
        config(['printing.driver' => 'browser']);

        $admin = $this->admin();
        Sesi::create([
            'user_id' => $admin->id,
            'status' => 'mulai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->endOfDay(),
            'saldo_awal' => 50000,
        ]);

        $transaksi = Transaksi::create(['user_id' => $admin->id, 'kode' => 'TRX-BAYAR', 'status' => 'proses']);
        TransaksiDetail::create([
            'transaksi_id' => $transaksi->id,
            'produk_id' => null,
            'jumlah_beli' => 1,
            'harga_satuan' => 15000,
            'harga_total' => 15000,
        ]);

        $response = $this->actingAs($admin)->post('/kasir/bayar/'.$transaksi->id, [
            'pembayaran' => [['metode' => 'tunai', 'nominal' => 15000]],
        ]);

        $response->assertRedirect('/kasir');
        $response->assertSessionHas('print', fn ($print) => $print['mode'] === 'browser' && $print['type'] === 'penjualan' && $print['id'] === $transaksi->id);
    }
}

// placeholder
