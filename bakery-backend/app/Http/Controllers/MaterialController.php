<?php

namespace App\Http\Controllers;

use App\MaterialType;
use App\MaterialUnitType;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $limit = $request->integer('limit');

        $query = Material::query();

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
                'message' => 'Request cannot be empty, minimum 1 data material.',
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
                'material_name' => 'required|string|max:255',
                'material_price' => 'required|numeric|min:0',
                'unit' => ['required', Rule::enum(MaterialUnitType::class)],
                'material_type' => ['required', Rule::enum(MaterialType::class)],
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'index' => $index,
                    'errors' => $validator->errors(),
                ];

                continue;
            }

            $created[] = Material::create($validator->validated());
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
        $material = Material::find($id);

        if (!$material) {
            return response()->json(['message' => 'Material not found'], 404);
        }

        return response()->json($material);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var \App\Models\Material|null $material */
        $material = Material::find($id);

        if (!$material) {
            return response()->json(['message' => 'Material not found'], 404);
        }

        $validated = $request->validate([
            'material_name' => 'sometimes|string|max:255',
            'material_price' => 'sometimes|numeric|min:0',
            'unit' => ['sometimes', Rule::enum(MaterialUnitType::class)],
            'material_type' => ['sometimes', Rule::enum(MaterialType::class)]
        ]);

        $material->update($validated);

        return response()->json($material);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 material ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        $existingIds = Material::whereIn('id', $ids)->pluck('id')->toArray();
        $notFound = array_values(array_diff($ids, $existingIds));

        Material::whereIn('id', $existingIds)->delete();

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
