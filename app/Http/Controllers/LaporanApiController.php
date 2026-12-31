<?php

namespace App\Http\Controllers;

use App\Models\Kas;
use App\Models\ProdukKategori;
use App\Models\Sesi;
use App\Services\PenjualanService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanApiController extends Controller
{
    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Ringkasan penjualan untuk rentang tanggal.
     */
    public function ringkasan(Request $request, PenjualanService $penjualan): array
    {
        $data = $request->validate([
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'rentang' => 'nullable|integer',
            'kasir_id' => 'nullable|integer|exists:users,id',
        ]);

        return $this->buildRingkasan($data, $penjualan);
    }

    private function buildRingkasan(array $data, PenjualanService $penjualan): array
    {
        $mulai = Carbon::parse($data['tanggal_awal'])->startOfDay();
        $selesai = Carbon::parse($data['tanggal_akhir'])->endOfDay();
        $rentang = (int) ($data['rentang'] ?? 0);
        $userId = ! empty($data['kasir_id']) ? (int) $data['kasir_id'] : null;

        $result = $penjualan->ringkasan($mulai, $selesai, $userId);
        $listData = [];

        if (in_array($rentang, [3, 4, 5, 6, 7, 0], true)) {
            foreach ($this->buckets($data['tanggal_awal'], $data['tanggal_akhir'], $rentang) as $bucket) {
                $r = $penjualan->ringkasan(
                    Carbon::parse($bucket['awal'])->startOfDay(),
                    Carbon::parse($bucket['akhir'])->endOfDay(),
                    $userId
                );

                $listData[] = [
                    'tanggal' => $bucket['label'],
                    'totalPenjualan' => $r['totalPenjualan'],
                    'labaKotor' => $r['labaKotor'],
                    'terimaPembayaran' => $r['terimaPembayaran'],
                    'sumRefund' => $r['sumRefund'],
                    'sumHutang' => $r['sumHutang'],
                    'sumDiskon' => $r['sumDiskon'],
                    'sumPelunasan' => $r['sumPelunasan'],
                    'rataTransaksi' => $r['rataTransaksi'],
                    'totalTransaksi' => $r['totalTransaksi'],
                    'totalProdukTerjual' => $r['totalProdukTerjual'],
                ];
            }
        }

        return [...$result, 'listData' => $listData];
    }

    /**
     * Susun bucket tanggal: 3 = 7 hari, 4-6 = per minggu, 7 = per bulan, 0 = custom.
     */
    private function buckets(string $awal, string $akhir, int $rentang): array
    {
        $start = Carbon::parse($awal);
        $end = Carbon::parse($akhir);
        $buckets = [];

        if ($rentang === 3) {
            $count = max(1, min(7, (int) $start->diffInDays($end) + 1));
            for ($i = 0; $i < $count; $i++) {
                $d = $start->copy()->addDays($i)->format('Y-m-d');
                $buckets[] = ['awal' => $d, 'akhir' => $d, 'label' => Carbon::parse($d)->format('d-m-Y')];
            }

            return $buckets;
        }

        if (in_array($rentang, [4, 5, 6], true)) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $weekEnd = $cursor->copy()->addDays(6)->min($end);
                $buckets[] = [
                    'awal' => $cursor->format('Y-m-d'),
                    'akhir' => $weekEnd->format('Y-m-d'),
                    'label' => $cursor->format('d-m-Y').' - '.$weekEnd->format('d-m-Y'),
                ];
                $cursor->addDays(7);
            }

            return $buckets;
        }

        if ($rentang === 7 || $rentang === 0 && (int) $start->diffInDays($end) > 60) {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $monthEnd = $cursor->copy()->endOfMonth()->min($end);
                $buckets[] = [
                    'awal' => $cursor->copy()->startOfMonth()->format('Y-m-d'),
                    'akhir' => $monthEnd->format('Y-m-d'),
                    'label' => self::BULAN[(int) $cursor->format('n')].' '.$cursor->format('Y'),
                ];
                $cursor->addMonth();
            }

            return $buckets;
        }

        if ($rentang === 0) {
            $selisih = (int) $start->diffInDays($end);

            if ($selisih <= 15) {
                for ($i = 0; $i <= $selisih; $i++) {
                    $d = $start->copy()->addDays($i)->format('Y-m-d');
                    $buckets[] = ['awal' => $d, 'akhir' => $d, 'label' => Carbon::parse($d)->format('d-m-Y')];
                }
            } else {
                $cursor = $start->copy();
                while ($cursor->lte($end)) {
                    $weekEnd = $cursor->copy()->addDays(6)->min($end);
                    $buckets[] = [
                        'awal' => $cursor->format('Y-m-d'),
                        'akhir' => $weekEnd->format('Y-m-d'),
                        'label' => $cursor->format('d-m-Y').' - '.$weekEnd->format('d-m-Y'),
                    ];
                    $cursor->addDays(7);
                }
            }
        }

        return $buckets;
    }

    /**
     * Top report: produk terlaris berdasarkan penjualan bersih refund.
     */
    public function topReportData(Request $request): array
    {
        $data = $request->validate([
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'kategori' => 'nullable|integer',
            'kasir_id' => 'nullable|integer|exists:users,id',
        ]);

        $mulai = $data['tanggal_awal'].' 00:00:00';
        $selesai = $data['tanggal_akhir'].' 23:59:59';
        $userId = ! empty($data['kasir_id']) ? (int) $data['kasir_id'] : null;

        $rows = DB::table('transaksi_details as d')
            ->join('transaksis as t', 't.id', '=', 'd.transaksi_id')
            ->leftJoin('produks as p', 'p.id', '=', 'd.produk_id')
            ->whereNull('d.deleted_at')
            ->whereNull('t.deleted_at')
            ->where('t.status', 'selesai')
            ->whereBetween('t.waktu_transaksi', [$mulai, $selesai])
            ->when($userId, fn ($q) => $q->where('t.user_id', $userId))
            ->when($data['kategori'] ?? null, fn ($q, $kategori) => $q->where('p.produk_kategori_id', $kategori))
            ->groupBy('d.produk_id', 'p.nama')
            ->selectRaw("
                d.produk_id,
                COALESCE(p.nama, '-') as nama_produk,
                SUM(CASE WHEN t.is_refund THEN -d.jumlah_beli ELSE d.jumlah_beli END) as produk_terjual,
                SUM(CASE WHEN t.is_refund THEN -d.harga_total ELSE d.harga_total END) as harga_total
            ")
            ->get()
            ->map(fn ($row) => [
                'nama_produk' => $row->nama_produk,
                'produk_terjual' => (int) $row->produk_terjual,
                'harga_total' => (int) $row->harga_total,
            ])
            ->filter(fn ($row) => $row['produk_terjual'] > 0)
            ->sortByDesc('produk_terjual')
            ->values();

        return [
            'items' => $rows,
            'totalProdukTerjual' => (int) $rows->sum('produk_terjual'),
            'totalHargaTotal' => (int) $rows->sum('harga_total'),
            'kategoriProduk' => ProdukKategori::orderBy('urutan')->get(['id', 'nama']),
        ];
    }

    /**
     * Daftar sesi tutup kasir dalam rentang tanggal (semua kasir, bisa difilter).
     */
    public function tutupKasirData(Request $request): array
    {
        $data = $request->validate([
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'kasir_id' => 'nullable|integer|exists:users,id',
        ]);

        $sesis = Sesi::with('user')
            ->whereBetween('created_at', [$data['tanggal_awal'].' 00:00:00', $data['tanggal_akhir'].' 23:59:59'])
            ->when(! empty($data['kasir_id']), fn ($q) => $q->where('user_id', (int) $data['kasir_id']))
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn ($s) => $s->created_at->format('Y-m-d'))
            ->map(fn ($items, $tanggal) => [
                'tanggal' => Carbon::parse($tanggal)->format('d/m/Y'),
                'items' => $items->map(fn ($s) => [
                    'id' => $s->id,
                    'kasir' => $s->user->nama ?? '-',
                    'user_id' => $s->user_id,
                    'waktu_mulai' => $s->waktu_mulai?->format('d/m/Y H:i:s'),
                    'waktu_selesai' => $s->status === 'selesai' ? $s->waktu_selesai?->format('d/m/Y H:i:s') : null,
                    'saldo_awal' => (int) $s->saldo_awal,
                    'saldo_akhir' => $s->saldo_akhir !== null ? (int) $s->saldo_akhir : null,
                    'status' => $s->status,
                ])->values(),
            ])
            ->values();

        return ['data' => $sesis];
    }

    /**
     * Detail kas untuk satu sesi (dipakai tombol "Detail Kas" di laporan tutup kasir).
     */
    public function kasSesi(Request $request, PenjualanService $penjualan): array
    {
        $data = $request->validate([
            'sesi_id' => 'required|integer|exists:sesis,id',
        ]);

        $sesi = Sesi::with('user')->findOrFail($data['sesi_id']);
        $mulai = Carbon::parse($sesi->waktu_mulai);
        $selesai = $sesi->status === 'selesai' ? Carbon::parse($sesi->waktu_selesai ?? now()) : now();
        $rekap = $penjualan->rekapSesi($sesi->user_id, $mulai, $selesai, $sesi->id);

        return [
            'sesi' => [
                'id' => $sesi->id,
                'kasir' => $sesi->user->nama ?? '-',
                'waktu_mulai' => $sesi->waktu_mulai?->format('d/m/Y H:i'),
                'waktu_selesai' => $sesi->status === 'selesai' ? $sesi->waktu_selesai?->format('d/m/Y H:i') : null,
                'saldo_awal' => (int) $sesi->saldo_awal,
                'saldo_akhir' => $sesi->saldo_akhir !== null ? (int) $sesi->saldo_akhir : null,
                'status' => $sesi->status,
            ],
            'data' => $rekap['kas']->map(fn ($k) => [
                'id' => $k->id,
                'nama_transaksi' => $k->nama_transaksi,
                'nominal' => (int) $k->nominal,
                'jenis' => $k->jenis,
                'catatan' => $k->catatan,
                'created_at' => $k->created_at?->format('d/m/Y H:i'),
            ])->values(),
            'masuk' => $rekap['kasMasuk'],
            'keluar' => $rekap['kasKeluar'],
        ];
    }

    // ---------------------------------------------------------------------
    // Export CSV
    // ---------------------------------------------------------------------

    private function csvDownload(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportRingkasan(Request $request, PenjualanService $penjualan): StreamedResponse
    {
        $data = $request->validate([
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'rentang' => 'nullable|integer',
            'kasir_id' => 'nullable|integer|exists:users,id',
        ]);

        $result = $this->buildRingkasan($data, $penjualan);
        $rows = [];

        if (! empty($result['listData'])) {
            foreach ($result['listData'] as $r) {
                $rows[] = [
                    $r['tanggal'], $r['totalPenjualan'], $r['labaKotor'], $r['terimaPembayaran'],
                    $r['sumRefund'], $r['sumHutang'], $r['sumPelunasan'], $r['sumDiskon'] ?? 0,
                    round($r['rataTransaksi'], 2), $r['totalTransaksi'], $r['totalProdukTerjual'],
                ];
            }
        } else {
            $rows[] = [
                $data['tanggal_awal'].' s/d '.$data['tanggal_akhir'], $result['totalPenjualan'], $result['labaKotor'],
                $result['terimaPembayaran'], $result['sumRefund'], $result['sumHutang'], $result['sumPelunasan'],
                $result['sumDiskon'] ?? 0, round($result['rataTransaksi'], 2), $result['totalTransaksi'], $result['totalProdukTerjual'],
            ];
        }

        return $this->csvDownload(
            'ringkasan-penjualan-'.now()->format('Ymd-His').'.csv',
            ['Periode', 'Total Penjualan', 'Laba Kotor', 'Terima Pembayaran', 'Refund', 'Hutang Baru', 'Pelunasan', 'Diskon', 'Rata-rata', 'Total Transaksi', 'Produk Terjual'],
            $rows
        );
    }

    public function exportTopReport(Request $request): StreamedResponse
    {
        $result = $this->topReportData($request);
        $rows = [];
        foreach ($result['items'] as $i => $item) {
            $rows[] = [$i + 1, $item['nama_produk'], $item['produk_terjual'], $item['harga_total']];
        }

        return $this->csvDownload(
            'top-report-'.now()->format('Ymd-His').'.csv',
            ['No', 'Nama Produk', 'Produk Terjual', 'Harga Total'],
            $rows
        );
    }

    public function exportHutang(PenjualanService $penjualan): StreamedResponse
    {
        $rows = [];
        foreach ($penjualan->hutangPerPelanggan() as $group) {
            foreach ($group['items'] as $item) {
                $rows[] = [
                    $group['nama'], $group['telepon'] ?? '-', $item['kode'], $item['tanggal'], $item['umur_hari'],
                    $item['total_beli'], $item['total_hutang'], $item['dibayar'], $item['hutang'],
                ];
            }
        }

        return $this->csvDownload(
            'laporan-hutang-'.now()->format('Ymd-His').'.csv',
            ['Nama Pembeli', 'Telepon', 'Kode', 'Tanggal', 'Umur (hari)', 'Total Beli', 'Total Hutang', 'Dibayar', 'Sisa Hutang'],
            $rows
        );
    }

    public function exportTutupKasir(Request $request): StreamedResponse
    {
        $result = $this->tutupKasirData($request);
        $rows = [];
        foreach ($result['data'] as $day) {
            foreach ($day['items'] as $item) {
                $rows[] = [
                    $day['tanggal'], $item['kasir'], $item['waktu_mulai'], $item['waktu_selesai'] ?? '-',
                    $item['saldo_awal'], $item['saldo_akhir'] ?? '-', $item['status'],
                ];
            }
        }

        return $this->csvDownload(
            'tutup-kasir-'.now()->format('Ymd-His').'.csv',
            ['Tanggal', 'Kasir', 'Waktu Mulai', 'Waktu Selesai', 'Saldo Awal', 'Saldo Akhir', 'Status'],
            $rows
        );
    }
}
