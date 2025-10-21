<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Variant;
use Illuminate\Http\Request;

class VariantController extends Controller
{
    public function index(string $productId)
    {
        $product = Product::findOrFail($productId);
        $variants = $product->variants()->with('inventoryItems')->get();

        return response()->json($variants);
    }

    public function store(Request $request, string $productId)
    {
        $product = Product::findOrFail($productId);

        $validated = $request->validate([
            'sku' => 'required|string|unique:variants,sku',
            'title' => 'sometimes|string|max:255',
            'option1_name' => 'nullable|string|max:100',
            'option1_value' => 'nullable|string|max:100',
            'option2_name' => 'nullable|string|max:100',
            'option2_value' => 'nullable|string|max:100',
            'option3_name' => 'nullable|string|max:100',
            'option3_value' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'cost_per_item' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'weight_unit' => 'nullable|in:g,kg,lb,oz',
            'requires_shipping' => 'sometimes|boolean',
            'taxable' => 'sometimes|boolean',
        ]);

        $validated['product_id'] = $product->id;

        $variant = Variant::create($validated);

        return response()->json($variant, 201);
    }

    public function update(Request $request, string $id)
    {
        $variant = Variant::findOrFail($id);

        $validated = $request->validate([
            'sku' => 'sometimes|string|unique:variants,sku,' . $id,
            'title' => 'sometimes|string|max:255',
            'option1_name' => 'nullable|string|max:100',
            'option1_value' => 'nullable|string|max:100',
            'option2_name' => 'nullable|string|max:100',
            'option2_value' => 'nullable|string|max:100',
            'option3_name' => 'nullable|string|max:100',
            'option3_value' => 'nullable|string|max:100',
            'price' => 'sometimes|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'cost_per_item' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'weight_unit' => 'nullable|in:g,kg,lb,oz',
            'requires_shipping' => 'sometimes|boolean',
            'taxable' => 'sometimes|boolean',
        ]);

        $variant->update($validated);

        return response()->json($variant);
    }

    public function destroy(string $id)
    {
        $variant = Variant::findOrFail($id);
        $variant->delete();

        return response()->json(null, 204);
    }
}
