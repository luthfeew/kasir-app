<?php

namespace App\Http\Controllers;

use App\Models\PembayaranHutang;
use App\Models\Produk;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Support\Struk;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class StrukController extends Controller
{
    private function isAdmin(): bool
    {
        return in_array(Auth::user()?->role, ['admin', 'manager'], true);
    }

    /**
     * Label harga + barcode produk (browser print).
     */
    public function label(int $id): Response
    {
        $produk = Produk::findOrFail($id);

        return Inertia::render('Struk/Label', [
            'produk' => [
                'id' => $produk->id,
                'nama' => $produk->nama,
                'sku' => $produk->sku,
                'harga_jual' => (int) $produk->harga_jual,
                'satuan' => $produk->satuan,
            ],
            'meta' => Struk::meta(),
        ]);
    }

    public function transaksi(int $id): Response
    {
        $transaksi = Transaksi::where('id', $id)
            ->when(! $this->isAdmin(), fn ($q) => $q->where('user_id', Auth::id()))
            ->firstOrFail();

        return Inertia::render('Struk/Transaksi', [
            'struk' => Struk::transaksi($transaksi->id),
        ]);
    }

    public function pelunasan(int $id): Response
    {
        $pembayaran = PembayaranHutang::findOrFail($id);

        abort_unless($this->isAdmin() || (int) $pembayaran->user_id === (int) Auth::id(), 404);

        return Inertia::render('Struk/Pelunasan', [
            'struk' => Struk::pelunasan($pembayaran->id),
        ]);
    }

    public function tutupKasir(int $id): Response
    {
        $sesi = Sesi::findOrFail($id);

        abort_unless($this->isAdmin() || (int) $sesi->user_id === (int) Auth::id(), 404);

        return Inertia::render('Struk/TutupKasir', [
            'struk' => Struk::tutupKasir($sesi->id),
        ]);
    }
}
