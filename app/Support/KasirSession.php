<?php

namespace App\Support;

use App\Models\Sesi;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;

class KasirSession
{
    /**
     * Sesi kasir aktif milik user (status mulai, belum ditutup).
     */
    public static function current(?int $userId = null): ?Sesi
    {
        $userId ??= Auth::id();

        return Sesi::where('user_id', $userId)
            ->where('status', 'mulai')
            ->latest('id')
            ->first();
    }

    /**
     * Transaksi berstatus "proses" milik user (atau buat baru).
     */
    public static function transaksiAktif(int $userId): Transaksi
    {
        $transaksi = Transaksi::where('user_id', $userId)
            ->where('status', 'proses')
            ->latest('id')
            ->first();

        if (! $transaksi) {
            $transaksi = Transaksi::create([
                'user_id' => $userId,
                'kode' => Transaksi::generateKode(),
                'status' => 'proses',
            ]);
        }

        return $transaksi;
    }
}
