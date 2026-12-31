<?php

namespace App\Http\Controllers;

use App\Models\Bayar;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenjualanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $transaksis = $this->queryTransaksi($filters)
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'nama' => $t->pelanggan->nama ?? $t->nama_pembeli ?? '-',
                'kasir' => $t->user->nama ?? '-',
                'total' => (int) ($t->bayar->harga_total ?? $t->transaksi_detail->sum('harga_total')),
                'waktu' => $t->waktu_transaksi?->format('d/m/Y H:i') ?? $t->created_at?->format('d/m/Y H:i') ?? '-',
                'status' => $t->status,
                'is_hutang' => (bool) $t->is_hutang,
                'is_lunas' => (bool) $t->is_lunas,
                'is_refund' => (bool) $t->is_refund,
                'alasan_batal' => $t->alasan_batal,
            ]);

        return Inertia::render('Penjualan/Index', [
            'transaksis' => $transaksis,
            'filters' => $filters,
            'kasirList' => $this->isAdmin() ? User::orderBy('nama')->get(['id', 'nama']) : [],
            'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $rows = $this->queryTransaksi($filters)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Waktu', 'Kasir', 'Pelanggan', 'Status', 'Hutang', 'Lunas', 'Refund', 'Total', 'Metode', 'Alasan Batal'], ';');
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->kode,
                    $t->waktu_transaksi?->format('Y-m-d H:i') ?? '',
                    $t->user->nama ?? '-',
                    $t->pelanggan->nama ?? $t->nama_pembeli ?? '-',
                    $t->status,
                    $t->is_hutang ? 'Ya' : 'Tidak',
                    $t->is_lunas ? 'Ya' : 'Tidak',
                    $t->is_refund ? 'Ya' : 'Tidak',
                    (int) ($t->bayar->harga_total ?? $t->transaksi_detail->sum('harga_total')),
                    $t->bayar->metode_bayar ?? '-',
                    $t->alasan_batal ?? '',
                ], ';');
            }
            fclose($out);
        }, 'penjualan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function isAdmin(): bool
    {
        return in_array(Auth::user()?->role, ['admin', 'manager'], true);
    }

    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'kasir_id' => $this->isAdmin() ? (string) $request->query('kasir_id', '') : '',
            'metode' => (string) $request->query('metode', ''),
        ];
    }

    private function queryTransaksi(array $filters): Builder
    {
        return Transaksi::with(['user', 'pelanggan', 'bayar', 'transaksi_detail'])
            ->when(! $this->isAdmin(), fn ($q) => $q->where('user_id', Auth::id()))
            ->where('status', '!=', 'proses')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereLike('kode', $term, caseSensitive: false)
                        ->orWhereLike('nama_pembeli', $term, caseSensitive: false)
                        ->orWhereHas('pelanggan', fn ($p) => $p->whereLike('nama', $term, caseSensitive: false));
                });
            })
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['kasir_id'] !== '', fn ($q) => $q->where('user_id', (int) $filters['kasir_id']))
            ->when($filters['metode'] !== '', fn ($q) => $q->whereHas('bayar', fn ($b) => $b->where('metode_bayar', $filters['metode'])))
            ->orderByDesc('waktu_transaksi')
            ->orderByDesc('id');
    }

    public function show(int $id): Response
    {
        $transaksi = $this->ownedTransaksi($id);

        $transaksiDetail = TransaksiDetail::with('produk')
            ->where('transaksi_id', $id)
            ->get();

        $transaksiHutangBelumLunas = $transaksi->is_hutang && ! $transaksi->is_lunas;

        $isRefundable = $transaksi->status === 'selesai'
            && ! $transaksi->is_refund
            && ! $transaksiHutangBelumLunas
            && $transaksiDetail->contains(fn ($item) => $item->jumlah_beli > $item->jumlah_refund);

        $refunds = Transaksi::with('bayar')
            ->where('parent_id', $transaksi->id)
            ->where('is_refund', true)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'kode' => $r->kode,
                'tanggal' => $r->waktu_transaksi?->format('d/m/Y H:i') ?? $r->created_at?->format('d/m/Y H:i'),
                'total' => (int) ($r->bayar->harga_total ?? 0),
                'metode' => $r->bayar->metode_bayar ?? 'tunai',
                'alasan' => $r->alasan_refund,
                'kasir' => $r->user->nama ?? '-',
            ]);

        $hpp = (int) $transaksiDetail->sum(fn ($item) => ((int) optional($item->produk)->harga_beli) * $item->jumlah_beli);
        $hargaTotal = (int) ($transaksi->bayar->harga_total ?? 0);
        $laba = $transaksi->is_refund ? -($hargaTotal - $hpp) : ($hargaTotal - $hpp);

        return Inertia::render('Penjualan/Show', [
            'bisaLihatLaba' => $this->isAdmin(),
            'transaksi' => [
                'id' => $transaksi->id,
                'kode' => $transaksi->kode,
                'kasir' => $transaksi->user->nama ?? '-',
                'waktu' => $transaksi->waktu_transaksi?->format('d/m/Y H:i') ?? $transaksi->created_at?->format('d/m/Y H:i') ?? '-',
                'nama' => $transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? '-',
                'subtotal' => (int) $transaksiDetail->sum('harga_total'),
                'diskon' => (int) ($transaksi->diskon ?? 0),
                'kode_voucher' => $transaksi->kode_voucher,
                'harga_total' => $hargaTotal,
                'hpp' => $hpp,
                'laba' => $laba,

                'bayar' => (int) ($transaksi->bayar->bayar ?? 0),
                'kembalian' => (int) ($transaksi->bayar->kembalian ?? 0),
                'hutang' => $transaksi->is_hutang ? $transaksi->sisaHutang() : 0,
                'metode_bayar' => $transaksi->bayar->metode_bayar ?? 'tunai',
                'pembayaran' => $transaksi->bayar->pembayaran ?? null,
                'status' => $transaksi->status,
                'alasan_batal' => $transaksi->alasan_batal,
                'is_refund' => (bool) $transaksi->is_refund,
                'is_hutang' => (bool) $transaksi->is_hutang,
                'is_lunas' => (bool) $transaksi->is_lunas,
            ],
            'details' => $transaksiDetail->map(fn ($item) => [
                'id' => $item->id,
                'nama' => $item->produk->nama ?? '-',
                'harga_jual' => (int) optional($item->produk)->harga_jual,
                'harga_satuan' => (int) $item->harga_satuan,
                'jumlah_beli' => (int) $item->jumlah_beli,
                'jumlah_refund' => (int) $item->jumlah_refund,
                'harga_total' => (int) $item->harga_total,
            ]),
            'refunds' => $refunds,
            'isRefundable' => $isRefundable,
        ]);
    }

    public function refund(int $id): Response|RedirectResponse
    {
        $transaksi = $this->ownedTransaksi($id);

        if ($transaksi->status !== 'selesai' || $transaksi->is_refund) {
            return redirect()->route('penjualan.show', $transaksi->id)
                ->with('error', 'Transaksi ini tidak dapat direfund.');
        }

        if ($transaksi->is_hutang && ! $transaksi->is_lunas) {
            return redirect()->route('penjualan.show', $transaksi->id)
                ->with('error', 'Hutang transaksi belum lunas, tidak dapat direfund.');
        }

        $transaksiDetail = TransaksiDetail::with('produk')
            ->where('transaksi_id', $id)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'produk_id' => $item->produk_id,
                'nama' => $item->produk->nama ?? '-',
                'harga_satuan' => (int) $item->harga_satuan,
                'jumlah_beli' => (int) $item->jumlah_beli,
                'jumlah_refund' => (int) $item->jumlah_refund,
                'sisa' => (int) ($item->jumlah_beli - $item->jumlah_refund),
            ])
            ->filter(fn ($item) => $item['sisa'] > 0)
            ->values();

        return Inertia::render('Penjualan/Refund', [
            'transaksi' => [
                'id' => $transaksi->id,
                'kode' => $transaksi->kode,
                'kasir' => $transaksi->user->nama ?? '-',
                'waktu' => $transaksi->created_at?->format('d/m/Y H:i') ?? '-',
                'nama' => $transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? '-',
            ],
            'details' => $transaksiDetail,
        ]);
    }

    public function refundStore(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'alasan_refund' => 'required|string|max:255',
            'metode_refund' => 'nullable|in:tunai,transfer,qris',
            'items' => 'required|array|min:1',
            'items.*.detail_id' => 'required|integer',
            'items.*.jumlah' => 'required|integer|min:0',
        ]);

        $transaksi = $this->ownedTransaksi($id);

        abort_if(
            $transaksi->status !== 'selesai' || $transaksi->is_refund,
            403,
            'Transaksi ini tidak dapat direfund.'
        );

        abort_if(
            $transaksi->is_hutang && ! $transaksi->is_lunas,
            403,
            'Hutang transaksi belum lunas, tidak dapat direfund.'
        );

        $refund = DB::transaction(function () use ($transaksi, $data) {
            $newTransaksi = Transaksi::create([
                'parent_id' => $transaksi->id,
                'user_id' => Auth::id(),
                'pelanggan_id' => $transaksi->pelanggan_id,
                'kode' => Transaksi::generateKode('RFN'),
                'status' => 'selesai',
                'nama_pembeli' => $transaksi->nama_pembeli,
                'is_refund' => true,
                'alasan_refund' => $data['alasan_refund'],
                'waktu_transaksi' => now(),
            ]);

            $totalRefund = 0;

            foreach ($data['items'] as $item) {
                $detail = TransaksiDetail::where('id', $item['detail_id'])
                    ->where('transaksi_id', $transaksi->id)
                    ->lockForUpdate()
                    ->first();

                if (! $detail) {
                    abort(422, 'Item refund tidak valid.');
                }

                $sisa = $detail->jumlah_beli - $detail->jumlah_refund;
                $jumlah = min((int) $item['jumlah'], $sisa);

                if ($jumlah <= 0) {
                    continue;
                }

                $subtotalAsal = (int) TransaksiDetail::where('transaksi_id', $transaksi->id)->sum('harga_total');
                $diskonAsal = min((int) ($transaksi->diskon ?? 0), $subtotalAsal);
                $rasio = $subtotalAsal > 0 ? ($subtotalAsal - $diskonAsal) / $subtotalAsal : 1;
                $hargaSatuan = (int) floor((int) $detail->harga_satuan * $rasio);
                $hargaTotal = $hargaSatuan * $jumlah;
                $totalRefund += $hargaTotal;

                $detail->update([
                    'jumlah_refund' => $detail->jumlah_refund + $jumlah,
                ]);

                TransaksiDetail::create([
                    'transaksi_id' => $newTransaksi->id,
                    'produk_id' => $detail->produk_id,
                    'jumlah_beli' => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'harga_total' => $hargaTotal,
                ]);
            }

            if ($totalRefund <= 0) {
                abort(422, 'Tidak ada item yang direfund.');
            }

            KasirController::hitungStokLogic($newTransaksi, true);

            Bayar::create([
                'transaksi_id' => $newTransaksi->id,
                'metode_bayar' => $data['metode_refund'] ?? 'tunai',
                'harga_total' => $totalRefund,
                'bayar' => $totalRefund,
                'kembalian' => 0,
                'hutang' => 0,
                'is_refund' => true,
            ]);

            return $newTransaksi;
        });

        Audit::log('transaksi.refund', "Refund transaksi {$transaksi->kode} sebesar Rp {$refund->bayar->harga_total}", $refund, [
            'transaksi_asal' => $transaksi->kode,
            'total' => (int) $refund->bayar->harga_total,
            'metode' => $refund->bayar->metode_bayar,
            'alasan' => $data['alasan_refund'],
        ]);

        return redirect()->route('penjualan.show', $transaksi->id)->with('success', 'Refund berhasil.');
    }

    public function cetak(int $id): RedirectResponse
    {
        $transaksi = $this->ownedTransaksi($id);
        $print = PrintController::printPesanan($transaksi->id);
        $print += ['type' => $transaksi->is_refund ? 'refund' : 'penjualan', 'id' => $transaksi->id, 'at' => now()->timestamp];

        return back()->with($print['ok'] ? 'success' : 'error', $print['message'] ?: 'Struk dikirim ke printer.');
    }

    /**
     * Transaksi milik user; admin boleh mengakses semua transaksi.
     */
    private function ownedTransaksi(int $id): Transaksi
    {
        $query = Transaksi::with(['user', 'pelanggan', 'bayar', 'pembayaranHutang'])->where('id', $id);

        if (! $this->isAdmin()) {
            $query->where('user_id', Auth::id());
        }

        return $query->firstOrFail();
    }
}
