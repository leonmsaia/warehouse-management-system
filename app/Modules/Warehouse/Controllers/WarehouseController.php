<?php

namespace App\Modules\Warehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Warehouse\Models\Warehouse;
use App\Modules\Warehouse\Models\Location;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class WarehouseController extends Controller
{

    public function index(Request $request): View
    {
        $this->authorize('view warehouses');

        $query = Warehouse::withCount('locations');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $warehouses = $query->paginate(20);

        return view('warehouse.warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        $this->authorize('create warehouses');

        return view('warehouse.warehouses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create warehouses');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:warehouses,code',
            'address' => 'nullable|string',
            'locations' => 'nullable|array',
            'locations.*.code' => 'required|string|max:50|unique:locations,code',
            'locations.*.name' => 'nullable|string|max:255',
            'locations.*.type' => 'required|in:storage,picking,receiving,shipping',
            'locations.*.is_active' => 'nullable|boolean',
        ]);

        $warehouse = Warehouse::create($validated);

        // Create locations if provided
        if ($request->has('locations') && is_array($request->locations)) {
            foreach ($request->locations as $locationData) {
                Location::create([
                    'warehouse_id' => $warehouse->id,
                    'code' => $locationData['code'],
                    'name' => $locationData['name'] ?? null,
                    'type' => $locationData['type'],
                    'status' => isset($locationData['is_active']) && $locationData['is_active'] ? 'active' : 'inactive',
                ]);
            }
        }

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', __('warehouse.created_successfully'));
    }

    public function show(Warehouse $warehouse): View
    {
        $this->authorize('view warehouses');

        $warehouse->load('locations');

        return view('warehouse.warehouses.show', compact('warehouse'));
    }

    public function edit(Warehouse $warehouse): View
    {
        $this->authorize('edit warehouses');

        $warehouse->load('locations');

        return view('warehouse.warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('edit warehouses');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:warehouses,code,' . $warehouse->id,
            'address' => 'nullable|string',
        ]);

        $warehouse->update($validated);

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', __('warehouse.updated_successfully'));
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('delete warehouses');

        $warehouse->delete();

        return redirect()->route('warehouses.index')
            ->with('success', 'Warehouse deleted successfully.');
    }
}

