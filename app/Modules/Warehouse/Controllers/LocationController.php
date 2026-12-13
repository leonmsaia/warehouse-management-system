<?php

namespace App\Modules\Warehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Warehouse\Models\Location;
use App\Modules\Warehouse\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class LocationController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorize('create warehouses');

        $warehouseId = $request->get('warehouse_id');
        $warehouse = $warehouseId ? Warehouse::findOrFail($warehouseId) : null;

        return view('warehouse.locations.create', compact('warehouse'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create warehouses');

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'code' => 'required|string|max:50|unique:locations,code',
            'name' => 'nullable|string|max:255',
            'type' => 'required|in:storage,picking,receiving,shipping',
            'is_active' => 'boolean',
        ]);

        Location::create([
            'warehouse_id' => $validated['warehouse_id'],
            'code' => $validated['code'],
            'name' => $validated['name'] ?? null,
            'type' => $validated['type'],
            'status' => $request->has('is_active') && $validated['is_active'] ? 'active' : 'inactive',
        ]);

        return redirect()->route('warehouses.show', $validated['warehouse_id'])
            ->with('success', __('warehouse.location_created_successfully'));
    }

    public function edit(Location $location): View
    {
        $this->authorize('edit warehouses');

        $location->load('warehouse');

        return view('warehouse.locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('edit warehouses');

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:locations,code,' . $location->id,
            'name' => 'nullable|string|max:255',
            'type' => 'required|in:storage,picking,receiving,shipping',
            'is_active' => 'boolean',
        ]);

        $location->update([
            'code' => $validated['code'],
            'name' => $validated['name'] ?? null,
            'type' => $validated['type'],
            'status' => $request->has('is_active') && $validated['is_active'] ? 'active' : 'inactive',
        ]);

        return redirect()->route('warehouses.show', $location->warehouse_id)
            ->with('success', __('warehouse.location_updated_successfully'));
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete warehouses');

        $warehouseId = $location->warehouse_id;
        $location->delete();

        return redirect()->route('warehouses.show', $warehouseId)
            ->with('success', __('warehouse.location_deleted_successfully'));
    }
}

