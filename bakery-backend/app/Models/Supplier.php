<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'supplier_name',
        'supplier_address',
        'supplier_phone',
    ];

    public function supplies()
    {
        return $this->hasMany(Supply::class);
    }
}
