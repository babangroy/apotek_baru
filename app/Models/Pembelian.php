<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembelian extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_faktur',
        'supplier_id',
        'tanggal_faktur',
        'tanggal_jatuh_tempo',
        'nominal',
        'diskon_persen',
        'diskon_nominal',
        'keterangan',
        'total_subtotal',
        'total_ppn',
        'total_akhir',
        'persen_ppn',
    ];

    // Relasi ke Supplier
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // Relasi ke Detail Pembelian
    public function details()
    {
        return $this->hasMany(PembelianDetail::class);
    }
}
