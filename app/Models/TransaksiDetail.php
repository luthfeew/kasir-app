<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransaksiDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transaksi_id',
        'produk_id',
        'jumlah_beli',
        'harga_satuan',
        'harga_total',
        'jumlah_refund',
    ];

    protected $casts = [
        'jumlah_beli' => 'integer',
        'jumlah_refund' => 'integer',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class)->withTrashed();
    }
}
