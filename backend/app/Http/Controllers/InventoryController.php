<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Variant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function show(string $variantId)
    {
        $variant = Variant::findOrFail($variantId);
        $inventoryItems = $variant->inventoryItems()->with('location')->get();

        return response()->json($inventoryItems);
    }

    public function adjust(Request $request, string $variantId)
    {
        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'quantity_adjustment' => 'required|integer',
            'reason' => 'sometimes|string|max:255',
        ]);

        $variant = Variant::findOrFail($variantId);

        DB::transaction(function () use ($variant, $validated) {
            $inventoryItem = InventoryItem::where('variant_id', $variant->id)
                ->where('location_id', $validated['location_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $inventoryItem->quantity += $validated['quantity_adjustment'];
            $inventoryItem->save();

            // Log the adjustment (optional audit trail)
            \Log::info('Inventory adjusted', [
                'variant_id' => $variant->id,
                'location_id' => $validated['location_id'],
                'adjustment' => $validated['quantity_adjustment'],
                'new_quantity' => $inventoryItem->quantity,
                'reason' => $validated['reason'] ?? 'manual_adjustment',
            ]);
        });

        return response()->json([
            'message' => 'Inventory adjusted successfully',
            'variant_id' => $variantId,
        ]);
    }
}
