<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Produk;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StokController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $produkList = Produk::withSum('inventaris', 'stok')
            ->orderBy('nama')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'sku' => $p->sku,
                'satuan' => $p->satuan,
                'stok' => (int) ($p->inventaris_sum_stok ?? 0),
                'stok_minimum' => (int) $p->stok_minimum,
                'stok_menipis' => $p->stok_minimum > 0 && (int) ($p->inventaris_sum_stok ?? 0) <= (int) $p->stok_minimum,
            ]);

        $mutasi = Inventaris::with(['produk', 'user', 'transaksi'])
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('produk', function ($sub) use ($q) {
                    $sub->whereLike('nama', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('sku', '%'.$q.'%', caseSensitive: false);
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn ($m) => [
                'id' => $m->id,
                'tanggal' => $m->created_at?->format('d/m/Y H:i'),
                'produk' => $m->produk->nama ?? '-',
                'sku' => $m->produk->sku ?? '-',
                'stok' => (int) $m->stok,
                'alasan' => $m->alasan ?? ($m->transaksi_id ? 'Transaksi #'.($m->transaksi->kode ?? '') : 'Penyesuaian'),
                'kode_transaksi' => $m->transaksi->kode ?? null,
                'user' => $m->user->nama ?? '-',
            ]);

        return Inertia::render('Gudang/Stok/Index', [
            'produkList' => $produkList,
            'mutasi' => $mutasi,
            'filters' => ['q' => $q],
        ]);
    }

    public function opname(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_id' => 'required|exists:produks,id',
            'stok_baru' => 'required|numeric|min:0',
            'alasan' => 'required|string|min:3|max:255',
        ]);

        DB::transaction(function () use ($data) {
            $produk = Produk::findOrFail($data['produk_id']);
            $stokLama = (int) Inventaris::where('produk_id', $produk->id)->sum('stok');
            $stokBaru = (int) $data['stok_baru'];
            $selisih = $stokBaru - $stokLama;

            if ($selisih !== 0) {
                Inventaris::create([
                    'produk_id' => $produk->id,
                    'stok' => $selisih,
                    'alasan' => 'Stock opname: '.$data['alasan'],
                    'user_id' => Auth::id(),
                ]);

                Audit::log('stok.opname', "Stock opname {$produk->nama}: {$stokLama} → {$stokBaru}", $produk, [
                    'stok_lama' => $stokLama,
                    'stok_baru' => $stokBaru,
                    'selisih' => $selisih,
                    'alasan' => $data['alasan'],
                ]);
            }
        });

        return back()->with('success', 'Stock opname berhasil disimpan.');
    }
}
