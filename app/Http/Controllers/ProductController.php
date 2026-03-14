<?php

namespace App\Http\Controllers;

use App\Cache\ApiCache;
use App\Http\Resources\DashboardResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductSummaryResource;
use App\Http\Resources\SalesReportItemResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $page = max(1, (int) $request->integer('page', 1));
        $cacheKey = ApiCache::productsIndexPageKey($page);

        $payload = Cache::remember($cacheKey, now()->addMinutes(10), function () {
            $products = Product::query()
                ->with('category:id,name')
                ->select(['id', 'name', 'price', 'stock', 'category_id'])
                ->paginate(15);

            return ProductSummaryResource::collection($products)
                ->response()
                ->getData(true);
        });

        return response()->json($payload);
    }

    public function salesReport()
    {
        $report = OrderItem::query()
            ->with([
                'product:id,name',
                'order:id,customer_id',
                'order.customer:id,name',
            ])
            ->select(['id', 'order_id', 'product_id', 'quantity', 'unit_price'])
            ->paginate(15);

        return SalesReportItemResource::collection($report);
    }

    public function dashboard()
    {
        $payload = Cache::remember(ApiCache::dashboardKey(), now()->addMinutes(10), function () {
            return DashboardResource::make([
                'total_products' => Product::query()->count(),
                'total_orders' => Order::query()->count(),
                'total_revenue' => Order::query()->sum('total_amount'),
                'categories' => Category::query()->get(['id', 'name']),
                'top_products' => Product::query()
                    ->orderByDesc('sold_count')
                    ->limit(5)
                    ->get(['id', 'name', 'description', 'price', 'stock', 'sold_count', 'category_id']),
            ])->resolve();
        });

        return response()->json($payload);
    }

    public function search(Request $request)
    {
        $keyword = $request->input('q');
        $products = Product::where('name', 'LIKE', '%'.$keyword.'%')
            ->orWhere('description', 'LIKE', '%'.$keyword.'%')
            ->get();

        return ProductResource::collection($products);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
        ]);

        $product = Product::create($request->only([
            'name',
            'description',
            'price',
            'stock',
            'category_id',
        ]));

        ApiCache::invalidateProductIndex();
        ApiCache::invalidateDashboard();

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(201);
    }
}
