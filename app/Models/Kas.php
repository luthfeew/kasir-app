<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kas extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'sesi_id',
        'nama_transaksi',
        'nominal',
        'jenis',
        'catatan',
    ];

    protected $casts = [
        'nominal' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function sesi()
    {
        return $this->belongsTo(Sesi::class);
    }
}
