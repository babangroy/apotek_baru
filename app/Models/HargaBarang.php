<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HargaBarang extends Model
{
    protected $fillable = [
        'barang_id',
        'batch_id',
        'satuan_id',
        'harga',
        'level_harga',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function batch()
    {
        return $this->belongsTo(BatchBarang::class);
    }

    public function satuan()
    {
        return $this->belongsTo(Satuan::class);
    }

    public function hargaMargins()
    {
        return $this->hasMany(HargaMargin::class);
    }

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        $search = $filters['search'] ?? null;

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('barang', fn($b) =>
                    $b->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                );
            });
        }
    }
}
