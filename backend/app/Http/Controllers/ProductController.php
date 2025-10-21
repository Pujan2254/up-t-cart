<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

class ProductController extends Controller
{
    public function __construct(protected AuditService $auditService)
    {
        // Middleware is defined in routes/api.php for Laravel 11
    }

    public function index(Request $request)
    {
        $products = QueryBuilder::for(Product::class)
            ->allowedFilters(['merchant_id', 'status', 'category_id'])
            ->allowedIncludes(['variants', 'categories', 'tags', 'mediaAssets'])
            ->with(['variants.inventoryItems', 'mediaAssets'])
            ->published()
            ->paginate($request->input('per_page', 20));

        return response()->json($products);
    }

    public function show(string $id)
    {
        $product = Product::with([
            'variants.inventoryItems.location',
            'categories',
            'tags',
            'mediaAssets',
            'merchant',
        ])->findOrFail($id);

        return response()->json($product);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'merchant_id' => 'required|uuid|exists:merchants,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'tax_class' => 'required|in:standard,reduced,exempt',
            'status' => 'required|in:draft,published,archived',
        ]);

        $product = Product::create($validated);

        $this->auditService->log('created', 'Product', $product->id, null, $product->toArray());

        return response()->json($product->load('variants', 'mediaAssets'), 201);
    }

    public function update(Request $request, string $id)
    {
        $product = Product::findOrFail($id);
        $this->authorize('update', $product);

        $before = $product->toArray();

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'sometimes|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'tax_class' => 'sometimes|in:standard,reduced,exempt',
            'status' => 'sometimes|in:draft,published,archived',
        ]);

        $product->update($validated);

        $this->auditService->log('updated', 'Product', $product->id, $before, $product->fresh()->toArray());

        return response()->json($product->fresh()->load('variants', 'mediaAssets'));
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);
        $this->authorize('delete', $product);

        $before = $product->toArray();

        $product->delete();

        $this->auditService->log('deleted', 'Product', $id, $before, null);

        return response()->noContent();
    }
}
