<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $suppliers = Supplier::all();

        return response()->json($suppliers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 data supplier.',
            ], 422);
        }

        $request->validate([
            '*' => 'array',
        ]);

        $items = $request->all();
        $created = [];
        $errors = [];

        foreach ($items as $index => $item) {
            $validator = validator($item, [
                'supplier_name' => 'required|string|max:255',
                'supplier_address' => 'required|string|max:255',
                'supplier_phone' => 'required|string|max:20',
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'index' => $index,
                    'errors' => $validator->errors(),
                ];

                continue;
            }

            $created[] = Supplier::create($validator->validated());
        }

        return response()->json([
            'created' => $created,
            'errors' => $errors,
            'summary' => [
                'success_count' => count($created),
                'error_count' => count($errors),
            ],
        ], $errors ? 207 : 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $supplier = Supplier::find($id);

        if (! $supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }

        return response()->json($supplier);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var Supplier|null $supplier */
        $supplier = Supplier::find($id);

        if (! $supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }

        $validated = $request->validate([
            'supplier_name' => 'sometimes|string|max:255',
            'supplier_address' => 'nullable|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
        ]);

        $supplier->update($validated);

        return response()->json($supplier);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 supplier ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        $existingIds = Supplier::whereIn('id', $ids)->pluck('id')->toArray();
        $notFound = array_values(array_diff($ids, $existingIds));

        Supplier::whereIn('id', $existingIds)->delete();

        return response()->json([
            'deleted' => $existingIds,
            'not_found' => $notFound,
            'summary' => [
                'success_count' => count($existingIds),
                'error_count' => count($notFound),
            ],
        ], $notFound ? 207 : 200);
    }
}
