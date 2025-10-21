<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $coupons = Coupon::query()
            ->when($request->merchant_id, fn($q) => $q->where('merchant_id', $request->merchant_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->paginate(15);

        return response()->json($coupons);
    }

    public function show(string $id)
    {
        $coupon = Coupon::findOrFail($id);
        return response()->json($coupon);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => 'required|exists:merchants,id',
            'code' => 'required|string|unique:coupons,code',
            'type' => 'required|in:percentage,fixed_amount,free_shipping',
            'value' => 'required|numeric|min:0',
            'minimum_purchase_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_customer' => 'nullable|integer|min:1',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'status' => 'sometimes|in:active,inactive,expired',
        ]);

        $coupon = Coupon::create($validated);

        return response()->json($coupon, 201);
    }

    public function update(Request $request, string $id)
    {
        $coupon = Coupon::findOrFail($id);

        $validated = $request->validate([
            'code' => 'sometimes|string|unique:coupons,code,' . $id,
            'type' => 'sometimes|in:percentage,fixed_amount,free_shipping',
            'value' => 'sometimes|numeric|min:0',
            'minimum_purchase_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_customer' => 'nullable|integer|min:1',
            'starts_at' => 'sometimes|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'status' => 'sometimes|in:active,inactive,expired',
        ]);

        $coupon->update($validated);

        return response()->json($coupon);
    }

    public function destroy(string $id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();

        return response()->json(null, 204);
    }

    public function validate(Request $request, string $code)
    {
        $validated = $request->validate([
            'merchant_id' => 'required|exists:merchants,id',
            'cart_total' => 'required|numeric|min:0',
        ]);

        $coupon = Coupon::where('code', $code)
            ->where('merchant_id', $validated['merchant_id'])
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where(fn($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->first();

        if (!$coupon) {
            return response()->json(['valid' => false, 'message' => 'Invalid or expired coupon'], 404);
        }

        if ($coupon->minimum_purchase_amount && $validated['cart_total'] < $coupon->minimum_purchase_amount) {
            return response()->json([
                'valid' => false,
                'message' => "Minimum purchase amount of {$coupon->minimum_purchase_amount} required"
            ], 400);
        }

        if ($coupon->usage_limit && $coupon->times_used >= $coupon->usage_limit) {
            return response()->json(['valid' => false, 'message' => 'Coupon usage limit exceeded'], 400);
        }

        $discount = match ($coupon->type) {
            'percentage' => ($validated['cart_total'] * $coupon->value) / 100,
            'fixed_amount' => $coupon->value,
            'free_shipping' => 0, // Shipping discount handled separately
            default => 0,
        };

        return response()->json([
            'valid' => true,
            'coupon' => $coupon,
            'discount_amount' => $discount,
        ]);
    }
}
