<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Sesi;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Services\PenjualanService;
use App\Support\Audit;
use App\Support\KasirSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(PenjualanService $penjualan): Response
    {
        $sesi = KasirSession::current();
        $privileged = in_array(Auth::user()->role, ['admin', 'manager'], true);
        $userId = $privileged ? null : Auth::id();
        $ringkasan = $penjualan->ringkasan(now()->startOfDay(), now()->endOfDay(), $userId);
        $kemarin = $penjualan->ringkasan(now()->subDay()->startOfDay(), now()->subDay()->endOfDay(), $userId);

        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $r = $penjualan->ringkasan($day->copy()->startOfDay(), $day->copy()->endOfDay(), $userId);
            $chart[] = [
                'label' => $day->format('d/m'),
                'penjualan' => $r['totalPenjualan'],
                'transaksi' => $r['totalTransaksi'],
            ];
        }

        $lowStock = $privileged
            ? Produk::withSum('inventaris', 'stok')->get()
                ->filter(fn ($p) => $p->stok_minimum > 0 && (int) ($p->inventaris_sum_stok ?? 0) <= $p->stok_minimum)
                ->count()
            : 0;

        return Inertia::render('Dashboard', [
            'sesi' => $sesi ? [
                'id' => $sesi->id,
                'waktu_mulai' => $sesi->waktu_mulai?->format('d-m-Y H:i:s'),
                'saldo_awal' => (int) $sesi->saldo_awal,
            ] : null,
            'ringkasan' => [
                'totalPenjualan' => $ringkasan['totalPenjualan'],
                'terimaPembayaran' => $ringkasan['terimaPembayaran'],
                'totalTransaksi' => $ringkasan['totalTransaksi'],
                'totalProdukTerjual' => $ringkasan['totalProdukTerjual'],
                'sumHutang' => $ringkasan['sumHutang'],
                'kemarinTotalPenjualan' => $kemarin['totalPenjualan'],
                'kemarinTerimaPembayaran' => $kemarin['terimaPembayaran'],
                'kemarinTotalTransaksi' => $kemarin['totalTransaksi'],
                'kemarinSumHutang' => $kemarin['sumHutang'],
            ],
            'chart' => $chart,
            'lowStock' => $lowStock,
        ]);
    }

    public function bukaKasir(): Response
    {
        return Inertia::render('BukaKasir', [
            'hasSesi' => (bool) KasirSession::current(),
        ]);
    }

    public function bukaKasirStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'saldo_awal' => 'required|numeric|min:0',
        ]);

        if (KasirSession::current()) {
            return redirect()->route('dashboard')->with('error', 'Anda sudah membuka kasir.');
        }

        $sesi = Sesi::create([
            'user_id' => Auth::id(),
            'status' => 'mulai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->endOfDay(),
            'saldo_awal' => $data['saldo_awal'],
        ]);

        Audit::log('kasir.buka', 'Membuka kasir dengan modal awal Rp '.number_format((int) $data['saldo_awal'], 0, ',', '.'), $sesi, [
            'saldo_awal' => (int) $data['saldo_awal'],
        ]);

        return redirect()->route('dashboard')->with('success', 'Berhasil membuka kasir.');
    }

    public function tutupKasir(PenjualanService $penjualan): Response|RedirectResponse
    {
        $sesi = KasirSession::current();

        if (! $sesi) {
            return redirect()->route('dashboard')->with('error', 'Anda belum membuka kasir.');
        }

        $waktuMulai = Carbon::parse($sesi->waktu_mulai);
        $waktuSelesai = now();

        $ringkasan = $penjualan->ringkasan($waktuMulai, $waktuSelesai, Auth::id());
        $rekap = $penjualan->rekapSesi(Auth::id(), $waktuMulai, $waktuSelesai, $sesi->id);

        $kasMasuk = $rekap['kasMasuk'] + (int) $sesi->saldo_awal;
        $kasKeluar = $rekap['kasKeluar'];
        $saldoAkhir = $ringkasan['terimaPembayaran'] + $kasMasuk - $kasKeluar;

        $kasList = $rekap['kas']->map(fn ($k) => [
            'id' => $k->id,
            'nama_transaksi' => $k->nama_transaksi,
            'nominal' => (int) $k->nominal,
            'jenis' => $k->jenis,
            'catatan' => $k->catatan,
            'created_at' => $k->created_at?->format('H:i'),
        ])->values();

        return Inertia::render('TutupKasir', [
            'sesi' => [
                'id' => $sesi->id,
                'waktu_mulai' => $sesi->waktu_mulai?->format('d-m-Y H:i'),
                'saldo_awal' => (int) $sesi->saldo_awal,
            ],
            'ringkasan' => $ringkasan,
            'kasMasuk' => $kasMasuk,
            'kasKeluar' => $kasKeluar,
            'kasList' => $kasList,
            'pendingCount' => Transaksi::where('user_id', Auth::id())->where('status', 'pending')->count(),
            'saldoAkhir' => $saldoAkhir,
        ]);
    }

    public function tutupKasirStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'saldo_akhir' => 'required|numeric|min:0',
        ]);

        $sesi = KasirSession::current();

        if (! $sesi) {
            return redirect()->route('dashboard')->with('error', 'Anda belum membuka kasir.');
        }

        DB::transaction(function () use ($sesi, $data) {
            // Rapikan transaksi aktif: yang berisi item menjadi pending, yang kosong dihapus.
            $proses = Transaksi::where('user_id', Auth::id())->where('status', 'proses')->get();
            foreach ($proses as $t) {
                if (TransaksiDetail::where('transaksi_id', $t->id)->exists()) {
                    $t->update(['status' => 'pending']);
                } else {
                    $t->forceDelete();
                }
            }

            $sesi->update([
                'status' => 'selesai',
                'waktu_selesai' => now(),
                'saldo_akhir' => $data['saldo_akhir'],
            ]);
        });

        Audit::log('kasir.tutup', 'Menutup kasir dengan saldo akhir Rp '.number_format((int) $data['saldo_akhir'], 0, ',', '.'), $sesi, [
            'saldo_akhir' => (int) $data['saldo_akhir'],
        ]);

        $print = PrintController::printTutupKasir($sesi->id);
        $print += ['type' => 'tutup_kasir', 'id' => $sesi->id, 'at' => now()->timestamp];

        return redirect()->route('dashboard')->with('success', 'Berhasil menutup kasir.')->with('print', $print);
    }
}
