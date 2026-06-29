<?php

namespace App\Console\Commands;

use App\Models\Cake;
use App\Models\Material;
use App\Models\StockMovement;
use Illuminate\Console\Command;

class RebuildStock extends Command
{
    protected $signature = 'stock:rebuild {--dry-run}';

    protected $description = 'Rebuild stock column from stock_movements (source of truth)';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        foreach ([Material::class, Cake::class] as $stockableClass) {
            $this->info("Checking {$stockableClass}...");

            $realStocks = StockMovement::where('stockable_type', $stockableClass)
                ->selectRaw('stockable_id, SUM(quantity) as real_stock')
                ->groupBy('stockable_id')
                ->pluck('real_stock', 'stockable_id');

            foreach ($stockableClass::all() as $item) {
                $real = (int) ($realStocks[$item->id] ?? 0);

                if ($item->stock !== $real) {
                    $this->warn("  #{$item->id} {$item->name}: cache={$item->stock} real={$real}");

                    if (! $dryRun) {
                        $item->update(['stock' => $real]);
                    }
                }
            }
        }

        $this->info($dryRun ? 'Dry run completed (nothing changed).' : 'Rebuild complete.');
    }
}
