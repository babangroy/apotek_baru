<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonversiSatuan extends Model
{
    protected $fillable = [
        'barang_id', 
        'satuan_1_id', 
        'satuan_2_id',  
        'satuan_3_id', 
        'jumlah_2', 
        'jumlah_3',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    // level 1
    public function satuanLevel1()
    {
        return $this->belongsTo(Satuan::class, 'satuan_1_id');
    }

    // level 2
    public function satuanLevel2()
    {
        return $this->belongsTo(Satuan::class, 'satuan_2_id');
    }
    // level 3
    public function satuanLevel3()
    {
        return $this->belongsTo(Satuan::class, 'satuan_3_id');
    }

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->whereHas('barang', function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%');
            });
        });
    }
}