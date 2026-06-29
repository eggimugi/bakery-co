<?php

namespace App\Http\Controllers;

use App\Models\Composition;
use Illuminate\Http\Request;

class CompositionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compositions = Composition::with(['cake', 'material'])->get();

        return response()->json($compositions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 data composition.',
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
                'cake_id' => 'required|exists:cakes,id',
                'material_id' => 'required|exists:materials,id',
                'quantity' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'index' => $index,
                    'errors' => $validator->errors(),
                ];

                continue;
            }

            $created[] = Composition::create($validator->validated());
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
        $composition = Composition::with(['cake', 'material'])->find($id);

        if (! $composition) {
            return response()->json(['message' => 'Composition not found', 404]);
        }

        return response()->json($composition);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var Composition|null $composition */
        $composition = Composition::find($id);

        if (! $composition) {
            return response()->json(['message' => 'Composition not found', 404]);
        }

        $validated = $request->validate([
            'cake_id' => 'sometimes|exists:cakes,id',
            'material_id' => 'sometimes|exists:materials,id',
            'quantity' => 'sometimes|integer|min:1',
        ]);

        $composition->update($validated);

        return response()->json($composition->load(['cake', 'material']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 composition ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        $existingIds = Composition::whereIn('id', $ids)->pluck('id')->toArray();
        $notFound = array_values(array_diff($ids, $existingIds));

        Composition::whereIn('id', $existingIds)->delete();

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
