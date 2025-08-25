<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['nama'];

    public function hargaMargins()
    {
        return $this->hasMany(HargaMargin::class);
    }
}
