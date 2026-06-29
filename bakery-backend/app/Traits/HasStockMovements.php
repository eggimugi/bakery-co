<?php

namespace App\Traits;

use App\Models\StockMovement;

trait HasStockMovements
{
    public function stockMovements()
    {
        return $this->morphMany(StockMovement::class, 'stockable');
    }

    public function getRealStock(): int
    {
        return (int) $this->stockMovements()->sum('quantity');
    }
}
