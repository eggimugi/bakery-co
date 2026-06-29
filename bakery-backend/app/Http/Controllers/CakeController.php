<?php

namespace App\Http\Controllers;

use App\CakeUnitType;
use App\Models\Cake;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CakeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $limit = $request->integer('limit');

        $query = Cake::query();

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
                'message' => 'Request cannot be empty, minimum 1 data cake.',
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
                'cake_name' => 'required|string|max:255',
                'cake_price' => 'required|numeric|min:0',
                'unit' => ['required', Rule::enum(CakeUnitType::class)],
                'cake_image' => 'nullable|string',
                'best_before' => 'required|date|after_or_equal:today',
                'cake_flavour' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'index' => $index,
                    'errors' => $validator->errors(),
                ];

                continue;
            }

            $created[] = Cake::create($validator->validated());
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
        $cake = Cake::find($id);

        if (! $cake) {
            return response()->json(['message' => 'Cake not found'], 404);
        }

        return response()->json($cake);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var Cake|null $cake */
        $cake = Cake::find($id);

        if (! $cake) {
            return response()->json(['message' => 'Cake not found'], 404);
        }

        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 data cake.',
            ], 422);
        }

        $validated = $request->validate([
            'cake_name' => 'sometimes|string|max:255',
            'cake_price' => 'sometimes|numeric|min:0',
            'unit' => ['sometimes', Rule::enum(CakeUnitType::class)],
            'cake_image' => 'nullable|string',
            'best_before' => 'nullable|date|after_or_equal:today',
            'cake_flavour' => 'nullable|string|max:255',
        ]);

        $cake->update($validated);

        return response()->json($cake);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 cake ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        $existingIds = Cake::whereIn('id', $ids)->pluck('id')->toArray();
        $notFound = array_values(array_diff($ids, $existingIds));

        Cake::whereIn('id', $existingIds)->delete();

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
