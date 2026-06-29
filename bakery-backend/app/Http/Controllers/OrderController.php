<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Cake;
use App\Models\DetailOrder;
use App\Models\Order;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use App\StatusType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $orders = Order::with(['user', 'detailOrders.cake'])->get();

        return response()->json($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, need 1 data order.',
            ], 422);
        }

        $validated = $request->validate([
            'order_date' => 'required|date|after_or_equal:today',
            'items' => 'required|array|min:1',
            'items.*.cake_id' => 'required|exists:cakes,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $userId = $request->user()->id;

        $order = DB::transaction(function () use ($validated, $userId) {
            $order = Order::create([
                'user_id' => $userId,
                'order_date' => $validated['order_date'],
                'order_status' => StatusType::PROCESSING,
            ]);

            $cakeIds = array_column($validated['items'], 'cake_id');
            $cakes = Cake::whereIn('id', $cakeIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $now = now();

            $details = array_map(function ($item) use ($order, $cakes, $now) {
                $cake = $cakes[$item['cake_id']];

                return [
                    'order_id' => $order->id,
                    'cake_id' => $cake->id,
                    'cake_price' => $cake->cake_price,
                    'quantity' => $item['quantity'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }, $validated['items']);

            DetailOrder::insert($details);

            $insertedDetails = $order->detailOrders()->get();

            foreach ($insertedDetails as $detail) {
                $cake = $cakes[$detail->cake_id];

                StockMovementService::record(
                    stockable: $cake,
                    quantity: -$detail->quantity,
                    type: 'order',
                    reference: $detail,
                    userId: $userId
                );
            }

            return $order;
        });

        return response()->json(
            $order->load(['user', 'detailOrders.cake']),
            201
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $order = Order::with(['user', 'detailOrders.cake'])->find($id);

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        return response()->json($order);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        /** @var Order|null $order */
        $order = Order::find($id);

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $validated = $request->validate([
            'order_date' => 'nullable|date|after_or_equal:today',
            'order_status' => ['sometimes', Rule::enum(StatusType::class)],
            'items' => 'sometimes|array|min:1',
            'items.*.id' => 'required_with:items|exists:detail_orders,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'reason' => 'required_with:items|string|max:255',
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($order, $validated, $userId) {
            $order->update([
                'user_id' => $userId ?? $order->user_id,
                'order_date' => $validated['order_date'] ?? $order->order_date,
                'order_status' => $validated['order_status'] ?? $order->order_status,
            ]);

            if (isset($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    /** @var DetailOrder|null $detail */
                    $detail = DetailOrder::find($item['id']);
                    $delta = $detail->quantity - $item['quantity'];

                    if ($delta === 0) {
                        continue;
                    }

                    /** @var Cake|null $cake */
                    $cake = Cake::find($detail->cake_id);

                    if (! $cake) {
                        throw new \RuntimeException("Cake not found for detail order {$detail->id}");
                    }

                    StockMovementService::record(
                        stockable: $cake,
                        quantity: $delta,
                        type: 'order_correction',
                        reference: $detail,
                        note: $validated['reason'],
                        userId: $userId,
                    );

                    $detail->update(['quantity' => $item['quantity']]);
                }
            }
        });

        return response()->json($order->load(['user', 'detailOrders.cake']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        if (empty($request->all())) {
            return response()->json([
                'message' => 'Request cannot be empty, minimum 1 order ID.',
            ], 422);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'reason' => 'required|string|max:255',
        ]);

        $userId = $request->user()->id;

        $allOrders = Order::whereIn('id', $validated['ids'])
            ->with('detailOrders')
            ->get();

        $foundIds = $allOrders->pluck('id')->toArray();
        $notFound = array_values(array_diff($validated['ids'], $foundIds));

        $cancellable = $allOrders->filter(function ($order) {
            return $order->cancelled_at === null
                && $order->order_status === StatusType::PROCESSING;
        });

        $notCancellable = $allOrders->filter(function ($order) {
            return $order->cancelled_at !== null
                || $order->order_status !== StatusType::PROCESSING;
        });

        $errors = [];
        $cancelledIds = [];

        foreach ($notCancellable as $order) {
            $errors[] = "Order #{$order->id}: cannot be cancelled (status: {$order->order_status->value}).";
        }

        DB::transaction(function () use ($cancellable, $validated, $userId, &$errors, &$cancelledIds) {
            foreach ($cancellable as $order) {
                foreach ($order->detailOrders as $detail) {
                    $totalMovement = StockMovement::where('reference_type', DetailOrder::class)
                        ->where('reference_id', $detail->id)
                        ->sum('quantity');

                    if ($totalMovement === 0) {
                        continue;
                    }

                    /** @var Cake|null $cake */
                    $cake = Cake::find($detail->cake_id);
                    if (! $cake) {
                        $errors[] = "Order #{$order->id}: cake for detail #{$detail->id} no longer exists.";

                        continue 2;
                    }

                    try {
                        StockMovementService::record(
                            stockable: $cake,
                            quantity: -$totalMovement,
                            type: 'order_cancelled',
                            reference: $detail,
                            note: $validated['reason'],
                            userId: $userId,
                        );
                    } catch (InsufficientStockException $e) {
                        $errors[] = "Stock #{$order->id}: {$e->getMessage()}";

                        continue 2;
                    }
                }

                $order->update(['cancelled_at' => now(), 'order_status' => StatusType::CANCELLED]);
                $cancelledIds[] = $order->id;
            }
        });

        return response()->json([
            'cancelled' => $cancelledIds,
            'not_cancellable' => $notCancellable->pluck('id'),
            'not_found' => $notFound,
            'errors' => $errors,
        ], ($notFound || $errors || $notCancellable->isNotEmpty()) ? 207 : 200);
    }
}
