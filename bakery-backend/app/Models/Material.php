<?php

namespace App\Models;

use App\Traits\HasStockMovements;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasStockMovements;

    protected $fillable = [
        'material_name',
        'material_price',
        'stock',
        'unit',
        'material_type',
    ];

    public function compositions()
    {
        return $this->hasMany(Composition::class);
    }

    public function detailSupplies()
    {
        return $this->hasMany(DetailSupply::class);
    }
}
