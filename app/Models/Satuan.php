<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Satuan extends Model
{

    protected $fillable = ['nama'];

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('nama', 'like', '%' . $search . '%');
        });
    }

    public function konversi() 
    {
        return $this->hasMany(KonversiSatuan::class);
    }

    public function barangs()
    {
        return $this->hasMany(Barang::class,'satuan_dasar_id');
    }
}