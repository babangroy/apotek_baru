<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode_barang', 'nama','barcode', 'kategori_id', 'satuan_dasar_id', 'deskripsi',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($barang) {
            if (empty($barang->kode_barang)) {
                $barang->kode_barang = 'BRG' . str_pad($barang->id, 5, '0', STR_PAD_LEFT);
                $barang->save(); // Update setelah ID tersedia
            }
        });
    }


    //Untuk Cari
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('nama', 'like', '%' . $search . '%');
        });
    }


    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function dasar()
    {
        return $this->belongsTo(Satuan::class, 'satuan_dasar_id');
    }

    public function konversi()
    {
        return $this->hasOne(KonversiSatuan::class);
    }

    public function stok()
    {
        return $this->hasMany(StokBarang::class);
    }

    public function batchs()
    {
        return $this->hasMany(BatchBarang::class);
    }

    public function hargaBarangs()
    {
        return $this->hasMany(HargaBarang::class);
    }
}