<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventaris extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'produk_id',
        'transaksi_id',
        'stok',
        'alasan',
        'user_id',
    ];

    protected $casts = [
        'stok' => 'integer',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class)->withTrashed();
    }

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
