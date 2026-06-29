<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\MaterialUnitType;
use App\Models\DetailSupply;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\Supply;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $supplies = Supply::with(['user', 'supplier', 'detailSupplies.material'])->get();

        return response()->json($supplies);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, need 1 data supplier.',
            ], 422);
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'supply_date' => 'required|date|after_or_equal:today',
            'items' => 'required|array|min:1',
            'items.*.material_id' => 'required|distinct|exists:materials,id',
            'items.*.material_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit' => ['required', Rule::enum(MaterialUnitType::class)],
        ]);

        $userId = $request->user()->id;

        $supply = DB::transaction(function () use ($validated, $userId) {
            $supply = Supply::create([
                'user_id' => $userId,
                'supplier_id' => $validated['supplier_id'],
                'supply_date' => $validated['supply_date'],
            ]);

            $now = now();

            $details = array_map(function ($item) use ($supply, $now) {
                return [
                    'supply_id' => $supply->id,
                    'material_id' => $item['material_id'],
                    'material_price' => $item['material_price'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }, $validated['items']);

            DetailSupply::insert($details);

            $insertedDetails = $supply->detailSupplies()->get();

            foreach ($insertedDetails as $detail) {
                /** @var Material|null $material */
                $material = Material::find($detail->material_id);

                StockMovementService::record(
                    stockable: $material,
                    quantity: $detail->quantity,
                    type: 'supply',
                    reference: $detail,
                    userId: $userId,
                );
            }

            return $supply;
        });

        return response()->json(
            $supply->load(['user', 'supplier', 'detailSupplies.material']),
            201
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $supply = Supply::with(['user', 'supplier', 'detailSupplies.material'])->find($id);

        if (! $supply) {
            return response()->json(['message' => 'Supply not found', 404]);
        }

        return response()->json($supply);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var Supply|null $supply */
        $supply = Supply::find($id);

        if (! $supply) {
            return response()->json(['message' => 'Supply not found'], 404);
        }

        $validated = $request->validate([
            'supplier_id' => 'sometimes|exists:suppliers,id',
            'supply_date' => 'nullable|date|after_or_equal:today',
            'items' => 'sometimes|array|min:1',
            'items.*.id' => 'required_with:items|exists:detail_supplies,id',
            'items.*.quantity' => 'required_with:items|integer|min:0',
            'reason' => 'required_with:items|string|max:255',
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($supply, $validated, $userId) {
            $supply->update([
                'user_id' => $userId ?? $supply->user_id,
                'supplier_id' => $validated['supplier_id'] ?? $supply->supplier_id,
                'supply_date' => $validated['supply_date'] ?? $supply->supply_date,
            ]);

            if (isset($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    /** @var DetailSupply|null $detail */
                    $detail = DetailSupply::find($item['id']);
                    $delta = $item['quantity'] - $detail->quantity;

                    if ($delta === 0) {
                        continue;
                    }

                    /** @var Material|null $material */
                    $material = Material::find($detail->material_id);
                    
                    if (! $material) {
                        throw new \RuntimeException("Material not found for detail supply {$detail->id}");
                    }

                    StockMovementService::record(
                        stockable: $material,
                        quantity: $delta,
                        type: 'supply_correction',
                        reference: $detail,
                        note: $validated['reason'],
                        userId: $userId,
                    );

                    $detail->update(['quantity' => $item['quantity']]);
                }
            }
        });

        return response()->json($supply->load(['user', 'supplier', 'detailSupplies.material']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 supply ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'reason' => 'required|string|max:255',
        ]);

        $userId = $request->user()->id;

        $supplies = Supply::whereIn('id', $validated['ids'])
            ->whereNull('cancelled_at')
            ->with('detailSupplies')
            ->get();

        $foundIds = $supplies->pluck('id')->toArray();
        $notFound = array_values(array_diff($validated['ids'], $foundIds));
        $errors = [];

        DB::transaction(function () use ($supplies, $validated, $userId, &$errors) {
            foreach ($supplies as $supply) {
                foreach ($supply->detailSupplies as $detail) {
                    $totalMovement = StockMovement::where('reference_type', DetailSupply::class)
                        ->where('reference_id', $detail->id)
                        ->sum('quantity');

                    if ($totalMovement === 0) {
                        continue;
                    }

                    /** @var Material|null $material */
                    $material = Material::find($detail->material_id);

                    if (! $material) {
                        $errors[] = "Supply #{$supply->id}: material for detail #{$detail->id} no longer exists.";

                        continue 2;
                    }

                    try {
                        StockMovementService::record(
                            stockable: $material,
                            quantity: -$totalMovement,
                            type: 'supply_cancelled',
                            reference: $detail,
                            note: $validated['reason'],
                            userId: $userId,
                        );
                    } catch (InsufficientStockException $e) {
                        $errors[] = "Supply #{$supply->id}: {$e->getMessage()}";

                        continue 2;
                    }
                }

                $supply->update(['cancelled_at' => now()]);
            }
        });

        return response()->json([
            'cancelled' => $supplies->whereNotNull('cancelled_at')->pluck('id'),
            'not_found' => $notFound,
            'errors' => $errors,
        ], ($notFound || $errors) ? 207 : 200);
    }
}
