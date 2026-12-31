<?php

namespace App\Http\Controllers;

use App\Models\PembayaranHutang;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Services\PenjualanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class PrintController extends Controller
{
    public static function lineLength(): int
    {
        return (int) config('printing.line_character_length', 32);
    }

    /**
     * Siapkan printer sesuai driver. Hasil selalu array:
     * ['ok' => bool, 'mode' => 'disabled|browser|escpos', 'message' => string, 'printer' => ?Printer]
     */
    private static function resolvePrinter(): array
    {
        $driver = (string) config('printing.driver', 'browser');

        if ($driver === 'disabled') {
            return ['ok' => true, 'mode' => 'disabled', 'message' => 'Printer dinonaktifkan.', 'printer' => null];
        }

        if ($driver !== 'escpos') {
            return ['ok' => true, 'mode' => 'browser', 'message' => 'Mode cetak browser (halaman struk).', 'printer' => null];
        }

        try {
            $connection = (string) config('printing.connection', 'windows');

            $connector = $connection === 'network'
                ? new NetworkPrintConnector((string) config('printing.host', '127.0.0.1'), (int) config('printing.port', 9100))
                : new WindowsPrintConnector((string) config('printing.printer_name', 'test'));

            return ['ok' => true, 'mode' => 'escpos', 'message' => '', 'printer' => new Printer($connector)];
        } catch (\Throwable $e) {
            Log::warning('Printer tidak dapat dihubungi: '.$e->getMessage());

            return [
                'ok' => false,
                'mode' => 'escpos',
                'message' => self::shortError($e),
                'printer' => null,
            ];
        }
    }

    private static function shortError(\Throwable $e): string
    {
        $message = trim($e->getMessage());

        return $message !== '' ? Str::limit($message, 160) : 'Printer tidak dapat dihubungi.';
    }

    private static function closeQuietly(?Printer $printer): void
    {
        if (! $printer) {
            return;
        }

        try {
            $printer->close();
        } catch (\Throwable $e) {
            Log::warning('Gagal menutup koneksi printer: '.$e->getMessage());
        }
    }

    private static function printHeader(Printer $printer): void
    {
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
        $lines = config('printing.header_lines', ['Toko SiMas']);

        if (! empty($lines[0])) {
            $printer->text($lines[0]."\n");
        }

        $printer->selectPrintMode();

        foreach (array_slice($lines, 1) as $line) {
            $printer->text($line."\n");
        }

        $printer->feed();
    }

    private static function printFooter(Printer $printer): void
    {
        $printer->setJustification(Printer::JUSTIFY_CENTER);

        foreach ((array) config('printing.footer_lines', []) as $line) {
            $printer->text($line."\n");
        }

        $printer->feed();

        if (config('printing.cut', true)) {
            $printer->cut();
        }
    }

    public static function printPesanan(int $transaksiId): array
    {
        $res = self::resolvePrinter();
        if (! $res['ok'] || $res['mode'] !== 'escpos') {
            return $res;
        }

        $printer = $res['printer'];

        try {
            $transaksi = Transaksi::with(['user', 'transaksi_detail.produk', 'bayar'])->findOrFail($transaksiId);
            $bayar = $transaksi->bayar;

            self::printHeader($printer);

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text($transaksi->is_refund ? "STRUK REFUND\n" : "STRUK PEMBAYARAN\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(self::doubleLine());
            $printer->text(self::dualColumnText('No Nota', ': '.Str::padRight($transaksi->kode, 16)));
            $printer->text(self::dualColumnText('Waktu', ': '.Str::padRight(Carbon::parse($transaksi->waktu_transaksi ?? now())->format('d-m-Y H:i'), 16)));
            $printer->text(self::dualColumnText('Kasir', ': '.Str::padRight($transaksi->user->nama ?? '-', 16)));

            if ($transaksi->is_refund && $transaksi->alasan_refund) {
                $printer->text(self::dualColumnText('Alasan', ': '.Str::padRight(Str::limit($transaksi->alasan_refund, 14), 16)));
            }

            $printer->text(self::line());
            foreach ($transaksi->transaksi_detail as $detail) {
                $printer->text(self::dualColumnText(
                    $detail->jumlah_beli.' '.($detail->produk->nama ?? '-'),
                    number_format((int) $detail->harga_total, 0, ',', '.')
                ));
            }

            $printer->text(self::line());
            $printer->text(self::dualColumnText(
                'Subtotal '.$transaksi->transaksi_detail->count().' Produk',
                number_format((int) $transaksi->transaksi_detail->sum('harga_total'), 0, ',', '.')
            ));
            if (! $transaksi->is_refund && (int) ($transaksi->diskon ?? 0) > 0) {
                $printer->text(self::dualColumnText(
                    'Diskon'.($transaksi->kode_voucher ? ' ('.$transaksi->kode_voucher.')' : ''),
                    '-'.number_format((int) $transaksi->diskon, 0, ',', '.')
                ));
            }
            $printer->text(self::dualColumnText(
                $transaksi->is_refund ? 'Total Refund' : 'Total Tagihan',
                number_format((int) ($bayar->harga_total ?? 0), 0, ',', '.')
            ));

            if (! $transaksi->is_refund) {
                $printer->text(self::line());
                $entries = $bayar?->pembayaran ?: [['metode' => $bayar->metode_bayar ?? 'tunai', 'nominal' => (int) ($bayar->bayar ?? 0)]];
                foreach ($entries as $entry) {
                    $label = match ($entry['metode'] ?? 'tunai') {
                        'qris' => 'QRIS',
                        'transfer' => 'Transfer',
                        default => 'Tunai',
                    };
                    $printer->text(self::dualColumnText($label, number_format((int) ($entry['nominal'] ?? 0), 0, ',', '.')));
                }

                if (($bayar->hutang ?? 0) > 0) {
                    $printer->text(self::dualColumnText('Hutang', number_format((int) $bayar->hutang, 0, ',', '.')));
                } else {
                    $printer->text(self::dualColumnText('Kembalian', number_format((int) ($bayar->kembalian ?? 0), 0, ',', '.')));
                }
            }

            $printer->text(self::line());
            self::printFooter($printer);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencetak struk: '.$e->getMessage());

            return ['ok' => false, 'mode' => 'escpos', 'message' => self::shortError($e), 'printer' => null];
        } finally {
            self::closeQuietly($printer);
        }

        return ['ok' => true, 'mode' => 'escpos', 'message' => 'Struk dikirim ke printer.', 'printer' => null];
    }

    public static function printPelunasan(int $pembayaranId): array
    {
        $res = self::resolvePrinter();
        if (! $res['ok'] || $res['mode'] !== 'escpos') {
            return $res;
        }

        $printer = $res['printer'];

        try {
            $pembayaran = PembayaranHutang::with(['transaksi.pelanggan', 'transaksi.bayar', 'transaksi.pembayaranHutang', 'user'])
                ->findOrFail($pembayaranId);
            $transaksi = $pembayaran->transaksi;

            self::printHeader($printer);

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("BUKTI PEMBAYARAN HUTANG\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(self::dualColumnText('No Nota', ': '.Str::padRight($transaksi->kode, 16)));
            $printer->text(self::dualColumnText('Tanggal', ': '.Str::padRight(Carbon::parse($pembayaran->created_at)->format('d-m-Y H:i'), 16)));
            $printer->text(self::dualColumnText('Kasir', ': '.Str::padRight($pembayaran->user->nama ?? '-', 16)));
            $printer->text(self::dualColumnText('Pelanggan', ': '.Str::padRight($transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? '-', 16)));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Total Belanja', number_format((int) ($transaksi->bayar->harga_total ?? 0), 0, ',', '.')));
            $printer->text(self::dualColumnText('Total Hutang', number_format($transaksi->totalHutang(), 0, ',', '.')));
            $printer->text(self::dualColumnText('Dibayar', number_format((int) $pembayaran->nominal, 0, ',', '.')));
            $printer->text(self::dualColumnText('Sisa Hutang', number_format($transaksi->sisaHutang(), 0, ',', '.')));

            if ($pembayaran->catatan) {
                $printer->text(self::dualColumnText('Catatan', ': '.Str::padRight(Str::limit($pembayaran->catatan, 14), 16)));
            }

            $printer->text(self::line());
            self::printFooter($printer);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencetak bukti pelunasan: '.$e->getMessage());

            return ['ok' => false, 'mode' => 'escpos', 'message' => self::shortError($e), 'printer' => null];
        } finally {
            self::closeQuietly($printer);
        }

        return ['ok' => true, 'mode' => 'escpos', 'message' => 'Bukti pelunasan dikirim ke printer.', 'printer' => null];
    }

    public static function printTutupKasir(int $sesiId): array
    {
        $res = self::resolvePrinter();
        if (! $res['ok'] || $res['mode'] !== 'escpos') {
            return $res;
        }

        $printer = $res['printer'];

        try {
            $service = app(PenjualanService::class);
            $sesi = Sesi::with('user')->findOrFail($sesiId);
            $waktuMulai = Carbon::parse($sesi->waktu_mulai);
            $waktuSelesai = Carbon::parse($sesi->status === 'selesai' ? ($sesi->waktu_selesai ?? now()) : now());

            $rekap = $service->rekapSesi($sesi->user_id, $waktuMulai, $waktuSelesai, $sesi->id);
            $data = $service->ringkasan($waktuMulai, $waktuSelesai, $sesi->user_id);

            $kasMasuk = $rekap['kasMasuk'];
            $kasKeluar = $rekap['kasKeluar'];
            $saldoAkhir = $data['terimaPembayaran'] + $kasMasuk - $kasKeluar + (int) $sesi->saldo_awal;

            self::printHeader($printer);

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("LAPORAN TUTUP KASIR\n");
            $printer->text("TRANSAKSI PENJUALAN\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(self::doubleLine());
            $printer->text(self::dualColumnText('Kasir', ': '.Str::padRight($sesi->user->nama ?? '-', 16)));
            $printer->text(self::dualColumnText('Waktu Buka', ': '.Str::padRight(Carbon::parse($sesi->waktu_mulai)->format('d-m-Y H:i'), 16)));
            $printer->text(self::dualColumnText('Waktu Tutup', ': '.Str::padRight($waktuSelesai->format('d-m-Y H:i'), 16)));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Modal Awal', number_format((int) $sesi->saldo_awal, 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Total Penjualan', number_format((int) $data['totalPenjualan'], 0, ',', '.')));
            $printer->text(self::dualColumnText('Terima Pembayaran', number_format((int) $data['terimaPembayaran'], 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Kas Masuk', number_format($kasMasuk, 0, ',', '.')));
            $printer->text(self::dualColumnText('Kas Keluar', number_format($kasKeluar, 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Hutang', number_format((int) $data['sumHutang'], 0, ',', '.')));
            $printer->text(self::dualColumnText('Pelunasan Hutang', number_format((int) $data['sumPelunasan'], 0, ',', '.')));
            $printer->text(self::dualColumnText('Refund', number_format((int) $data['sumRefund'], 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Saldo Akhir', number_format($saldoAkhir, 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Total Transaksi', number_format((int) $data['totalTransaksi'], 0, ',', '.')));
            $printer->text(self::dualColumnText('Total Transaksi Hutang', number_format((int) $data['totalTransaksiHutang'], 0, ',', '.')));
            $printer->text(self::line());
            $printer->text(self::dualColumnText('Total Tunai Sistem', number_format($saldoAkhir, 0, ',', '.')));
            $printer->text(self::dualColumnText('Total Tunai Aktual', number_format((int) ($sesi->saldo_akhir ?? 0), 0, ',', '.')));
            $printer->text(self::dualColumnText('Selisih', number_format(abs($saldoAkhir - (int) ($sesi->saldo_akhir ?? 0)), 0, ',', '.')));
            $printer->text(self::doubleLine());
            self::printFooter($printer);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencetak tutup kasir: '.$e->getMessage());

            return ['ok' => false, 'mode' => 'escpos', 'message' => self::shortError($e), 'printer' => null];
        } finally {
            self::closeQuietly($printer);
        }

        return ['ok' => true, 'mode' => 'escpos', 'message' => 'Laporan tutup kasir dikirim ke printer.', 'printer' => null];
    }

    /**
     * Tes koneksi/cetak printer (dipakai command artisan printer:test & tombol admin).
     */
    public static function testPrint(?string $message = null): array
    {
        $res = self::resolvePrinter();

        if ($res['mode'] === 'disabled') {
            return ['ok' => false, 'mode' => 'disabled', 'message' => 'Driver printer sedang disabled. Set PRINT_DRIVER=browser atau escpos.'];
        }

        if ($res['mode'] === 'browser') {
            return [
                'ok' => true,
                'mode' => 'browser',
                'message' => 'Driver browser aktif: struk dicetak lewat halaman struk & dialog print browser.',
            ];
        }

        if (! $res['ok']) {
            return $res;
        }

        $printer = $res['printer'];

        try {
            self::printHeader($printer);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("TES CETAK BERHASIL\n");
            $printer->text(Carbon::now()->format('d-m-Y H:i:s')."\n");
            $printer->text(($message ?: 'Printer siap digunakan')."\n");
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(self::line());
            self::printFooter($printer);
        } catch (\Throwable $e) {
            Log::warning('Test print gagal: '.$e->getMessage());

            return ['ok' => false, 'mode' => 'escpos', 'message' => self::shortError($e)];
        } finally {
            self::closeQuietly($printer);
        }

        return ['ok' => true, 'mode' => 'escpos', 'message' => 'Tes cetak berhasil dikirim ke printer.'];
    }

    public static function dualColumnText(string $left, string $right): string
    {
        $width = self::lineLength();
        $left = Str::limit($left, 22, '');
        $remaining = $width - (mb_strwidth($left) + mb_strwidth($right));

        if ($remaining <= 0) {
            $remaining = 1;
        }

        return $left.str_repeat(' ', $remaining).$right."\n";
    }

    public static function doubleLine(): string
    {
        return str_repeat('=', self::lineLength())."\n";
    }

    public static function line(): string
    {
        return str_repeat('-', self::lineLength())."\n";
    }
}
