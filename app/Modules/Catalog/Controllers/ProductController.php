<?php

namespace App\Modules\Catalog\Controllers;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCategory;
use App\Modules\Catalog\Models\ProductBrand;
use App\Modules\Catalog\Models\ProductTag;
use App\Modules\Catalog\Models\ProductAttribute;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    /**
     * Display a listing of products
     */
    public function index(Request $request): View
    {
        $this->authorize('view products');

        $query = Product::with(['category', 'brand', 'tags']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->has('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->paginate(20);
        $brands = ProductBrand::where('is_active', true)->orderBy('name')->get();
        $categories = ProductCategory::orderBy('name')->get();

        return view('catalog.products.index', compact('products', 'brands', 'categories'));
    }

    /**
     * Show the form for creating a new product
     */
    public function create(): View
    {
        $this->authorize('create products');

        $categories = ProductCategory::orderBy('name')->get();
        $brands = ProductBrand::where('is_active', true)->orderBy('name')->get();
        $tags = ProductTag::orderBy('name')->get();
        $attributes = ProductAttribute::with('values')->orderBy('sort_order')->orderBy('name')->get();

        return view('catalog.products.create', compact('categories', 'brands', 'tags', 'attributes'));
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create products');

        $validated = $request->validate([
            'sku' => 'required|unique:products,sku',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'category_id' => 'nullable|exists:product_categories,id',
            'brand_id' => 'nullable|exists:product_brands,id',
            'unit_of_measure' => 'required|string|max:50',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'min_stock' => 'nullable|integer|min:0',
            'reorder_point' => 'nullable|integer|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:product_tags,id',
            'attributes' => 'nullable|array',
            'attributes.*.attribute_id' => 'exists:product_attributes,id',
            'attributes.*.value_id' => 'exists:product_attribute_values,id',
        ]);

        $productData = $validated;
        unset($productData['tags'], $productData['attributes']);

        $product = Product::create($productData);

        // Attach tags
        if (!empty($validated['tags'])) {
            $product->tags()->attach($validated['tags']);
        }

        // Attach attributes
        if (!empty($validated['attributes'])) {
            foreach ($validated['attributes'] as $attr) {
                if (!empty($attr['attribute_id']) && !empty($attr['value_id'])) {
                    $product->attributes()->attach($attr['attribute_id'], [
                        'attribute_value_id' => $attr['value_id']
                    ]);
                }
            }
        }

        return redirect()->route('products.index')
            ->with('success', __('products.created_successfully'));
    }

    /**
     * Display the specified product
     */
    public function show(Product $product): View
    {
        $this->authorize('view products');

        $product->load(['category', 'brand', 'tags', 'attributes.values', 'stockLevels.location']);
        
        // Load stock movements for this product
        $movements = \App\Modules\Warehouse\Models\StockMovement::where('product_id', $product->id)
            ->with(['fromLocation', 'toLocation', 'user'])
            ->latest()
            ->limit(50)
            ->get();

        return view('catalog.products.show', compact('product', 'movements'));
    }

    /**
     * Show the form for editing the specified product
     */
    public function edit(Product $product): View
    {
        $this->authorize('edit products');

        $product->load(['tags', 'attributes']);
        $categories = ProductCategory::orderBy('name')->get();
        $brands = ProductBrand::where('is_active', true)->orderBy('name')->get();
        $tags = ProductTag::orderBy('name')->get();
        $attributes = ProductAttribute::with('values')->orderBy('sort_order')->orderBy('name')->get();

        return view('catalog.products.edit', compact('product', 'categories', 'brands', 'tags', 'attributes'));
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('edit products');

        $validated = $request->validate([
            'sku' => 'required|unique:products,sku,' . $product->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'barcode' => 'nullable|string|max:255|unique:products,barcode,' . $product->id,
            'category_id' => 'nullable|exists:product_categories,id',
            'brand_id' => 'nullable|exists:product_brands,id',
            'unit_of_measure' => 'required|string|max:50',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'min_stock' => 'nullable|integer|min:0',
            'reorder_point' => 'nullable|integer|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:product_tags,id',
            'attributes' => 'nullable|array',
            'attributes.*.attribute_id' => 'exists:product_attributes,id',
            'attributes.*.value_id' => 'exists:product_attribute_values,id',
        ]);

        $productData = $validated;
        unset($productData['tags'], $productData['attributes']);

        $product->update($productData);

        // Sync tags
        if (isset($validated['tags'])) {
            $product->tags()->sync($validated['tags']);
        }

        // Sync attributes
        if (isset($validated['attributes'])) {
            $product->attributes()->detach();
            foreach ($validated['attributes'] as $attr) {
                if (!empty($attr['attribute_id']) && !empty($attr['value_id'])) {
                    $product->attributes()->attach($attr['attribute_id'], [
                        'attribute_value_id' => $attr['value_id']
                    ]);
                }
            }
        }

        return redirect()->route('products.index')
            ->with('success', __('products.updated_successfully'));
    }

    /**
     * Remove the specified product
     */
    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete products');

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', __('products.deleted_successfully'));
    }
}
