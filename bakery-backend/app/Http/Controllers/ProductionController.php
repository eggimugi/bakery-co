<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Cake;
use App\Models\Production;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $limit = $request->integer('limit');

        $query = Production::with(['cake', 'user']);

        if ($limit) {
            $query->limit($limit);
        }

        return response()->json(
            $query->get()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, need 1 data production.',
            ], 422);
        }

        $validated = $request->validate([
            'cake_id' => 'required|exists:cakes,id',
            'quantity' => 'required|integer|min:1',
            'production_date' => 'required|date',
        ]);

        $userId = $request->user()->id;

        $production = DB::transaction(function () use ($validated, $userId) {
            $cake = Cake::with('compositions.material')->find($validated['cake_id']);

            if ($cake->compositions->isEmpty()) {
                throw ValidationException::withMessages([
                    'cake_id' => "This cake doesn't have a recipe (composition) yet, it can't be produced.",
                ]);
            }

            $shortages = [];
            foreach ($cake->compositions as $composition) {
                $needed = $composition->quantity * $validated['quantity'];
                $material = $composition->material;

                if ($material->stock < $needed) {
                    $shortages[] = "{$material->material_name}: need {$needed}{$material->unit}, remaining {$material->stock}{$material->unit}";
                }
            }

            if (! empty($shortages)) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock is insufficient: '.implode('; ', $shortages),
                ]);
            }

            $production = Production::create([
                'user_id' => $userId,
                'cake_id' => $validated['cake_id'],
                'quantity' => $validated['quantity'],
                'production_date' => $validated['production_date'],
            ]);

            foreach ($cake->compositions as $composition) {
                $needed = $composition->quantity * $validated['quantity'];

                StockMovementService::record(
                    stockable: $composition->material,
                    quantity: -$needed,
                    type: 'usage',
                    reference: $production,
                    userId: $userId,
                );
            }

            StockMovementService::record(
                stockable: $cake,
                quantity: $validated['quantity'],
                type: 'production',
                reference: $production,
                userId: $userId,
            );

            return $production;
        });

        return response()->json($production->load(['cake', 'user']), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $production = Production::with(['cake', 'user'])->find($id);

        if (! $production) {
            return response()->json(['message' => 'Production not found'], 404);
        }

        return response()->json($production);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $production = Production::find($id);

        if (! $production) {
            return response()->json(['message' => 'Production not found'], 404);
        }

        $validated = $request->validate([
            'production_date' => 'sometimes|date',
            'quantity' => 'sometimes|integer|min:0',
            'reason' => 'required_with:quantity|string|max:255',
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($production, $validated, $userId) {
            /** @var Production $production */
            $production->update([
                'production_date' => $validated['production_date'] ?? $production->production_date,
            ]);

            if (isset($validated['quantity']) && $validated['quantity'] !== $production->quantity) {
                $delta = $validated['quantity'] - $production->quantity;

                $cake = $production->cake()->with('compositions.material')->first();

                if ($cake->compositions->isEmpty()) {
                    throw ValidationException::withMessages([
                        'cake_id' => "This cake doesn't have a recipe (composition) yet, it can't be produced.",
                    ]);
                }

                if ($delta > 0) {
                    $shortages = [];
                    foreach ($cake->compositions as $composition) {
                        $needed = $composition->quantity * $delta;
                        $material = $composition->material;

                        if ($material->stock < $needed) {
                            $shortages[] = "{$material->material_name}: need additional {$needed}{$material->unit}, remaining {$material->stock}{$material->unit}";
                        }
                    }

                    if (! empty($shortages)) {
                        throw ValidationException::withMessages([
                            'quantity' => 'Insufficient stock for correction: '.implode('; ', $shortages),
                        ]);
                    }
                }

                foreach ($cake->compositions as $composition) {
                    $materialDelta = -($composition->quantity * $delta);

                    StockMovementService::record(
                        stockable: $composition->material,
                        quantity: $materialDelta,
                        type: 'production_correction',
                        reference: $production,
                        note: $validated['reason'],
                        userId: $userId,
                    );
                }

                StockMovementService::record(
                    stockable: $cake,
                    quantity: $delta,
                    type: 'production_correction',
                    reference: $production,
                    note: $validated['reason'],
                    userId: $userId,
                );

                $production->update(['quantity' => $validated['quantity']]);
            }
        });

        /** @var Production $production */
        return response()->json($production->load(['cake', 'user']));
    }

    /**
     * Remove the specified resource(s) from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, need 1 data production.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'reason' => 'required|string|max:255',
        ]);

        $userId = $request->user()->id;

        $productions = Production::whereIn('id', $validated['ids'])
            ->whereNull('cancelled_at')
            ->with('cake.compositions.material')
            ->get();

        $existingIds = $productions->pluck('id')->toArray();
        $notFound = array_values(array_diff($validated['ids'], $existingIds));

        $errors = [];
        $cancelledIds = [];

        foreach ($productions as $production) {
            try {
                DB::transaction(function () use ($production, $validated, $userId) {
                    StockMovementService::record(
                        stockable: $production->cake,
                        quantity: -$production->quantity,
                        type: 'production_cancelled',
                        reference: $production,
                        note: $validated['reason'],
                        userId: $userId,
                    );

                    foreach ($production->cake->compositions as $composition) {
                        $usedAmount = $composition->quantity * $production->quantity;

                        StockMovementService::record(
                            stockable: $composition->material,
                            quantity: $usedAmount,
                            type: 'production_cancelled',
                            reference: $production,
                            note: $validated['reason'],
                            userId: $userId,
                        );
                    }

                    $production->update(['cancelled_at' => now()]);
                });

                $cancelledIds[] = $production->id;
            } catch (InsufficientStockException $e) {
                $errors[] = "Production #{$production->id}: {$e->getMessage()}";
            }
        }

        return response()->json([
            'cancelled' => $cancelledIds,
            'not_found' => $notFound,
            'errors' => $errors,
        ], ($notFound || $errors) ? 207 : 200);
    }
}
