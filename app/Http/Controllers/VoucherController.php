<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $data = Voucher::when($q !== '', fn ($query) => $query->whereLike('kode', '%'.$q.'%', caseSensitive: false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($v) => [
                'id' => $v->id,
                'kode' => $v->kode,
                'tipe' => $v->tipe,
                'nilai' => (int) $v->nilai,
                'minimal_belanja' => (int) $v->minimal_belanja,
                'aktif' => (bool) $v->aktif,
                'berlaku_sampai' => $v->berlaku_sampai?->format('Y-m-d'),
                'kadaluarsa' => $v->berlaku_sampai ? $v->berlaku_sampai->endOfDay()->isPast() : false,
            ]);

        return Inertia::render('Voucher/Index', [
            'data' => $data,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Voucher/Form', [
            'voucher' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $voucher = Voucher::create($data);
        Audit::log('voucher.tambah', "Menambah voucher {$voucher->kode}", $voucher, $data);

        return redirect()->route('voucher.index')->with('success', 'Voucher berhasil ditambahkan');
    }

    public function edit(int $id): Response
    {
        $voucher = Voucher::findOrFail($id);

        return Inertia::render('Voucher/Form', [
            'voucher' => [
                'id' => $voucher->id,
                'kode' => $voucher->kode,
                'tipe' => $voucher->tipe,
                'nilai' => (int) $voucher->nilai,
                'minimal_belanja' => (int) $voucher->minimal_belanja,
                'aktif' => (bool) $voucher->aktif,
                'berlaku_sampai' => $voucher->berlaku_sampai?->format('Y-m-d'),
            ],
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $data = $this->validated($request, $voucher->id);
        $voucher->update($data);
        Audit::log('voucher.update', "Mengubah voucher {$voucher->kode}", $voucher, $data);

        return redirect()->route('voucher.index')->with('success', 'Voucher berhasil diupdate');
    }

    public function destroy(int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $kode = $voucher->kode;
        $voucher->delete();
        Audit::log('voucher.hapus', "Menghapus voucher {$kode}", $voucher);

        return redirect()->route('voucher.index')->with('success', 'Voucher berhasil dihapus');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $uniqueKode = Rule::unique('vouchers', 'kode')->whereNull('deleted_at');
        if ($ignoreId) {
            $uniqueKode->ignore($ignoreId);
        }

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:50', $uniqueKode],
            'tipe' => ['required', Rule::in(['persen', 'nominal'])],
            'nilai' => ['required', 'numeric', 'min:1'],
            'minimal_belanja' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
            'berlaku_sampai' => 'nullable|date|after_or_equal:today',
        ]);

        if ($data['tipe'] === 'persen' && (int) $data['nilai'] > 100) {
            throw ValidationException::withMessages([
                'nilai' => 'Diskon persen maksimal 100.',
            ]);
        }

        return [
            'kode' => strtoupper(trim($data['kode'])),
            'tipe' => $data['tipe'],
            'nilai' => (int) $data['nilai'],
            'minimal_belanja' => (int) ($data['minimal_belanja'] ?? 0),
            'aktif' => (bool) ($data['aktif'] ?? true),
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null,
        ];
    }
}
