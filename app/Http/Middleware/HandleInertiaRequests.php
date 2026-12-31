<?php

namespace App\Http\Middleware;

use App\Models\Transaksi;
use App\Support\KasirSession;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'username' => $user->username,
                    'role' => $user->role,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'pelanggan_baru_id' => fn () => $request->session()->get('pelanggan_baru_id'),
                'print' => fn () => $request->session()->get('print'),
            ],
            'print' => fn () => $request->session()->get('print'),
            'sesiAktif' => fn () => $user ? (bool) KasirSession::current($user->id) : false,
            // Angka ringkas untuk badge sidebar (pending & hutang milik user / semua untuk admin-manager).
            'badge' => function () use ($user) {
                if (! $user) {
                    return ['pending' => 0, 'hutang' => 0];
                }

                $pendingQuery = Transaksi::where('status', 'pending')
                    ->when($user->role === 'kasir', fn ($q) => $q->where('user_id', $user->id));

                return [
                    'pending' => (int) $pendingQuery->count(),
                    'hutang' => (int) Transaksi::where('is_hutang', true)
                        ->where('is_lunas', false)
                        ->count(),
                ];
            },
        ];
    }
}
