<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokAwal extends Model
{
    protected $fillable = [
        'barang_id',
        'satuan_id',
        'jumlah',
        'konversi',
        'total_dasar',
        'no_batch',
        'harga_beli',
        'expired',
        'produsen_id',
        'tanggal',
        'keterangan',
        'user_id',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function satuan()
    {
        return $this->belongsTo(Satuan::class);
    }

    public function produsen()
    {
        return $this->belongsTo(Produsen::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
