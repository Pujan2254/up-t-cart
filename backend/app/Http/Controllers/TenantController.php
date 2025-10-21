<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Merchant::query()
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->paginate(15);

        return response()->json($tenants);
    }

    public function show(string $id)
    {
        $tenant = Merchant::findOrFail($id);
        return response()->json($tenant);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:merchants,slug',
            'email' => 'required|email|unique:merchants,email',
            'status' => 'sometimes|in:active,inactive,suspended',
            'settings' => 'sometimes|array',
        ]);

        $tenant = Merchant::create($validated);

        return response()->json($tenant, 201);
    }

    public function update(Request $request, string $id)
    {
        $tenant = Merchant::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:merchants,slug,' . $id,
            'email' => 'sometimes|email|unique:merchants,email,' . $id,
            'status' => 'sometimes|in:active,inactive,suspended',
            'settings' => 'sometimes|array',
        ]);

        $tenant->update($validated);

        return response()->json($tenant);
    }

    public function destroy(string $id)
    {
        $tenant = Merchant::findOrFail($id);
        $tenant->delete();

        return response()->json(null, 204);
    }
}
