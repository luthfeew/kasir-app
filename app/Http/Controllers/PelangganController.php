<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PelangganController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $data = Pelanggan::orderBy('nama')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereLike('nama', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('telepon', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('alamat', '%'.$q.'%', caseSensitive: false);
                });
            })
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'alamat' => $p->alamat,
                'telepon' => $p->telepon,
            ]);

        return Inertia::render('Pelanggan/Index', [
            'data' => $data,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Pelanggan/Form', [
            'pelanggan' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
        ]);

        $pelanggan = Pelanggan::create($request->only('nama', 'alamat', 'telepon'));
        Audit::log('pelanggan.tambah', "Menambah pelanggan {$pelanggan->nama}", $pelanggan);

        return redirect()->route('pelanggan.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan');
    }

    /**
     * Detail pelanggan: ringkasan belanja, transaksi terakhir, dan hutang aktif.
     */
    public function show(int $id): Response
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $transaksi = Transaksi::with('bayar')
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->where('is_refund', false)
            ->latest('waktu_transaksi')
            ->limit(50)
            ->get();

        $hutangAktif = Transaksi::with('pembayaranHutang')
            ->where('pelanggan_id', $pelanggan->id)
            ->where('is_hutang', true)
            ->where('is_lunas', false)
            ->get();

        $totalBelanja = (int) $transaksi->sum(fn ($t) => (int) ($t->bayar->harga_total ?? 0));
        $totalTransaksi = $transaksi->count();
        $totalHutang = (int) $hutangAktif->sum(fn ($t) => $t->sisaHutang());

        $pelangganData = $pelanggan->only(['id', 'nama', 'alamat', 'telepon']);

        return Inertia::render('Pelanggan/Show', [
            'pelanggan' => $pelangganData,
            'ringkasan' => [
                'total_transaksi' => $totalTransaksi,
                'total_belanja' => $totalBelanja,
                'total_hutang' => $totalHutang,
            ],
            'transaksi' => $transaksi->map(fn ($t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'tanggal' => $t->waktu_transaksi?->format('d/m/Y H:i') ?? '-',
                'total' => (int) ($t->bayar->harga_total ?? 0),
                'metode' => $t->bayar->metode_bayar ?? 'tunai',
                'is_hutang' => (bool) $t->is_hutang,
                'is_lunas' => (bool) $t->is_lunas,
            ]),
            'hutangAktif' => $hutangAktif->map(fn ($t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'sisa' => $t->sisaHutang(),
            ]),
        ]);
    }

    public function edit(int $id): Response
    {
        $pelanggan = Pelanggan::findOrFail($id);

        return Inertia::render('Pelanggan/Form', [
            'pelanggan' => $pelanggan->only(['id', 'nama', 'alamat', 'telepon']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
        ]);

        $pelanggan = Pelanggan::findOrFail($id);
        $pelanggan->update($request->only('nama', 'alamat', 'telepon'));
        Audit::log('pelanggan.update', "Mengubah pelanggan {$pelanggan->nama}", $pelanggan);

        return redirect()->route('pelanggan.index')
            ->with('success', 'Data pelanggan berhasil diupdate');
    }

    public function destroy(int $id): RedirectResponse
    {
        $pelanggan = Pelanggan::findOrFail($id);

        Audit::log('pelanggan.hapus', "Menghapus pelanggan {$pelanggan->nama}", $pelanggan);

        if ($pelanggan->transaksi()->exists()) {
            $pelanggan->delete();
        } else {
            $pelanggan->forceDelete();
        }

        return redirect()->route('pelanggan.index')
            ->with('success', 'Data pelanggan berhasil dihapus');
    }
}
