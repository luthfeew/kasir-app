<?php

namespace App\Support;

use App\Models\PembayaranHutang;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Services\PenjualanService;
use Illuminate\Support\Carbon;

class Struk
{
    public static function meta(): array
    {
        return [
            'header' => config('printing.header_lines', ['Toko SiMas']),
            'footer' => config('printing.footer_lines', []),
            'paper_width' => (int) config('printing.paper_width', 58),
            'line_length' => (int) config('printing.line_character_length', 32),
        ];
    }

    private static function money(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    /**
     * Struk penjualan / refund.
     */
    public static function transaksi(int $transaksiId): array
    {
        $transaksi = Transaksi::with(['user', 'pelanggan', 'transaksi_detail.produk', 'bayar'])
            ->findOrFail($transaksiId);
        $bayar = $transaksi->bayar;

        $entries = $bayar?->pembayaran ?: [['metode' => $bayar->metode_bayar ?? 'tunai', 'nominal' => (int) ($bayar->bayar ?? 0)]];
        $methods = array_map(fn ($e) => [
            'label' => match ($e['metode'] ?? 'tunai') {
                'qris' => 'QRIS',
                'transfer' => 'Transfer',
                default => 'Tunai',
            },
            'nominal' => (int) ($e['nominal'] ?? 0),
        ], $entries);

        return [
            'type' => $transaksi->is_refund ? 'refund' : 'penjualan',
            'kode' => $transaksi->kode,
            'waktu' => Carbon::parse($transaksi->waktu_transaksi ?? now())->format('d-m-Y H:i'),
            'kasir' => $transaksi->user->nama ?? '-',
            'pelanggan' => $transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? null,
            'alasan' => $transaksi->alasan_refund,
            'items' => $transaksi->transaksi_detail->map(fn ($d) => [
                'nama' => $d->produk->nama ?? '-',
                'jumlah' => (int) $d->jumlah_beli,
                'harga_satuan' => (int) $d->harga_satuan,
                'harga_total' => (int) $d->harga_total,
            ])->values()->all(),
            'jumlah_item' => $transaksi->transaksi_detail->count(),
            'subtotal' => (int) $transaksi->transaksi_detail->sum('harga_total'),
            'diskon' => (int) ($transaksi->diskon ?? 0),
            'kode_voucher' => $transaksi->kode_voucher,
            'total_tagihan' => (int) ($bayar->harga_total ?? 0),
            'metode' => $bayar->metode_bayar ?? 'tunai',
            'pembayaran' => $methods,
            'kembalian' => (int) ($bayar->kembalian ?? 0),
            'hutang' => (int) ($bayar->hutang ?? 0),
            'is_refund' => (bool) $transaksi->is_refund,
            'meta' => self::meta(),
        ];
    }

    /**
     * Bukti pelunasan hutang.
     */
    public static function pelunasan(int $pembayaranId): array
    {
        $pembayaran = PembayaranHutang::with(['transaksi.pelanggan', 'transaksi.bayar', 'transaksi.pembayaranHutang', 'user'])
            ->findOrFail($pembayaranId);
        $transaksi = $pembayaran->transaksi;

        return [
            'kode' => $transaksi->kode,
            'tanggal' => Carbon::parse($pembayaran->created_at)->format('d-m-Y H:i'),
            'kasir' => $pembayaran->user->nama ?? '-',
            'pelanggan' => $transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? '-',
            'total_belanja' => (int) ($transaksi->bayar?->harga_total ?? 0),
            'total_hutang' => $transaksi->totalHutang(),
            'dibayar' => (int) $pembayaran->nominal,
            'sisa_hutang' => $transaksi->sisaHutang(),
            'catatan' => $pembayaran->catatan,
            'meta' => self::meta(),
        ];
    }

    /**
     * Laporan tutup kasir.
     */
    public static function tutupKasir(int $sesiId): array
    {
        $service = app(PenjualanService::class);
        $sesi = Sesi::with('user')->findOrFail($sesiId);

        $waktuMulai = Carbon::parse($sesi->waktu_mulai);
        $waktuSelesai = Carbon::parse($sesi->status === 'selesai' ? ($sesi->waktu_selesai ?? now()) : now());

        $rekap = $service->rekapSesi($sesi->user_id, $waktuMulai, $waktuSelesai, $sesi->id);
        $data = $service->ringkasan($waktuMulai, $waktuSelesai, $sesi->user_id);

        $kasMasuk = $rekap['kasMasuk'];
        $kasKeluar = $rekap['kasKeluar'];
        $saldoAkhir = $data['terimaPembayaran'] + $kasMasuk - $kasKeluar + (int) $sesi->saldo_awal;

        return [
            'kasir' => $sesi->user->nama ?? '-',
            'waktu_buka' => $waktuMulai->format('d-m-Y H:i'),
            'waktu_tutup' => $waktuSelesai->format('d-m-Y H:i'),
            'modal_awal' => (int) $sesi->saldo_awal,
            'total_penjualan' => (int) $data['totalPenjualan'],
            'terima_pembayaran' => (int) $data['terimaPembayaran'],
            'kas_masuk' => $kasMasuk,
            'kas_keluar' => $kasKeluar,
            'hutang' => (int) $data['sumHutang'],
            'pelunasan' => (int) $data['sumPelunasan'],
            'refund' => (int) $data['sumRefund'],
            'saldo_akhir' => $saldoAkhir,
            'total_transaksi' => (int) $data['totalTransaksi'],
            'total_transaksi_hutang' => (int) $data['totalTransaksiHutang'],
            'tunai_sistem' => $saldoAkhir,
            'tunai_aktual' => (int) ($sesi->saldo_akhir ?? 0),
            'selisih' => abs($saldoAkhir - (int) ($sesi->saldo_akhir ?? 0)),
            'meta' => self::meta(),
        ];
    }

    public static function rupiah(int $value): string
    {
        return 'Rp '.self::money($value);
    }

    public static function angka(int $value): string
    {
        return self::money($value);
    }
}
