<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'kode',
        'tipe',
        'nilai',
        'minimal_belanja',
        'aktif',
        'berlaku_sampai',
    ];

    protected $casts = [
        'nilai' => 'integer',
        'minimal_belanja' => 'integer',
        'aktif' => 'boolean',
        'berlaku_sampai' => 'date',
    ];

    /**
     * Hitung nominal diskon untuk subtotal tertentu, atau null jika voucher tidak berlaku.
     */
    public function hitungDiskon(int $subtotal): ?int
    {
        if (! $this->aktif) {
            return null;
        }

        if ($this->berlaku_sampai && $this->berlaku_sampai->endOfDay()->isPast()) {
            return null;
        }

        if ($subtotal < (int) $this->minimal_belanja) {
            return null;
        }

        $diskon = $this->tipe === 'persen'
            ? (int) floor($subtotal * ((int) $this->nilai) / 100)
            : (int) $this->nilai;

        return max(0, min($subtotal, $diskon));
    }
}
