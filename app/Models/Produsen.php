<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produsen extends Model
{

    protected $fillable = ['nama'];

    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('nama', 'like', '%' . $search . '%');
        });
    }

    public function stok()
    {
        return $this->hasMany(StokBarang::class);
    }

    public function batch()
    {
        return $this->hasMany(BatchBarang::class);
    }
}