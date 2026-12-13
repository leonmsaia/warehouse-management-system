<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductTag;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductTagController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view products');

        $query = ProductTag::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tags = $query->withCount('products')->orderBy('name')->paginate(20);

        return view('catalog.tags.index', compact('tags'));
    }

    public function create(): View
    {
        $this->authorize('create products');
        return view('catalog.tags.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create products');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:product_tags,name',
            'description' => 'nullable|string',
        ]);

        ProductTag::create($validated);

        return redirect()->route('tags.index')
            ->with('success', __('tags.created_successfully'));
    }

    public function edit(ProductTag $tag): View
    {
        $this->authorize('edit products');
        return view('catalog.tags.edit', compact('tag'));
    }

    public function update(Request $request, ProductTag $tag): RedirectResponse
    {
        $this->authorize('edit products');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:product_tags,name,' . $tag->id,
            'description' => 'nullable|string',
        ]);

        $tag->update($validated);

        return redirect()->route('tags.index')
            ->with('success', __('tags.updated_successfully'));
    }

    public function destroy(ProductTag $tag): RedirectResponse
    {
        $this->authorize('delete products');

        $tag->delete();

        return redirect()->route('tags.index')
            ->with('success', __('tags.deleted_successfully'));
    }
}

