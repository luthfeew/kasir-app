<?php

namespace App\Http\Controllers;

use App\Models\ProdukKategori;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProdukKategoriController extends Controller
{
    public function index(): Response
    {
        $data = ProdukKategori::withCount('produk')
            ->orderBy('urutan')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'urutan' => (int) $k->urutan,
                'nama' => $k->nama,
                'jumlah_produk' => $k->produk_count,
            ]);

        return Inertia::render('Gudang/Kategori/Index', [
            'data' => $data,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Gudang/Kategori/Form', [
            'kategori' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|unique:produk_kategoris,nama',
            'urutan' => 'required|numeric',
        ], $this->pesanError());

        $kategori = ProdukKategori::create($request->only('nama', 'urutan'));
        Audit::log('kategori.tambah', "Menambah kategori {$kategori->nama}", $kategori);

        return redirect()->route('kategori.index')->with('success', 'Kategori berhasil ditambahkan');
    }

    public function show(string $id): void
    {
        abort(404);
    }

    public function edit(int $id): Response
    {
        $kategori = ProdukKategori::findOrFail($id);

        return Inertia::render('Gudang/Kategori/Form', [
            'kategori' => [
                'id' => $kategori->id,
                'nama' => $kategori->nama,
                'urutan' => (int) $kategori->urutan,
            ],
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|unique:produk_kategoris,nama,'.$id,
            'urutan' => 'required|numeric',
        ], $this->pesanError());

        $kategori = ProdukKategori::findOrFail($id);
        $kategori->update($request->only('nama', 'urutan'));
        Audit::log('kategori.update', "Mengubah kategori {$kategori->nama}", $kategori);

        return redirect()->route('kategori.index')->with('success', 'Kategori berhasil diupdate');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kategori = ProdukKategori::findOrFail($id);

        if ($kategori->produk()->exists()) {
            return redirect()->route('kategori.index')->with('error', 'Kategori tidak bisa dihapus karena masih digunakan');
        }

        Audit::log('kategori.hapus', "Menghapus kategori {$kategori->nama}", $kategori);
        $kategori->forceDelete();

        return redirect()->route('kategori.index')->with('success', 'Kategori berhasil dihapus');
    }

    private function pesanError(): array
    {
        return [
            'nama.required' => 'Nama kategori harus diisi',
            'nama.unique' => 'Nama kategori sudah ada',
            'urutan.required' => 'Urutan kategori harus diisi',
            'urutan.numeric' => 'Urutan kategori harus berupa angka',
        ];
    }
}
