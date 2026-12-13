@extends('layouts.admin')

@section('title', __('purchases.create_order'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('purchases.create_order') }}</h1>
</div>

<form method="POST" action="{{ route('purchases.orders.store') }}" class="bg-white rounded-lg shadow p-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div>
            <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('purchases.supplier') }} *</label>
            <select name="supplier_id" id="supplier_id" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ __('common.select') }}...</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                @endforeach
            </select>
            @error('supplier_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('purchases.warehouse') }} *</label>
            <select name="warehouse_id" id="warehouse_id" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ __('common.select') }}...</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                @endforeach
            </select>
            @error('warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="expected_date" class="block text-sm font-medium text-gray-700 mb-2">{{ __('purchases.expected_date') }} *</label>
            <input type="date" name="expected_date" id="expected_date" value="{{ old('expected_date', now()->format('Y-m-d')) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('expected_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('purchases.items') }}</h2>
        <div id="items-container">
            <div class="item-row border rounded-lg p-4 mb-4">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.product') }} *</label>
                        <select name="items[0][product_id]" required class="w-full border rounded-md px-3 py-2 product-select">
                            <option value="">{{ __('common.select') }}...</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.location') }} *</label>
                        <select name="items[0][location_id]" required class="w-full border rounded-md px-3 py-2 location-select" data-warehouse-id="">
                            <option value="">{{ __('common.select') }} {{ __('purchases.warehouse') }} {{ __('common.first') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('common.quantity') }} *</label>
                        <input type="number" step="0.01" name="items[0][quantity]" required min="0.01" class="w-full border rounded-md px-3 py-2">
                    </div>
                    @if(config('wms.legacy_commercial'))
            <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.cost') }} *</label>
                        <input type="number" step="0.01" name="items[0][unit_cost]" required min="0" class="w-full border rounded-md px-3 py-2">
                    </div>
            @endif
                    @if(config('wms.legacy_commercial'))
            <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.tax_rate') }} (%)</label>
                        <input type="number" step="0.01" name="items[0][tax_rate]" min="0" max="100" value="0" class="w-full border rounded-md px-3 py-2">
                    </div>
            @endif
                </div>
            </div>
        </div>
        <button type="button" id="add-item" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
            + {{ __('common.add_item') }}
        </button>
    </div>

    <div class="flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.save') }}
        </button>
        <a href="{{ route('purchases.orders.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const warehouses = @json($warehouses);
    let itemIndex = 1;

    // Update locations when warehouse changes
    document.getElementById('warehouse_id').addEventListener('change', function() {
        const warehouseId = this.value;
        const locationSelects = document.querySelectorAll('.location-select');
        
        locationSelects.forEach(select => {
            select.innerHTML = '<option value="">{{ __('common.select') }}...</option>';
            if (warehouseId) {
                const warehouse = warehouses.find(w => w.id == warehouseId);
                if (warehouse && warehouse.locations) {
                    warehouse.locations.forEach(location => {
                        const option = document.createElement('option');
                        option.value = location.id;
                        option.textContent = location.code + ' - ' + location.name;
                        select.appendChild(option);
                    });
                }
            }
        });
    });

    // Add new item row
    document.getElementById('add-item').addEventListener('click', function() {
        const container = document.getElementById('items-container');
        const warehouseId = document.getElementById('warehouse_id').value;
        const newRow = container.querySelector('.item-row').cloneNode(true);
        
        // Update input names
        newRow.querySelectorAll('input, select').forEach(input => {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/\[\d+\]/, `[${itemIndex}]`));
            }
            if (input.type === 'text' || input.type === 'number') {
                input.value = '';
            } else if (input.tagName === 'SELECT') {
                input.selectedIndex = 0;
                // Reset location select to default message
                if (input.classList.contains('location-select')) {
                    input.innerHTML = '<option value="">{{ __('common.select') }} {{ __('purchases.warehouse') }} {{ __('common.first') }}</option>';
                    // If warehouse is already selected, populate locations
                    if (warehouseId) {
                        const warehouse = warehouses.find(w => w.id == warehouseId);
                        if (warehouse && warehouse.locations) {
                            warehouse.locations.forEach(location => {
                                const option = document.createElement('option');
                                option.value = location.id;
                                option.textContent = location.code + (location.name ? ' - ' + location.name : '');
                                input.appendChild(option);
                            });
                        }
                    }
                }
            }
        });
        
        container.appendChild(newRow);
        itemIndex++;
    });
});
</script>
@endsection

