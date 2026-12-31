<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Pelanggan;
use App\Models\PembayaranHutang;
use App\Models\Produk;
use App\Models\ProdukGrosir;
use App\Models\ProdukKategori;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\Voucher;
use App\Support\Audit;
use App\Support\KasirSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KasirController extends Controller
{
    public function index(Request $request, ?int $id = null): Response|RedirectResponse
    {
        $userId = Auth::id();
        $transaksi = $this->resolveTransaksi($userId, $id);

        if (! $transaksi) {
            $transaksi = KasirSession::transaksiAktif($userId);
        }

        $transaksiLoad = Transaksi::with(['user', 'pelanggan', 'transaksi_detail.produk'])
            ->findOrFail($transaksi->id);

        $userIdLoad = $userId;

        $transaksiPending = fn () => Transaksi::with(['pelanggan', 'transaksi_detail'])
            ->where('user_id', $userIdLoad)
            ->where('status', 'pending')
            ->latest('updated_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'nama' => $t->pelanggan->nama ?? $t->nama_pembeli ?? '-',
                'updated_at' => $t->updated_at?->format('d/m/Y H:i'),
                'total' => (int) $t->transaksi_detail->sum('harga_total'),
            ]);

        $transaksiHutang = fn () => Transaksi::with(['pelanggan', 'bayar', 'pembayaranHutang'])
            ->where('is_hutang', true)
            ->where('is_lunas', false)
            ->latest('id')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'nama' => $t->pelanggan->nama ?? $t->nama_pembeli ?? '-',
                'updated_at' => $t->updated_at?->format('d/m/Y H:i'),
                'total_hutang' => $t->totalHutang(),
                'hutang' => $t->sisaHutang(),
            ])
            ->filter(fn ($t) => $t['hutang'] > 0)
            ->values();

        $subtotal = (int) $transaksiLoad->transaksi_detail->sum('harga_total');
        $diskon = (int) $transaksiLoad->diskon;
        $diskon = min($diskon, $subtotal);

        // Prop berat dibungkus closure agar tidak dihitung ulang saat partial reload
        // (mis. saat tambah/kurang qty di keranjang yang hanya butuh prop `transaksi`).
        return Inertia::render('Kasir', [
            'produk' => fn () => $this->produkTersedia($transaksiLoad->id),
            'voucherList' => fn () => Voucher::where('aktif', true)->orderBy('kode')->get(['id', 'kode', 'tipe', 'nilai', 'minimal_belanja']),
            'transaksi' => [
                'id' => $transaksiLoad->id,
                'kode' => $transaksiLoad->kode,
                'kasir' => $transaksiLoad->user->nama,
                'pelanggan_id' => $transaksiLoad->pelanggan_id,
                'nama_pembeli' => $transaksiLoad->nama_pembeli,
                'diskon' => $diskon,
                'diskon_persen' => $transaksiLoad->diskon_persen,
                'kode_voucher' => $transaksiLoad->kode_voucher,
                'items' => $transaksiLoad->transaksi_detail->map(fn ($d) => [
                    'id' => $d->id,
                    'produk_id' => $d->produk_id,
                    'nama' => $d->produk->nama ?? '-',
                    'satuan' => $d->produk->satuan ?? '',
                    'harga_jual' => (int) optional($d->produk)->harga_jual,
                    'harga_satuan' => (int) $d->harga_satuan,
                    'jumlah_beli' => (int) $d->jumlah_beli,
                    'harga_total' => (int) $d->harga_total,
                ])->values(),
                'subtotal' => $subtotal,
                'total' => max(0, $subtotal - $diskon),
            ],
            'pelanggan' => fn () => Pelanggan::orderBy('nama')->get(['id', 'nama']),
            'kategori' => fn () => ProdukKategori::orderBy('urutan')->get(['id', 'nama']),
            'transaksiPending' => $transaksiPending,
            'transaksiHutang' => $transaksiHutang,
        ]);
    }

    /**
     * Terapkan/hapus diskon persen atau voucher pada transaksi aktif.
     */
    public function applyDiskon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transaksi_id' => 'nullable|integer',
            'diskon_persen' => 'nullable|numeric|min:0|max:100',
            'kode_voucher' => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($data) {
            $transaksi = $this->ownedProsesTransaksi($data['transaksi_id'] ?? null);
            $subtotal = (int) TransaksiDetail::where('transaksi_id', $transaksi->id)->sum('harga_total');

            $diskon = 0;
            $kode = null;

            if (! empty($data['kode_voucher'])) {
                $voucher = Voucher::where('kode', strtoupper(trim($data['kode_voucher'])))->first();

                if (! $voucher || ($diskonVoucher = $voucher->hitungDiskon($subtotal)) === null) {
                    throw ValidationException::withMessages(['kode_voucher' => 'Voucher tidak valid / tidak berlaku.']);
                }

                $diskon = $diskonVoucher;
                $kode = $voucher->kode;
            } elseif (! empty($data['diskon_persen']) && $data['diskon_persen'] > 0) {
                $diskon = (int) floor($subtotal * ((float) $data['diskon_persen']) / 100);
            }

            $transaksi->update([
                'diskon' => min($subtotal, max(0, $diskon)),
                'kode_voucher' => $kode,
                'diskon_persen' => ($kode === null && ! empty($data['diskon_persen'])) ? $data['diskon_persen'] : null,
            ]);
        });

        return back()->with('success', 'Diskon diperbarui.');
    }

    /**
     * Tambah pelanggan cepat dari halaman kasir.
     */
    public function quickPelanggan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
        ]);

        $pelanggan = Pelanggan::create($data);

        return back()
            ->with('success', 'Pelanggan berhasil ditambahkan.')
            ->with('pelanggan_baru_id', $pelanggan->id);
    }

    /**
     * Pencarian produk untuk kasir (server-side, dengan stok tersedia setelah reservasi transaksi aktif lain).
     */
    public function searchProduk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'transaksi_id' => 'nullable|integer',
            'kategori_id' => 'nullable|integer',
        ]);

        // Hanya percayai transaksi_id jika memang milik user yang login.
        $transaksiId = null;
        if (! empty($data['transaksi_id'])) {
            $transaksiId = Transaksi::where('id', $data['transaksi_id'])
                ->where('user_id', Auth::id())
                ->whereIn('status', ['proses', 'pending'])
                ->value('id');
        }

        return response()->json([
            'produk' => $this->produkTersedia(
                $transaksiId,
                trim((string) ($data['q'] ?? '')),
                $data['kategori_id'] ?? null
            ),
        ]);
    }

    /**
     * Daftar produk + stok tersedia untuk transaksi tertentu (dikurangi reservasi transaksi aktif lain).
     */
    private function produkTersedia(?int $transaksiId, string $q = '', ?int $kategoriId = null): Collection
    {
        $reserved = TransaksiDetail::query()
            ->whereHas('transaksi', fn ($query) => $query->whereIn('status', ['proses', 'pending']))
            ->when($transaksiId, fn ($query) => $query->where('transaksi_id', '!=', $transaksiId))
            ->selectRaw('produk_id, SUM(jumlah_beli) as qty')
            ->groupBy('produk_id')
            ->pluck('qty', 'produk_id');

        $lowerQ = mb_strtolower($q);

        return Produk::with('produkGrosir')
            ->withSum('inventaris', 'stok')
            ->when($kategoriId, fn ($query) => $query->where('produk_kategori_id', $kategoriId))
            ->when($q !== '', function ($query) use ($q, $lowerQ) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereLike('nama', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('sku', '%'.$q.'%', caseSensitive: false);
                })->orderByRaw('CASE WHEN LOWER(sku) = ? OR LOWER(nama) = ? THEN 0 ELSE 1 END', [$lowerQ, $lowerQ]);
            })
            ->orderBy('nama')
            ->limit(30)
            ->get()
            ->map(function ($p) use ($reserved, $lowerQ) {
                $stok = (int) ($p->inventaris_sum_stok ?? 0) - (int) ($reserved[$p->id] ?? 0);

                return [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'sku' => $p->sku,
                    'harga_jual' => (int) $p->harga_jual,
                    'harga_pelanggan' => $p->harga_pelanggan !== null ? (int) $p->harga_pelanggan : null,
                    'satuan' => $p->satuan,
                    'stok' => max(0, $stok),
                    'exact' => $lowerQ !== '' && (strtolower($p->sku) === $lowerQ || strtolower($p->nama) === $lowerQ),
                ];
            })
            ->filter(fn ($p) => $p['stok'] > 0)
            ->sortBy(fn ($p) => [$p['exact'] ? 0 : 1, $p['nama']])
            ->values();
    }

    /**
     * Ambil transaksi milik user. Hanya transaksi milik user yang boleh diakses.
     */
    private function resolveTransaksi(int $userId, ?int $id): ?Transaksi
    {
        if ($id) {
            return Transaksi::where('id', $id)
                ->where('user_id', $userId)
                ->whereIn('status', ['proses', 'pending'])
                ->firstOrFail();
        }

        return Transaksi::where('user_id', $userId)->where('status', 'proses')->latest('id')->first();
    }

    private function ownedProsesTransaksi(?int $id): Transaksi
    {
        $userId = Auth::id();

        if ($id) {
            $transaksi = Transaksi::where('id', $id)
                ->where('user_id', $userId)
                ->whereIn('status', ['proses', 'pending'])
                ->first();
        } else {
            $transaksi = Transaksi::where('user_id', $userId)->where('status', 'proses')->latest('id')->first();
        }

        abort_unless($transaksi, 404, 'Transaksi tidak ditemukan.');

        return $transaksi;
    }

    /**
     * Stok yang bisa dipakai untuk transaksi tertentu (total stok fisik dikurangi
     * barang di transaksi proses/pending lain yang belum dibayar).
     */
    private function stokTersedia(int $produkId, ?int $kecualiTransaksiId = null): int
    {
        $stok = (int) Inventaris::where('produk_id', $produkId)->sum('stok');

        $reserved = (int) TransaksiDetail::query()
            ->where('produk_id', $produkId)
            ->whereHas('transaksi', fn ($query) => $query->whereIn('status', ['proses', 'pending']))
            ->when($kecualiTransaksiId, fn ($query) => $query->where('transaksi_id', '!=', $kecualiTransaksiId))
            ->sum('jumlah_beli');

        return max(0, $stok - $reserved);
    }

    public function tambahItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transaksi_id' => 'nullable|integer',
            'produk_id' => 'required|integer|exists:produks,id',
            'aksi' => 'required|in:tambah,kurang,set',
            'jumlah' => 'nullable|integer|min:1',
        ]);

        DB::transaction(function () use ($data) {
            $transaksi = $this->ownedProsesTransaksi($data['transaksi_id'] ?? null);
            if ($transaksi->status === 'pending') {
                $this->rapikanProsesLain($transaksi->user_id, $transaksi->id);
                $transaksi->status = 'proses';
                $transaksi->save();
            }

            $produk = Produk::findOrFail($data['produk_id']);
            $detail = TransaksiDetail::where('transaksi_id', $transaksi->id)
                ->where('produk_id', $produk->id)
                ->first();

            $stok = $this->stokTersedia($produk->id, $transaksi->id);

            if ($detail) {
                $qty = match ($data['aksi']) {
                    'tambah' => $detail->jumlah_beli + 1,
                    'kurang' => $detail->jumlah_beli - 1,
                    default => (int) $data['jumlah'],
                };
                $qty = max(0, $qty);
            } else {
                if ($data['aksi'] === 'kurang') {
                    return;
                }
                $qty = $data['aksi'] === 'set' ? (int) ($data['jumlah'] ?? 1) : 1;
            }

            if ($qty > $stok) {
                throw ValidationException::withMessages(['produk' => 'Stok produk tidak mencukupi.']);
            }

            if ($qty <= 0) {
                if ($detail) {
                    $detail->delete();
                }

                return;
            }

            $harga = $this->hitungHarga($produk, $transaksi->pelanggan_id, $qty);

            if ($detail) {
                $detail->update([
                    'jumlah_beli' => $qty,
                    'harga_satuan' => $harga,
                    'harga_total' => $harga * $qty,
                ]);
            } else {
                TransaksiDetail::create([
                    'transaksi_id' => $transaksi->id,
                    'produk_id' => $produk->id,
                    'jumlah_beli' => $qty,
                    'harga_satuan' => $harga,
                    'harga_total' => $harga * $qty,
                ]);
            }
        });

        return back();
    }

    public function hapusItem(Request $request, int $produkId): RedirectResponse
    {
        $data = $request->validate([
            'transaksi_id' => 'nullable|integer',
        ]);

        $transaksi = $this->ownedProsesTransaksi($data['transaksi_id'] ?? null);

        TransaksiDetail::where('transaksi_id', $transaksi->id)
            ->where('produk_id', $produkId)
            ->delete();

        return back();
    }

    public function updatePembeli(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transaksi_id' => 'nullable|integer',
            'nama_pembeli' => 'nullable|string|max:255',
            'pelanggan_id' => 'nullable|integer|exists:pelanggans,id',
        ]);

        DB::transaction(function () use ($data, $request) {
            $transaksi = $this->ownedProsesTransaksi($data['transaksi_id'] ?? null);

            $payload = [];
            if ($request->exists('nama_pembeli')) {
                $payload['nama_pembeli'] = $data['nama_pembeli'] ?? null;
            }
            if ($request->exists('pelanggan_id')) {
                $payload['pelanggan_id'] = $data['pelanggan_id'] ?? null;
            }

            $transaksi->update($payload);

            $this->refreshSemuaHarga($transaksi);
        });

        return back();
    }

    private function refreshSemuaHarga(Transaksi $transaksi): void
    {
        $details = TransaksiDetail::with('produk')->where('transaksi_id', $transaksi->id)->get();

        foreach ($details as $detail) {
            if (! $detail->produk) {
                continue;
            }

            $harga = $this->hitungHarga($detail->produk, $transaksi->pelanggan_id, $detail->jumlah_beli);

            $detail->update([
                'harga_satuan' => $harga,
                'harga_total' => $harga * $detail->jumlah_beli,
            ]);
        }
    }

    /**
     * Harga satuan: harga pelanggan (jika ada) / harga jual, lalu bandingkan dengan harga grosir yang berlaku.
     */
    private function hitungHarga(Produk $produk, ?int $pelangganId, int $qty): int
    {
        $harga = (int) $produk->harga_jual;

        if ($pelangganId && $produk->harga_pelanggan !== null) {
            $harga = (int) $produk->harga_pelanggan;
        }

        $grosir = ProdukGrosir::where('produk_id', $produk->id)
            ->where('minimal', '<=', $qty)
            ->orderByDesc('minimal')
            ->first();

        if ($grosir && $grosir->harga_grosir < $harga) {
            $harga = (int) $grosir->harga_grosir;
        }

        return $harga;
    }

    public function bayar(Request $request, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'metode_bayar' => 'nullable|in:tunai,qris,transfer',
            'bayar' => 'nullable|numeric|min:0',
            'pembayaran' => 'nullable|array|min:1',
            'pembayaran.*.metode' => 'required_with:pembayaran|in:tunai,qris,transfer',
            'pembayaran.*.nominal' => 'required_with:pembayaran|numeric|min:0',
        ]);

        // Normalisasi daftar pembayaran (single atau split/campuran).
        $entries = [];
        if (! empty($data['pembayaran'])) {
            foreach ($data['pembayaran'] as $row) {
                $entries[] = ['metode' => $row['metode'], 'nominal' => (int) $row['nominal']];
            }
        } elseif (array_key_exists('bayar', $data) && $data['bayar'] !== null) {
            $entries[] = ['metode' => $data['metode_bayar'] ?? 'tunai', 'nominal' => (int) $data['bayar']];
        } else {
            throw ValidationException::withMessages(['bayar' => 'Nominal pembayaran wajib diisi.']);
        }

        $transaksi = DB::transaction(function () use ($id, $entries) {
            $transaksi = $this->ownedProsesTransaksi($id);
            $transaksi = Transaksi::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();

            $details = TransaksiDetail::where('transaksi_id', $transaksi->id)->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['pesanan' => 'Pesanan masih kosong.']);
            }

            // Validasi stok terakhir sebelum stok dikurangi.
            foreach ($details as $detail) {
                if (! $detail->produk_id) {
                    continue;
                }

                $tersedia = $this->stokTersedia($detail->produk_id, $transaksi->id);
                if ($detail->jumlah_beli > $tersedia) {
                    throw ValidationException::withMessages(['produk' => 'Stok produk tidak mencukupi.']);
                }
            }

            $subtotal = (int) $details->sum('harga_total');
            $diskon = min((int) $transaksi->diskon, $subtotal);
            $tagihan = $subtotal - $diskon;
            $nonTunai = (int) collect($entries)->where('metode', '!=', 'tunai')->sum('nominal');
            $tunai = (int) collect($entries)->where('metode', 'tunai')->sum('nominal');
            $totalDibayar = $nonTunai + $tunai;

            if ($nonTunai > $tagihan) {
                throw ValidationException::withMessages(['bayar' => 'Pembayaran non-tunai melebihi total tagihan.']);
            }

            $adaTunai = collect($entries)->contains(fn ($e) => $e['metode'] === 'tunai');

            if ($nonTunai > 0 && ! $adaTunai && $nonTunai !== $tagihan) {
                throw ValidationException::withMessages(['bayar' => 'Pembayaran non-tunai harus sesuai total tagihan.']);
            }

            if ($totalDibayar <= 0) {
                throw ValidationException::withMessages(['bayar' => 'Nominal pembayaran wajib diisi.']);
            }

            $sisaSetelahNonTunai = $tagihan - $nonTunai;
            $kembalian = max(0, $tunai - $sisaSetelahNonTunai);
            $hutang = max(0, $sisaSetelahNonTunai - $tunai);

            $transaksi->update([
                'is_lunas' => $hutang === 0,
                'is_hutang' => $hutang > 0,
                'status' => 'selesai',
                'waktu_transaksi' => now(),
            ]);

            $this->hitungStokLogic($transaksi);

            $metodeUtama = count($entries) === 1 ? $entries[0]['metode'] : 'split';

            $transaksi->bayar()->create([
                'metode_bayar' => $metodeUtama,
                'pembayaran' => $entries,
                'harga_total' => $tagihan,
                'bayar' => $totalDibayar,
                'kembalian' => $kembalian,
                'hutang' => $hutang,
            ]);

            return $transaksi;
        });

        $this->rapikanProsesLain($transaksi->user_id, $transaksi->id);

        Audit::log('transaksi.bayar', "Pembayaran transaksi {$transaksi->kode}", $transaksi, [
            'tagihan' => (int) $transaksi->bayar->harga_total,
            'dibayar' => (int) $transaksi->bayar->bayar,
            'hutang' => (int) $transaksi->bayar->hutang,
            'metode' => $transaksi->bayar->metode_bayar,
        ]);

        $print = PrintController::printPesanan($transaksi->id);
        $print += ['type' => 'penjualan', 'id' => $transaksi->id, 'at' => now()->timestamp];

        return redirect()->route('kasir')
            ->with('success', 'Transaksi berhasil dibayar.')
            ->with('print', $print);
    }

    public function simpan(?int $id = null): RedirectResponse
    {
        $transaksi = DB::transaction(function () use ($id) {
            $transaksi = $this->ownedProsesTransaksi($id);

            $details = TransaksiDetail::where('transaksi_id', $transaksi->id)->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['pesanan' => 'Pesanan masih kosong.']);
            }

            $transaksi->update(['status' => 'pending']);

            return $transaksi;
        });

        Audit::log('transaksi.simpan', "Transaksi {$transaksi->kode} disimpan sebagai pending", $transaksi);

        return redirect()->route('kasir')->with('success', 'Transaksi berhasil disimpan.');
    }

    /**
     * Batalkan transaksi (status menjadi batal, riwayat tetap tersimpan).
     */
    public function hapus(Request $request, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'alasan_batal' => 'required|string|min:3|max:255',
        ]);

        $transaksi = DB::transaction(function () use ($id, $data) {
            $transaksi = $this->ownedProsesTransaksi($id);

            $transaksi->update([
                'status' => 'batal',
                'alasan_batal' => $data['alasan_batal'],
            ]);

            return $transaksi;
        });

        Audit::log('transaksi.batal', "Transaksi {$transaksi->kode} dibatalkan", $transaksi, [
            'alasan' => $data['alasan_batal'],
        ]);

        return redirect()->route('kasir')->with('success', 'Transaksi dibatalkan.');
    }

    /**
     * Halaman pelunasan hutang untuk satu transaksi.
     */
    public function bayarHutangForm(int $id): Response|RedirectResponse
    {
        $transaksi = Transaksi::with(['user', 'pelanggan', 'bayar', 'transaksi_detail.produk', 'pembayaranHutang.user'])
            ->where('is_hutang', true)
            ->findOrFail($id);

        $sisa = $transaksi->sisaHutang();

        if ($sisa <= 0 || $transaksi->is_lunas) {
            return redirect()->route('kasir')->with('error', 'Hutang transaksi ini sudah lunas.');
        }

        return Inertia::render('Kasir/BayarHutang', [
            'transaksi' => [
                'id' => $transaksi->id,
                'kode' => $transaksi->kode,
                'nama' => $transaksi->pelanggan->nama ?? $transaksi->nama_pembeli ?? '-',
                'kasir' => $transaksi->user->nama ?? '-',
                'tanggal' => $transaksi->created_at?->format('d/m/Y H:i') ?? '-',
                'total_beli' => (int) ($transaksi->bayar->harga_total ?? 0),
                'total_hutang' => $transaksi->totalHutang(),
                'dibayar' => $transaksi->totalDibayar(),
                'sisa' => $sisa,
                'items' => $transaksi->transaksi_detail->map(fn ($d) => [
                    'id' => $d->id,
                    'nama' => $d->produk->nama ?? '-',
                    'jumlah_beli' => (int) $d->jumlah_beli,
                    'harga_satuan' => (int) $d->harga_satuan,
                    'harga_total' => (int) $d->harga_total,
                ])->values(),
            ],
            'riwayat' => $transaksi->pembayaranHutang->sortByDesc('id')->values()->map(fn ($p) => [
                'id' => $p->id,
                'tanggal' => $p->created_at?->format('d/m/Y H:i'),
                'nominal' => (int) $p->nominal,
                'catatan' => $p->catatan,
                'kasir' => $p->user->nama ?? '-',
            ]),
        ]);
    }

    /**
     * Simpan pembayaran hutang (bisa sebagian atau pelunasan penuh).
     */
    public function bayarHutangStore(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'nominal' => 'required|numeric|min:1',
            'catatan' => 'nullable|string|max:255',
        ]);

        $pembayaran = DB::transaction(function () use ($id, $data) {
            $transaksi = Transaksi::where('is_hutang', true)->lockForUpdate()->findOrFail($id);
            $transaksi->load(['bayar', 'pembayaranHutang']);

            if ($transaksi->is_lunas || $transaksi->sisaHutang() <= 0) {
                throw ValidationException::withMessages(['nominal' => 'Hutang transaksi ini sudah lunas.']);
            }

            $sisa = $transaksi->sisaHutang();
            $nominal = (int) $data['nominal'];

            if ($nominal > $sisa) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal melebihi sisa hutang (Rp '.number_format($sisa, 0, ',', '.').').',
                ]);
            }

            $pembayaran = PembayaranHutang::create([
                'transaksi_id' => $transaksi->id,
                'user_id' => Auth::id(),
                'nominal' => $nominal,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($pembayaran->nominal >= $sisa) {
                $transaksi->update(['is_lunas' => true]);
            }

            return $pembayaran;
        });

        $print = PrintController::printPelunasan($pembayaran->id);
        $print += ['type' => 'pelunasan', 'id' => $pembayaran->id, 'at' => now()->timestamp];

        Audit::log('hutang.bayar', "Pembayaran hutang Rp {$pembayaran->nominal} untuk transaksi #{$pembayaran->transaksi_id}", $pembayaran, [
            'nominal' => (int) $pembayaran->nominal,
            'catatan' => $pembayaran->catatan,
        ]);

        return redirect()->route('kasir')->with('success', 'Pembayaran hutang berhasil dicatat.')->with('print', $print);
    }

    /**
     * Rapikan transaksi "proses" lain milik user agar hanya ada satu transaksi aktif.
     */
    private function rapikanProsesLain(int $userId, int $kecualiId): void
    {
        $lain = Transaksi::where('user_id', $userId)
            ->where('status', 'proses')
            ->where('id', '!=', $kecualiId)
            ->get();

        foreach ($lain as $t) {
            if (TransaksiDetail::where('transaksi_id', $t->id)->exists()) {
                $t->update(['status' => 'pending']);
            } else {
                $t->forceDelete();
            }
        }
    }

    /**
     * Catat mutasi stok (dipanggil sekali per transaksi).
     */
    public static function hitungStokLogic(Transaksi $transaksi, bool $refund = false): void
    {
        if ($transaksi->is_counted) {
            return;
        }

        $transaksiDetail = TransaksiDetail::where('transaksi_id', $transaksi->id)->get();
        foreach ($transaksiDetail as $item) {
            Inventaris::create([
                'produk_id' => $item->produk_id,
                'transaksi_id' => $item->transaksi_id,
                'stok' => $refund ? $item->jumlah_beli : -$item->jumlah_beli,
                'alasan' => $refund
                    ? 'Refund transaksi #'.$transaksi->kode
                    : 'Penjualan transaksi #'.$transaksi->kode,
                'user_id' => $refund ? Auth::id() : $transaksi->user_id,
            ]);
        }

        $transaksi->is_counted = true;
        $transaksi->save();
    }
}
