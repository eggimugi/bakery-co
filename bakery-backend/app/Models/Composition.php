<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Composition extends Model
{
    protected $fillable = [
        'cake_id',
        'material_id',
        'quantity',
    ];

    public function cake()
    {
        return $this->belongsTo(Cake::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
