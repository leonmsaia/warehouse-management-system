<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductAttribute;
use App\Modules\Catalog\Models\ProductAttributeValue;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductAttributeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view products');

        $query = ProductAttribute::with('values');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $attributes = $query->orderBy('sort_order')->orderBy('name')->paginate(20);

        return view('catalog.attributes.index', compact('attributes'));
    }

    public function create(): View
    {
        $this->authorize('create products');
        return view('catalog.attributes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create products');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'sort_order' => 'integer|min:0',
            'values' => 'nullable|array',
            'values.*' => 'string|max:255',
        ]);

        $attribute = ProductAttribute::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_required' => $validated['is_required'] ?? false,
            'is_filterable' => $validated['is_filterable'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Create attribute values
        if (!empty($validated['values'])) {
            foreach ($validated['values'] as $index => $value) {
                if (!empty($value)) {
                    ProductAttributeValue::create([
                        'attribute_id' => $attribute->id,
                        'value' => $value,
                        'sort_order' => $index,
                    ]);
                }
            }
        }

        return redirect()->route('attributes.index')
            ->with('success', __('attributes.created_successfully'));
    }

    public function edit(ProductAttribute $attribute): View
    {
        $this->authorize('edit products');
        $attribute->load('values');
        return view('catalog.attributes.edit', compact('attribute'));
    }

    public function update(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        $this->authorize('edit products');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'sort_order' => 'integer|min:0',
            'values' => 'nullable|array',
            'values.*' => 'string|max:255',
            'value_ids' => 'nullable|array',
            'value_ids.*' => 'exists:product_attribute_values,id',
        ]);

        $attribute->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_required' => $validated['is_required'] ?? false,
            'is_filterable' => $validated['is_filterable'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Update existing values
        if (!empty($validated['value_ids'])) {
            foreach ($validated['value_ids'] as $index => $valueId) {
                if (isset($validated['values'][$index])) {
                    ProductAttributeValue::where('id', $valueId)
                        ->where('attribute_id', $attribute->id)
                        ->update(['value' => $validated['values'][$index], 'sort_order' => $index]);
                }
            }
        }

        // Create new values
        if (!empty($validated['values'])) {
            $existingCount = count($validated['value_ids'] ?? []);
            foreach (array_slice($validated['values'], $existingCount) as $index => $value) {
                if (!empty($value)) {
                    ProductAttributeValue::create([
                        'attribute_id' => $attribute->id,
                        'value' => $value,
                        'sort_order' => $existingCount + $index,
                    ]);
                }
            }
        }

        return redirect()->route('attributes.index')
            ->with('success', __('attributes.updated_successfully'));
    }

    public function destroy(ProductAttribute $attribute): RedirectResponse
    {
        $this->authorize('delete products');

        $attribute->delete();

        return redirect()->route('attributes.index')
            ->with('success', __('attributes.deleted_successfully'));
    }

    public function addValue(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        $this->authorize('edit products');

        $validated = $request->validate([
            'value' => 'required|string|max:255',
            'color_code' => 'nullable|string|max:7',
        ]);

        ProductAttributeValue::create([
            'attribute_id' => $attribute->id,
            'value' => $validated['value'],
            'color_code' => $validated['color_code'] ?? null,
            'sort_order' => $attribute->values()->max('sort_order') + 1,
        ]);

        return redirect()->back()
            ->with('success', __('attributes.value_added_successfully'));
    }

    public function deleteValue(ProductAttributeValue $value): RedirectResponse
    {
        $this->authorize('edit products');

        $value->delete();

        return redirect()->back()
            ->with('success', __('attributes.value_deleted_successfully'));
    }
}

