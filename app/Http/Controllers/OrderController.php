<?php

namespace App\Http\Controllers;

use App\Cache\ApiCache;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = DB::transaction(function () use ($request) {
            $totalAmount = 0;

            $order = Order::query()->create([
                'customer_id' => $request->integer('customer_id'),
                'total_amount' => 0,
                'status' => 'pending',
            ]);

            foreach ($request->input('items', []) as $item) {
                $product = Product::query()->lockForUpdate()->find($item['product_id']);

                if ($product === null || $product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Product {$item['product_id']} is unavailable or has insufficient stock."],
                    ]);
                }

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);

                $product->decrement('stock', $item['quantity']);
                $product->increment('sold_count', $item['quantity']);

                $totalAmount += (float) $product->price * $item['quantity'];
            }

            $order->update(['total_amount' => $totalAmount]);

            return $order->fresh();
        });

        ApiCache::invalidateProductIndex();
        ApiCache::invalidateDashboard();

        return response()->json($order, 201);
    }

    public function index()
    {
        $orders = Order::query()
            ->with('customer:id,name')
            ->withCount('items')
            ->select(['id', 'customer_id', 'total_amount', 'status', 'created_at'])
            ->latest()
            ->paginate(15);

        $orders->getCollection()->transform(function (Order $order) {
            return [
                'id' => $order->id,
                'customer' => $order->customer?->name,
                'total' => $order->total_amount,
                'status' => $order->status,
                'items_count' => $order->items_count,
                'created_at' => $order->created_at,
            ];
        });

        return response()->json($orders);
    }

    public function filterByStatus(Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,completed,cancelled',
        ]);

        $orders = Order::query()
            ->where('status', $validated['status'])
            ->latest()
            ->paginate(15);

        return response()->json($orders);
    }
}
