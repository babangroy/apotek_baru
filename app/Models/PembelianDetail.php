<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PembelianDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'pembelian_id',
        'barang_id',
        'batch_id',
        'satuan_id',
        'jumlah',
        'harga_satuan',
        'jumlah_dasar',
        'harga_per_dasar',
        'ppn_persen',
        'ppn_nominal',
        'subtotal',
        'total',
        'harga_total_dasar',
        'no_batch',
        'expired',
        'diskon_nominal',
    ];

    // Relasi ke Pembelian
    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class);
    }

    // Relasi ke Barang
    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    // Relasi ke Satuan
    public function satuan()
    {
        return $this->belongsTo(Satuan::class);
    }

    public function batch()
    {
        return $this->belongsTo(BatchBarang::class, 'batch_id');
    }
    
}
