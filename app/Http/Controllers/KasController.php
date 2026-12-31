<?php

namespace App\Http\Controllers;

use App\Models\Kas;
use App\Support\Audit;
use App\Support\KasirSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KasController extends Controller
{
    /**
     * Catat kas masuk/keluar untuk sesi kasir yang sedang aktif (semua role).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_transaksi' => 'required|string|max:255',
            'nominal' => 'required|numeric|min:1',
            'jenis' => 'required|in:masuk,keluar',
            'catatan' => 'nullable|string|max:255',
        ]);

        $sesi = KasirSession::current();

        if (! $sesi) {
            return back()->with('error', 'Anda belum membuka kasir.');
        }

        $kas = Kas::create([
            'user_id' => Auth::id(),
            'sesi_id' => $sesi->id,
            'nama_transaksi' => $data['nama_transaksi'],
            'nominal' => $data['nominal'],
            'jenis' => $data['jenis'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        Audit::log('kas.tambah', "Kas {$kas->jenis} {$kas->nama_transaksi} Rp {$kas->nominal}", $kas);

        return back()->with('success', 'Transaksi kas berhasil dicatat.');
    }

    /**
     * Koreksi mutasi kas (nama/nominal/jenis/catatan) selama masih di sesi aktif yang sama.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'nama_transaksi' => 'required|string|max:255',
            'nominal' => 'required|numeric|min:1',
            'jenis' => 'required|in:masuk,keluar',
            'catatan' => 'nullable|string|max:255',
        ]);

        $kas = $this->ownedKasAktif($id);

        $before = $kas->only(['nama_transaksi', 'nominal', 'jenis', 'catatan']);
        $kas->update([
            'nama_transaksi' => $data['nama_transaksi'],
            'nominal' => $data['nominal'],
            'jenis' => $data['jenis'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        Audit::log('kas.update', "Koreksi kas #{$kas->id} ({$kas->nama_transaksi})", $kas, [
            'sebelum' => $before,
            'sesudah' => $kas->only(['nama_transaksi', 'nominal', 'jenis', 'catatan']),
        ]);

        return back()->with('success', 'Transaksi kas berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kas = $this->ownedKasAktif($id);
        $nama = $kas->nama_transaksi;
        $nominal = (int) $kas->nominal;

        $kas->delete();

        Audit::log('kas.hapus', "Menghapus kas {$nama} Rp {$nominal}", $kas, ['nominal' => $nominal]);

        return back()->with('success', 'Transaksi kas berhasil dihapus.');
    }

    /**
     * Kas hanya bisa dikoreksi oleh pemiliknya dan hanya dalam sesi kasir yang sedang aktif.
     */
    private function ownedKasAktif(int $id): Kas
    {
        $kas = Kas::findOrFail($id);

        $sesi = KasirSession::current();
        abort_unless($sesi && (int) $kas->user_id === (int) Auth::id() && (int) $kas->sesi_id === (int) $sesi->id, 403, 'Kas hanya bisa diubah di sesi kasir yang sedang aktif.');

        return $kas;
    }
}
