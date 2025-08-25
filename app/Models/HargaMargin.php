<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HargaMargin extends Model
{
    protected $fillable = [
        'harga_barang_id',
        'customer_id',
        'margin'
    ];

    public function hargaBarang()
    {
        return $this->belongsTo(HargaBarang::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
