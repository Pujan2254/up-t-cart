<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
        // Middleware is defined in routes/api.php for Laravel 11
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $orders = QueryBuilder::for(Order::class)
            ->allowedFilters(['merchant_id', 'status', 'date_from', 'date_to'])
            ->allowedIncludes(['lines.variant.product', 'payments', 'shipments'])
            ->when(!$request->user()->isSuperAdmin(), function ($query) use ($request) {
                $query->where('merchant_id', $request->user()->merchant_id);
            })
            ->with(['lines.variant.product', 'merchant'])
            ->latest()
            ->paginate($request->input('per_page', 20));

        return response()->json($orders);
    }

    public function show(string $id)
    {
        $order = Order::with([
            'lines.variant.product',
            'payments',
            'shipments',
            'coupons',
            'merchant',
        ])->findOrFail($id);

        $this->authorize('view', $order);

        return response()->json($order);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => 'required|uuid|exists:merchants,id',
            'lines' => 'required|array|min:1',
            'lines.*.variant_id' => 'required|uuid|exists:variants,id',
            'lines.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|array',
            'shipping_address.name' => 'required|string',
            'shipping_address.postal_code' => 'required|string',
            'shipping_address.address1' => 'required|string',
            'customer_info' => 'required|array',
            'customer_info.name' => 'required|string',
            'customer_info.email' => 'required|email',
            'customer_info.phone' => 'required|string',
            'coupon_code' => 'nullable|string',
            'utm_params' => 'nullable|array',
            'client_id' => 'nullable|string',
        ]);

        try {
            $order = $this->orderService->createOrder($validated);

            return response()->json($order, 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Order creation failed',
                'errors' => ['general' => [$e->getMessage()]],
            ], 409);
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        $this->authorize('update', $order);

        $validated = $request->validate([
            'status' => 'required|in:paid,processing,shipped,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $updated = $this->orderService->updateStatus(
            $order,
            $validated['status'],
            $validated['notes'] ?? null
        );

        return response()->json($updated);
    }
}
