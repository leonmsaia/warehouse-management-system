@extends('layouts.admin')

@section('title', __('products.edit'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('products.edit') }}</h1>
</div>

<form method="POST" action="{{ route('products.update', $product) }}" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- Basic Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.basic_information') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="sku" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.sku') }} *</label>
                <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('sku') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.name') }} *</label>
                <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="category_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.category') }}</label>
                <select id="category_id" name="category_id" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">{{ __('common.none') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="brand_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.brand') }}</label>
                <select id="brand_id" name="brand_id" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">{{ __('common.none') }}</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="barcode" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.barcode') }}</label>
                <input type="text" id="barcode" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('barcode') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="unit_of_measure" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.unit') }} *</label>
                <input type="text" id="unit_of_measure" name="unit_of_measure" value="{{ old('unit_of_measure', $product->unit_of_measure) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="col-span-2">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.description') }}</label>
                <textarea id="description" name="description" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('description', $product->description) }}</textarea>
            </div>

            <div class="col-span-2">
                <label for="short_description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.short_description') }}</label>
                <textarea id="short_description" name="short_description" rows="2" maxlength="500" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('short_description', $product->short_description) }}</textarea>
            </div>
        </div>
    </div>

    <!-- Pricing -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.pricing') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @if(config('wms.legacy_commercial'))
<div>
                <label for="cost" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.cost') }}</label>
                <input type="number" step="0.01" id="cost" name="cost" value="{{ old('cost', $product->cost) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('cost') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
@endif

            @if(config('wms.legacy_commercial'))
            <div>
                <label for="price" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.price') }} *</label>
                <input type="number" step="0.01" id="price" name="price" value="{{ old('price', $product->price) }}" required min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('price') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            @endif

            @if(config('wms.legacy_commercial'))
            <div>
                <label for="sale_price" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.sale_price') }}</label>
                <input type="number" step="0.01" id="sale_price" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            @endif

            @if(config('wms.legacy_commercial'))
            <div>
                <label for="tax_rate" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.tax_rate') }} (%)</label>
                <input type="number" step="0.01" id="tax_rate" name="tax_rate" value="{{ old('tax_rate', $product->tax_rate) }}" min="0" max="100" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            @endif

            <div>
                <label for="sale_start_date" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.sale_start_date') }}</label>
                <input type="date" id="sale_start_date" name="sale_start_date" value="{{ old('sale_start_date', $product->sale_start_date?->format('Y-m-d')) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="sale_end_date" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.sale_end_date') }}</label>
                <input type="date" id="sale_end_date" name="sale_end_date" value="{{ old('sale_end_date', $product->sale_end_date?->format('Y-m-d')) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>
    </div>

    <!-- Inventory -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.inventory') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="track_inventory" value="1" {{ old('track_inventory', $product->track_inventory) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('products.track_inventory') }}</span>
                </label>
            </div>

            <div>
                <label for="min_stock" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.min_stock') }}</label>
                <input type="number" id="min_stock" name="min_stock" value="{{ old('min_stock', $product->min_stock) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="reorder_point" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.reorder_point') }}</label>
                <input type="number" id="reorder_point" name="reorder_point" value="{{ old('reorder_point', $product->reorder_point) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>
    </div>

    <!-- Physical Attributes -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.physical_attributes') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <label for="weight" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.weight') }} (kg)</label>
                <input type="number" step="0.01" id="weight" name="weight" value="{{ old('weight', $product->weight) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="length" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.length') }} (cm)</label>
                <input type="number" step="0.01" id="length" name="length" value="{{ old('length', $product->length) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="width" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.width') }} (cm)</label>
                <input type="number" step="0.01" id="width" name="width" value="{{ old('width', $product->width) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="height" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.height') }} (cm)</label>
                <input type="number" step="0.01" id="height" name="height" value="{{ old('height', $product->height) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>
    </div>

    <!-- Tags & Attributes -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.tags') }} & {{ __('products.attributes') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.tags') }}</label>
                <div class="border rounded-md p-3 max-h-48 overflow-y-auto">
                    @foreach($tags as $tag)
                        <label class="flex items-center mb-2">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" {{ in_array($tag->id, old('tags', $product->tags->pluck('id')->toArray())) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="ml-2 text-sm text-gray-700">{{ $tag->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.attributes') }}</label>
                <div class="border rounded-md p-3 max-h-48 overflow-y-auto space-y-4">
                    @php
                        $productAttributes = $product->attributes->keyBy('id');
                    @endphp
                    @foreach($attributes as $index => $attribute)
                        <div>
                            <label class="block text-sm font-semibold text-gray-900 mb-1">{{ $attribute->name }}</label>
                            @php
                                $selectedValue = $productAttributes->get($attribute->id)?->pivot->attribute_value_id ?? null;
                            @endphp
                            <select name="attributes[{{ $index }}][attribute_id]" class="attr-select w-full border rounded-md px-2 py-1 text-sm mb-2" data-index="{{ $index }}" onchange="updateAttributeValue(this)">
                                <option value="">{{ __('common.none') }}</option>
                                @foreach($attribute->values as $value)
                                    <option value="{{ $attribute->id }}" data-value-id="{{ $value->id }}" {{ $selectedValue == $value->id ? 'selected' : '' }}>{{ $value->value }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="attributes[{{ $index }}][value_id]" class="attr-value-input" data-index="{{ $index }}" value="{{ $selectedValue }}">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if(config('wms.legacy_commercial'))
    <!-- SEO & Images -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">SEO & {{ __('products.images') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="meta_description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.meta_description') }}</label>
                <textarea id="meta_description" name="meta_description" rows="2" maxlength="255" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('meta_description', $product->meta_description) }}</textarea>
            </div>

            <div>
                <label for="meta_keywords" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.meta_keywords') }}</label>
                <input type="text" id="meta_keywords" name="meta_keywords" value="{{ old('meta_keywords', $product->meta_keywords) }}" placeholder="keyword1, keyword2, keyword3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="featured_image" class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.featured_image') }} (URL)</label>
                <input type="text" id="featured_image" name="featured_image" value="{{ old('featured_image', $product->featured_image) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>
    </div>

    @endif

    <!-- Status & Options -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('common.status') }} & {{ __('products.options') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('common.active') }}</span>
                </label>
            </div>

            @if(config('wms.legacy_commercial'))
<div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('products.is_featured') }}</span>
                </label>
            </div>
@endif

            @if(config('wms.legacy_commercial'))
<div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_virtual" value="1" {{ old('is_virtual', $product->is_virtual) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('products.is_virtual') }}</span>
                </label>
            </div>
@endif

            @if(config('wms.legacy_commercial'))
<div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_downloadable" value="1" {{ old('is_downloadable', $product->is_downloadable) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('products.is_downloadable') }}</span>
                </label>
            </div>
@endif
        </div>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-4">
        <a href="{{ route('products.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.update') }}
        </button>
    </div>
</form>

<script>
function updateAttributeValue(select) {
    const index = select.dataset.index;
    const selectedOption = select.options[select.selectedIndex];
    const valueId = selectedOption.dataset.valueId || '';
    const valueInput = document.querySelector(`.attr-value-input[data-index="${index}"]`);
    if (valueInput) {
        valueInput.value = valueId;
    }
}
</script>
@endsection

