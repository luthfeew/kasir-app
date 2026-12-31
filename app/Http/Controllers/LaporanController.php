<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kas;
use App\Models\Sesi;
use App\Models\User;
use App\Services\PenjualanService;
use App\Support\Audit;
use App\Support\KasirSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LaporanController extends Controller
{
    public function ringkasanPenjualan(): Response
    {
        return Inertia::render('Laporan/RingkasanPenjualan', [
            'kasirList' => $this->kasirList(),
        ]);
    }

    public function topReport(): Response
    {
        return Inertia::render('Laporan/TopReport', [
            'kasirList' => $this->kasirList(),
        ]);
    }

    public function tutupKasir(): Response
    {
        return Inertia::render('Laporan/TutupKasir', [
            'kasirList' => $this->kasirList(),
        ]);
    }

    private function kasirList()
    {
        return User::orderBy('nama')->get(['id', 'nama', 'role']);
    }

    public function hutang(PenjualanService $penjualan): Response
    {
        return Inertia::render('Laporan/Hutang', [
            'transaksiHutang' => $penjualan->hutangPerPelanggan(),
        ]);
    }

    public function audit(Request $request): Response
    {
        $logs = AuditLog::with('user')
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn ($log) => [
                'id' => $log->id,
                'waktu' => $log->created_at?->format('d/m/Y H:i:s'),
                'user' => $log->user->nama ?? 'Sistem',
                'aksi' => $log->aksi,
                'deskripsi' => $log->deskripsi,
                'data' => $log->data,
            ]);

        return Inertia::render('Laporan/Audit', [
            'logs' => $logs,
        ]);
    }

    public function kasKasir(): Response|RedirectResponse
    {
        $sesi = KasirSession::current();

        if (! $sesi) {
            $punyaSesiHariIni = Sesi::whereDate('created_at', Carbon::today())
                ->orWhereDate('waktu_mulai', Carbon::today())
                ->exists();

            if (! $punyaSesiHariIni) {
                return redirect()->route('dashboard')->with('error', 'Tidak ada transaksi sesi kasir hari ini');
            }
        }

        $userId = Auth::id();
        $data = [];
        $masuk = 0;
        $keluar = 0;

        if ($sesi) {
            $kas = Kas::where('user_id', $userId)
                ->where(function ($q) use ($sesi) {
                    $q->where('sesi_id', $sesi->id)
                        ->orWhere(fn ($q2) => $q2->whereNull('sesi_id')->whereBetween('created_at', [$sesi->created_at, now()]));
                })
                ->latest('created_at')
                ->get();

            $data = $kas->map(fn ($k) => [
                'id' => $k->id,
                'nama_transaksi' => $k->nama_transaksi,
                'nominal' => (int) $k->nominal,
                'jenis' => $k->jenis,
                'catatan' => $k->catatan,
                'created_at' => $k->created_at?->format('d/m/Y H:i'),
            ]);

            $masuk = (int) $kas->where('jenis', 'masuk')->sum('nominal') + (int) $sesi->saldo_awal;
            $keluar = (int) $kas->where('jenis', 'keluar')->sum('nominal');
        }

        return Inertia::render('Laporan/KasKasir', [
            'sesi' => $sesi ? [
                'id' => $sesi->id,
                'saldo_awal' => (int) $sesi->saldo_awal,
                'waktu_mulai' => $sesi->waktu_mulai?->format('d/m/Y H:i'),
            ] : null,
            'data' => $data,
            'masuk' => $masuk,
            'keluar' => $keluar,
        ]);
    }

    public function kasKasirCreate(): Response|RedirectResponse
    {
        if (! KasirSession::current()) {
            return redirect()->route('dashboard')->with('error', 'Anda belum membuka kasir.');
        }

        return Inertia::render('Laporan/KasKasirCreate');
    }

    public function kasKasirStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_transaksi' => 'required|string|max:255',
            'nominal' => 'required|numeric|min:1',
            'jenis' => 'required|in:masuk,keluar',
            'catatan' => 'nullable|string|max:255',
        ]);

        $sesi = KasirSession::current();

        if (! $sesi) {
            return redirect()->route('dashboard')->with('error', 'Anda belum membuka kasir.');
        }

        $kas = Kas::create([
            'nama_transaksi' => $data['nama_transaksi'],
            'catatan' => $data['catatan'] ?? null,
            'nominal' => $data['nominal'],
            'jenis' => $data['jenis'],
            'user_id' => Auth::id(),
            'sesi_id' => $sesi->id,
        ]);

        Audit::log('kas.tambah', "Kas {$kas->jenis} {$kas->nama_transaksi} Rp {$kas->nominal}", $kas);

        return redirect()->route('laporan.kas_kasir')->with('success', 'Berhasil menambahkan transaksi kas kasir');
    }
}
