<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchBarang extends Model
{
    protected $fillable = [
        'barang_id',
        'no_batch',
        'expired',
        'produsen_id',
        'stok',
        'sumber',
        'harga_beli',
        'tanggal_masuk',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function produsen()
    {
        return $this->belongsTo(Produsen::class);
    }

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        $search = $filters['search'] ?? null;

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('barang', function ($b) use ($search) {
                    $b->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%");
                })
                ->orWhereHas('produsen', function ($p) use ($search) {
                    $p->where('nama', 'like', "%{$search}%");
                })
                ->orWhere('no_batch', 'like', "%{$search}%");
            });
        }
}



}
