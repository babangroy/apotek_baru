<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokBarang extends Model
{
    protected $fillable = ['barang_id', 'stok'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['search'] ?? null, function ($q, $search) {
            $q->whereHas('barang', function ($b) use ($search) {
                $b->where(function ($w) use ($search) {
                    $w->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%");
                });
            });
        });
    }



}
