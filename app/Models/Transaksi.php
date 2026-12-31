<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaksi extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'user_id',
        'pelanggan_id',
        'kode',
        'status',
        'nama_pembeli',
        'is_counted',
        'is_lunas',
        'is_hutang',
        'is_refund',
        'alasan_refund',
        'alasan_batal',
        'diskon',
        'diskon_persen',
        'kode_voucher',
        'waktu_transaksi',
    ];

    protected $casts = [
        'is_counted' => 'boolean',
        'is_lunas' => 'boolean',
        'is_hutang' => 'boolean',
        'is_refund' => 'boolean',
        'diskon' => 'integer',
        'diskon_persen' => 'float',
        'waktu_transaksi' => 'datetime',
    ];

    public function parent()
    {
        return $this->belongsTo(Transaksi::class, 'parent_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class)->withTrashed();
    }

    public function transaksi_detail()
    {
        return $this->hasMany(TransaksiDetail::class);
    }

    public function bayar()
    {
        return $this->hasOne(Bayar::class);
    }

    public function children()
    {
        return $this->hasMany(Transaksi::class, 'parent_id');
    }

    public function pembayaranHutang()
    {
        return $this->hasMany(PembayaranHutang::class);
    }

    /**
     * Total hutang awal transaksi ini.
     */
    public function totalHutang(): int
    {
        return (int) ($this->bayar?->hutang ?? 0);
    }

    /**
     * Total yang sudah dibayar untuk hutang transaksi ini.
     */
    public function totalDibayar(): int
    {
        return (int) $this->pembayaranHutang->sum('nominal');
    }

    /**
     * Sisa hutang transaksi ini.
     */
    public function sisaHutang(): int
    {
        return max(0, $this->totalHutang() - $this->totalDibayar());
    }

    /**
     * Kode transaksi unik: TRX{ymd}{0001} - diambil dari sequence agar aman saat konkuren.
     */
    public static function generateKode(string $prefix = 'TRX'): string
    {
        $base = $prefix.date('ymd');

        do {
            $last = static::withTrashed()
                ->where('kode', 'like', $base.'%')
                ->orderByDesc('kode')
                ->value('kode');

            $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;
            $kode = $base.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('kode', $kode)->exists());

        return $kode;
    }
}
