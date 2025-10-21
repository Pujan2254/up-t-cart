<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function kpi(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => 'sometimes|exists:merchants,id',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
        ]);

        $query = Order::query();

        if (isset($validated['merchant_id'])) {
            $query->where('merchant_id', $validated['merchant_id']);
        }

        if (isset($validated['start_date'])) {
            $query->where('created_at', '>=', $validated['start_date']);
        }

        if (isset($validated['end_date'])) {
            $query->where('created_at', '<=', $validated['end_date']);
        }

        $totalRevenue = $query->where('status', 'completed')->sum('total');
        $totalOrders = $query->count();
        $completedOrders = $query->where('status', 'completed')->count();
        $averageOrderValue = $completedOrders > 0 ? $totalRevenue / $completedOrders : 0;

        $topProducts = DB::table('order_items')
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(subtotal) as total_revenue'))
            ->groupBy('product_id')
            ->orderBy('total_revenue', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'period' => [
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
            ],
            'kpi' => [
                'total_revenue' => $totalRevenue,
                'total_orders' => $totalOrders,
                'completed_orders' => $completedOrders,
                'average_order_value' => round($averageOrderValue, 2),
                'conversion_rate' => $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100, 2) : 0,
            ],
            'top_products' => $topProducts,
        ]);
    }
}
