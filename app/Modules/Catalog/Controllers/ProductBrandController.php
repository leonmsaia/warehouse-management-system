<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductBrand;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductBrandController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view products');

        $query = ProductBrand::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $brands = $query->withCount('products')->orderBy('name')->paginate(20);

        return view('catalog.brands.index', compact('brands'));
    }

    public function create(): View
    {
        $this->authorize('create products');
        return view('catalog.brands.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create products');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:product_brands,name',
            'description' => 'nullable|string',
            'logo' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'is_active' => 'boolean',
        ]);

        ProductBrand::create($validated);

        return redirect()->route('brands.index')
            ->with('success', __('brands.created_successfully'));
    }

    public function edit(ProductBrand $brand): View
    {
        $this->authorize('edit products');
        return view('catalog.brands.edit', compact('brand'));
    }

    public function update(Request $request, ProductBrand $brand): RedirectResponse
    {
        $this->authorize('edit products');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:product_brands,name,' . $brand->id,
            'description' => 'nullable|string',
            'logo' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'is_active' => 'boolean',
        ]);

        $brand->update($validated);

        return redirect()->route('brands.index')
            ->with('success', __('brands.updated_successfully'));
    }

    public function destroy(ProductBrand $brand): RedirectResponse
    {
        $this->authorize('delete products');

        $brand->delete();

        return redirect()->route('brands.index')
            ->with('success', __('brands.deleted_successfully'));
    }
}

