<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Audit
{
    /**
     * Catat aktivitas penting ke audit_logs (tidak pernah menggagalkan aksi utama).
     */
    public static function log(string $aksi, string $deskripsi, ?Model $model = null, array $data = []): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => $aksi,
                'model_type' => $model ? get_class($model) : null,
                'model_id' => $model?->getKey(),
                'deskripsi' => $deskripsi,
                'data' => $data ?: null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal menulis audit log: '.$e->getMessage());
        }
    }
}
