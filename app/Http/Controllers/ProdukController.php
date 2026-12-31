<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Produk;
use App\Models\ProdukGrosir;
use App\Models\ProdukKategori;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProdukController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $data = Produk::with('produkKategori')
            ->withSum('inventaris', 'stok')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereLike('nama', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('sku', '%'.$q.'%', caseSensitive: false);
                });
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString()
            ->through(function ($p) {
                $stok = (int) ($p->inventaris_sum_stok ?? 0);
                $min = (int) $p->stok_minimum;

                return [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'sku' => $p->sku,
                    'kategori' => $p->produkKategori->nama ?? '-',
                    'harga_beli' => (int) $p->harga_beli,
                    'harga_jual' => (int) $p->harga_jual,
                    'harga_pelanggan' => $p->harga_pelanggan !== null ? (int) $p->harga_pelanggan : null,
                    'satuan' => $p->satuan,
                    'stok' => $stok,
                    'stok_minimum' => $min,
                    'stok_menipis' => $min > 0 && $stok <= $min,
                ];
            });

        return Inertia::render('Gudang/Produk/Index', [
            'data' => $data,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Gudang/Produk/Form', [
            'kategori' => ProdukKategori::orderBy('urutan')->get(['id', 'nama']),
            'produk' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$pairs] = $this->validatedPayload($request);

        $produk = DB::transaction(function () use ($request, $pairs) {
            $produk = Produk::create([
                'produk_kategori_id' => $request->produk_kategori_id,
                'nama' => $request->nama,
                'sku' => $request->sku,
                'harga_beli' => $request->harga_beli,
                'harga_jual' => $request->harga_jual,
                'harga_pelanggan' => $request->harga_pelanggan,
                'satuan' => $request->satuan,
                'stok_minimum' => (int) ($request->stok_minimum ?? 0),
            ]);

            Inventaris::create([
                'produk_id' => $produk->id,
                'stok' => $request->stok,
                'alasan' => 'Stok awal produk',
                'user_id' => auth()->id(),
            ]);

            $this->simpanGrosir($produk->id, $pairs);

            return $produk;
        });

        Audit::log('produk.tambah', "Menambah produk {$produk->nama} ({$produk->sku})", $produk, [
            'harga_beli' => (int) $produk->harga_beli,
            'harga_jual' => (int) $produk->harga_jual,
            'stok_awal' => (int) $request->stok,
        ]);

        return redirect()->route('produk.index')->with('success', 'Produk berhasil ditambahkan');
    }

    public function edit(int $id): Response
    {
        $data = Produk::findOrFail($id);
        $grosir = ProdukGrosir::where('produk_id', $id)->orderBy('minimal')->get();
        $stok = (int) Inventaris::where('produk_id', $id)->sum('stok');

        return Inertia::render('Gudang/Produk/Form', [
            'kategori' => ProdukKategori::orderBy('urutan')->get(['id', 'nama']),
            'produk' => [
                'id' => $data->id,
                'nama' => $data->nama,
                'sku' => $data->sku,
                'produk_kategori_id' => $data->produk_kategori_id,
                'harga_beli' => (int) $data->harga_beli,
                'harga_jual' => (int) $data->harga_jual,
                'harga_pelanggan' => $data->harga_pelanggan !== null ? (int) $data->harga_pelanggan : null,
                'satuan' => $data->satuan,
                'stok_minimum' => (int) $data->stok_minimum,
                'stok' => $stok,
                'grosir' => $grosir->map(fn ($g) => [
                    'minimal' => (int) $g->minimal,
                    'harga_grosir' => (int) $g->harga_grosir,
                ]),
            ],
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        [$pairs] = $this->validatedPayload($request, $id);

        [$before, $after, $stokLama, $stokBaru] = DB::transaction(function () use ($request, $id, $pairs) {
            $produk = Produk::findOrFail($id);
            $before = [
                'nama' => $produk->nama,
                'sku' => $produk->sku,
                'harga_beli' => (int) $produk->harga_beli,
                'harga_jual' => (int) $produk->harga_jual,
                'harga_pelanggan' => $produk->harga_pelanggan !== null ? (int) $produk->harga_pelanggan : null,
                'stok_minimum' => (int) $produk->stok_minimum,
            ];

            $produk->update([
                'produk_kategori_id' => $request->produk_kategori_id,
                'nama' => $request->nama,
                'sku' => $request->sku,
                'harga_beli' => $request->harga_beli,
                'harga_jual' => $request->harga_jual,
                'harga_pelanggan' => $request->harga_pelanggan,
                'satuan' => $request->satuan,
                'stok_minimum' => (int) ($request->stok_minimum ?? 0),
            ]);

            $stokLama = (int) Inventaris::where('produk_id', $id)->sum('stok');
            $stokBaru = (int) $request->stok;
            if ($stokLama !== $stokBaru) {
                Inventaris::create([
                    'produk_id' => $produk->id,
                    'stok' => $stokBaru - $stokLama,
                    'alasan' => 'Penyesuaian stok manual (edit produk)',
                    'user_id' => auth()->id(),
                ]);
            }

            $this->simpanGrosir($produk->id, $pairs);

            $after = [
                'nama' => $produk->nama,
                'sku' => $produk->sku,
                'harga_beli' => (int) $produk->harga_beli,
                'harga_jual' => (int) $produk->harga_jual,
                'harga_pelanggan' => $produk->harga_pelanggan !== null ? (int) $produk->harga_pelanggan : null,
                'stok_minimum' => (int) $produk->stok_minimum,
            ];

            return [$before, $after, $stokLama, $stokBaru];
        });

        $changed = [];
        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $changed[$key] = ['dari' => $before[$key] ?? null, 'ke' => $value];
            }
        }
        if ($stokLama !== $stokBaru) {
            $changed['stok'] = ['dari' => $stokLama, 'ke' => $stokBaru];
        }

        Audit::log('produk.update', "Mengubah produk {$after['nama']} ({$after['sku']})", Produk::find($id), [
            'perubahan' => $changed,
        ]);

        return redirect()->route('produk.index')->with('success', 'Produk berhasil diupdate');
    }

    /**
     * Normalisasi & validasi input produk. Grosir dipasangkan berdasarkan urutan
     * baris yang terisi (minimal & harga harus lengkap satu pasang).
     */
    private function validatedPayload(Request $request, ?int $ignoreId = null): array
    {
        $minimals = $request->input('minimal', []);
        $grosirs = $request->input('grosir', []);
        $pairs = [];

        foreach ((array) $minimals as $key => $minimal) {
            $grosir = $grosirs[$key] ?? null;
            if (($minimal === null || $minimal === '') && ($grosir === null || $grosir === '')) {
                continue;
            }
            $pairs[] = ['minimal' => $minimal, 'grosir' => $grosir];
        }

        $request->merge([
            'minimal' => array_column($pairs, 'minimal'),
            'grosir' => array_column($pairs, 'grosir'),
        ]);

        $uniqueNama = Rule::unique('produks', 'nama')->whereNull('deleted_at');
        $uniqueSku = Rule::unique('produks', 'sku')->whereNull('deleted_at');
        if ($ignoreId) {
            $uniqueNama->ignore($ignoreId);
            $uniqueSku->ignore($ignoreId);
        }

        $request->validate([
            'nama' => ['required', $uniqueNama],
            'sku' => ['required', $uniqueSku],
            'stok' => 'required|numeric|min:0',
            'stok_minimum' => 'nullable|numeric|min:0',
            'harga_beli' => 'required|numeric|min:1',
            'harga_jual' => 'required|numeric|gt:harga_beli',
            'satuan' => 'required|string|max:50',
            'produk_kategori_id' => 'required|exists:produk_kategoris,id',
            'harga_pelanggan' => 'nullable|numeric|gt:harga_beli|lt:harga_jual',
            'minimal.*' => 'required|numeric|min:1',
            'grosir.*' => 'required|numeric|gt:harga_beli|lt:harga_jual',
        ], $this->pesanError());

        return [$pairs];
    }

    private function simpanGrosir(int $produkId, array $pairs): void
    {
        $minimals = [];

        foreach ($pairs as $pair) {
            ProdukGrosir::updateOrCreate(
                ['produk_id' => $produkId, 'minimal' => (int) $pair['minimal']],
                ['harga_grosir' => (int) $pair['grosir']]
            );
            $minimals[] = (int) $pair['minimal'];
        }

        ProdukGrosir::where('produk_id', $produkId)
            ->when($minimals, fn ($q) => $q->whereNotIn('minimal', $minimals))
            ->forceDelete();
    }

    public function destroy(int $id): RedirectResponse
    {
        $produk = Produk::findOrFail($id);
        $nama = $produk->nama;
        $sku = $produk->sku;

        if ($produk->transaksiDetail()->exists()) {
            // Produk pernah terjual: soft delete agar riwayat transaksi tetap utuh.
            $produk->delete();
        } else {
            $produk->produkGrosir()->delete();
            $produk->inventaris()->delete();
            $produk->forceDelete();
        }

        Audit::log('produk.hapus', "Menghapus produk {$nama} ({$sku})", $produk, ['soft_delete' => $produk->trashed()]);

        return redirect()->route('produk.index')->with('success', 'Produk berhasil dihapus');
    }

    public static function pesanError(): array
    {
        return [
            'nama.required' => 'Nama produk harus diisi',
            'nama.unique' => 'Nama produk sudah ada',
            'sku.required' => 'SKU produk harus diisi',
            'sku.unique' => 'SKU produk sudah ada',
            'stok.required' => 'Stok produk harus diisi',
            'stok.numeric' => 'Stok produk harus berupa angka',
            'stok.min' => 'Stok produk tidak boleh negatif',
            'stok_minimum.numeric' => 'Stok minimum harus berupa angka',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif',
            'harga_beli.required' => 'Harga beli produk harus diisi',
            'harga_beli.numeric' => 'Harga beli produk harus berupa angka',
            'harga_beli.min' => 'Harga beli produk minimal 1',
            'harga_jual.required' => 'Harga jual produk harus diisi',
            'harga_jual.numeric' => 'Harga jual produk harus berupa angka',
            'harga_jual.gt' => 'Harga jual produk harus lebih besar dari harga beli',
            'satuan.required' => 'Satuan produk harus diisi',
            'produk_kategori_id.required' => 'Kategori produk harus diisi',
            'produk_kategori_id.exists' => 'Kategori produk tidak valid',
            'harga_pelanggan.numeric' => 'Harga pelanggan harus berupa angka',
            'harga_pelanggan.gt' => 'Harga pelanggan harus lebih besar dari harga beli',
            'harga_pelanggan.lt' => 'Harga pelanggan harus lebih kecil dari harga jual',
            'minimal.*.required' => 'Minimal grosir harus diisi',
            'minimal.*.numeric' => 'Minimal grosir produk harus berupa angka',
            'minimal.*.min' => 'Minimal grosir produk minimal 1',
            'grosir.*.required' => 'Harga grosir harus diisi',
            'grosir.*.numeric' => 'Harga grosir produk harus berupa angka',
            'grosir.*.gt' => 'Harga grosir produk harus lebih besar dari harga beli',
            'grosir.*.lt' => 'Harga grosir produk harus lebih kecil dari harga jual',
        ];
    }
}
