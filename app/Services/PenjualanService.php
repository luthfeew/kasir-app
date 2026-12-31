<?php

namespace App\Services;

use App\Models\Kas;
use App\Models\PembayaranHutang;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PenjualanService
{
    /**
     * Ringkasan penjualan & arus kas untuk suatu rentang waktu (opsional per user).
     *
     * Definisi:
     * - totalPenjualan   : omzet penjualan (detail transaksi non-refund)
     * - sumRefund        : nilai barang yang direfund pada rentang tsb
     * - sumHutang        : hutang baru yang timbul dari penjualan pada rentang tsb
     * - sumPelunasan     : pembayaran hutang yang diterima pada rentang tsb
     * - terimaPembayaran : kas masuk bersih = uang diterima dari penjualan
     *                      + pelunasan hutang - refund
     * - labaKotor        : totalPenjualan - HPP bersih - refund
     */
    public function ringkasan(Carbon $mulai, Carbon $selesai, ?int $userId = null): array
    {
        $query = Transaksi::with(['transaksi_detail.produk', 'bayar'])
            ->where('status', 'selesai')
            ->whereBetween('waktu_transaksi', [$mulai, $selesai]);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $transaksiAll = $query->get();
        $penjualan = $transaksiAll->where('is_refund', false);
        $refund = $transaksiAll->where('is_refund', true);

        $subtotalPenjualan = (int) $penjualan->sum(
            fn ($t) => $t->transaksi_detail->sum('harga_total')
        );

        $sumDiskon = (int) $penjualan->sum(fn ($t) => (int) ($t->diskon ?? 0));
        $totalPenjualan = $subtotalPenjualan - $sumDiskon;

        $sumRefund = (int) $refund->sum(
            fn ($t) => $t->transaksi_detail->sum('harga_total')
        );

        $hpp = (int) $penjualan->sum(
            fn ($t) => $t->transaksi_detail->sum(
                fn ($d) => ((int) optional($d->produk)->harga_beli) * $d->jumlah_beli
            )
        );

        $hppRefund = (int) $refund->sum(
            fn ($t) => $t->transaksi_detail->sum(
                fn ($d) => ((int) optional($d->produk)->harga_beli) * $d->jumlah_beli
            )
        );

        $sumHutang = (int) $penjualan
            ->where('is_hutang', true)
            ->sum(fn ($t) => (int) ($t->bayar->hutang ?? 0));

        $kasDariPenjualan = (int) $penjualan->sum(
            fn ($t) => $t->bayar ? ((int) $t->bayar->bayar - (int) $t->bayar->kembalian) : 0
        );

        $kasRefund = (int) $refund->sum(
            fn ($t) => $t->bayar ? ((int) $t->bayar->bayar - (int) $t->bayar->kembalian) : 0
        );

        $pelunasanQuery = PembayaranHutang::whereBetween('created_at', [$mulai, $selesai]);
        if ($userId !== null) {
            $pelunasanQuery->where('user_id', $userId);
        }
        $sumPelunasan = (int) $pelunasanQuery->sum('nominal');

        $labaKotor = $totalPenjualan - ($hpp - $hppRefund) - $sumRefund;
        $terimaPembayaran = $kasDariPenjualan + $sumPelunasan - $kasRefund;

        $totalTransaksi = $penjualan->count();
        $totalTransaksiHutang = $penjualan->where('is_hutang', true)->count();
        $rataTransaksi = $totalTransaksi === 0 ? 0 : $totalPenjualan / $totalTransaksi;

        $totalProdukTerjual = (int) $penjualan->sum(
            fn ($t) => $t->transaksi_detail->sum('jumlah_beli')
        ) - (int) $refund->sum(
            fn ($t) => $t->transaksi_detail->sum('jumlah_beli')
        );

        return [
            'totalPenjualan' => $totalPenjualan,
            'labaKotor' => (int) $labaKotor,
            'terimaPembayaran' => (int) $terimaPembayaran,
            'sumRefund' => $sumRefund,
            'sumHutang' => $sumHutang,
            'sumDiskon' => $sumDiskon,
            'sumPelunasan' => $sumPelunasan,
            'rataTransaksi' => $rataTransaksi,
            'totalTransaksi' => $totalTransaksi,
            'totalTransaksiHutang' => $totalTransaksiHutang,
            'totalProdukTerjual' => $totalProdukTerjual,
        ];
    }

    /**
     * Daftar hutang aktif per pelanggan beserta umur piutang.
     */
    public function hutangPerPelanggan(): Collection
    {
        return Transaksi::with(['pelanggan', 'bayar', 'pembayaranHutang'])
            ->where('is_hutang', true)
            ->where('is_lunas', false)
            ->latest('created_at')
            ->get()
            ->groupBy(function ($item) {
                return $item->pelanggan_id ? 'pelanggan:'.$item->pelanggan_id : 'nama:'.($item->nama_pembeli ?: '-');
            })
            ->map(function ($items) {
                $first = $items->first();
                $nama = $first->pelanggan->nama ?? $first->nama_pembeli ?? '-';

                return [
                    'nama' => $nama,
                    'telepon' => $first->pelanggan->telepon ?? null,
                    'items' => $items->map(fn ($t) => [
                        'id' => $t->id,
                        'kode' => $t->kode,
                        'tanggal' => $t->created_at?->format('d/m/Y'),
                        'umur_hari' => (int) $t->created_at?->diffInDays(now()),
                        'total_beli' => (int) ($t->bayar->harga_total ?? 0),
                        'total_hutang' => $t->totalHutang(),
                        'dibayar' => $t->totalDibayar(),
                        'hutang' => $t->sisaHutang(),
                    ])->filter(fn ($t) => $t['hutang'] > 0)->values(),
                    'total_hutang' => (int) $items->sum(fn ($t) => $t->sisaHutang()),
                ];
            })
            ->filter(fn ($group) => $group['items']->isNotEmpty() && $group['total_hutang'] > 0)
            ->sortBy('nama')
            ->values();
    }

    /**
     * Rekap kas kasir untuk satu sesi milik user.
     */
    public function rekapSesi(int $userId, Carbon $mulai, Carbon $selesai, ?int $sesiId = null): array
    {
        $query = Kas::where('user_id', $userId);

        if ($sesiId) {
            $query->where(function ($q) use ($sesiId, $mulai, $selesai) {
                $q->where('sesi_id', $sesiId)
                    ->orWhere(fn ($q2) => $q2->whereNull('sesi_id')->whereBetween('created_at', [$mulai, $selesai]));
            });
        } else {
            $query->whereBetween('created_at', [$mulai, $selesai]);
        }

        $kas = $query->orderBy('created_at')->get();

        $kasMasuk = (int) $kas->where('jenis', 'masuk')->sum('nominal');
        $kasKeluar = (int) $kas->where('jenis', 'keluar')->sum('nominal');

        return [
            'kasMasuk' => $kasMasuk,
            'kasKeluar' => $kasKeluar,
            'kas' => $kas,
        ];
    }
}
