@extends('layouts.admin')

@section('title', __('sales.create_order'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('sales.create_order') }}</h1>
</div>

@if ($errors->any())
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
        <strong class="font-bold">{{ __('common.error') }}!</strong>
        <span class="block sm:inline">{{ __('common.validation_errors') }}</span>
        <ul class="mt-3 list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('sales.orders.store') }}" class="bg-white rounded-lg shadow p-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div>
            <div class="flex items-center mb-2">
                <input type="checkbox" id="create_new_customer" name="create_new_customer" value="1" {{ old('create_new_customer') ? 'checked' : '' }} class="mr-2">
                <label for="create_new_customer" class="text-sm font-medium text-gray-700">{{ __('sales.create_new_customer') }}</label>
            </div>
            
            <div id="existing-customer-section">
                <label for="customer_id" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ __('sales.customer') }} *
                    <span class="ml-1 text-gray-400 cursor-help" title="Seleccione el cliente para esta orden. Si el cliente no existe, marque 'Crear nuevo cliente'.">
                        <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </label>
                <select name="customer_id" id="customer_id" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">{{ __('common.select') }}...</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Seleccione el cliente o cree uno nuevo</p>
                @error('customer_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div id="new-customer-section" style="display: none;">
                <div class="space-y-4">
                    <div>
                        <label for="customer_name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.name') }} *</label>
                        <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('customer_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="customer_email" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.email') }}</label>
                        <input type="email" name="customer_email" id="customer_email" value="{{ old('customer_email') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('customer_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.phone') }}</label>
                        <input type="text" name="customer_phone" id="customer_phone" value="{{ old('customer_phone') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('customer_phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="customer_tax_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.tax_id') }}</label>
                        <input type="text" name="customer_tax_id" id="customer_tax_id" value="{{ old('customer_tax_id') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('customer_tax_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div>
            <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                {{ __('warehouse.warehouse') }} *
                <span class="ml-1 text-gray-400 cursor-help" title="Seleccione el almacén desde donde se enviarán los productos. El stock se verificará en este almacén.">
                    <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </label>
            <select name="warehouse_id" id="warehouse_id" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">{{ __('common.select') }}...</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Almacén desde donde se enviarán los productos</p>
            @error('warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="requested_ship_date" class="block text-sm font-medium text-gray-700 mb-2">{{ __('sales.requested_ship_date') }} *</label>
            <input type="date" name="requested_ship_date" id="requested_ship_date" value="{{ old('requested_ship_date', now()->format('Y-m-d')) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('requested_ship_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if(config('wms.legacy_commercial'))
            <div>
            <label for="payment_terms" class="block text-sm font-medium text-gray-700 mb-2">{{ __('sales.payment_terms') }} *</label>
            <select name="payment_terms" id="payment_terms" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="cash" {{ old('payment_terms') == 'cash' ? 'selected' : '' }}>{{ __('sales.cash') }}</option>
                <option value="net_7" {{ old('payment_terms') == 'net_7' ? 'selected' : '' }}>{{ __('sales.net_7') }}</option>
                <option value="net_15" {{ old('payment_terms') == 'net_15' ? 'selected' : '' }}>{{ __('sales.net_15') }}</option>
                <option value="net_30" {{ old('payment_terms') == 'net_30' ? 'selected' : '' }}>{{ __('sales.net_30') }}</option>
            </select>
            @error('payment_terms') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
            @endif

        @if(config('wms.legacy_commercial'))
            <div>
            <label for="currency" class="block text-sm font-medium text-gray-700 mb-2">{{ __('sales.currency') }} *</label>
            <input type="text" name="currency" id="currency" value="{{ old('currency', 'USD') }}" maxlength="3" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('currency') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
            @endif
    </div>

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('sales.items') }}</h2>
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
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('common.quantity') }} *</label>
                        <input type="number" step="0.01" name="items[0][quantity]" required min="0.01" class="w-full border rounded-md px-3 py-2">
                    </div>
                    @if(config('wms.legacy_commercial'))
            <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.price') }} *</label>
                        <input type="number" step="0.01" name="items[0][unit_price]" required min="0" class="w-full border rounded-md px-3 py-2">
                    </div>
            @endif
                    @if(config('wms.legacy_commercial'))
            <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('products.tax_rate') }} (%)</label>
                        <input type="number" step="0.01" name="items[0][tax_rate]" min="0" max="100" value="0" class="w-full border rounded-md px-3 py-2">
                    </div>
            @endif
                    @if(config('wms.legacy_commercial'))
            <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('sales.discount') }} (%)</label>
                        <input type="number" step="0.01" name="items[0][discount_percent]" min="0" max="100" value="0" class="w-full border rounded-md px-3 py-2">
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
        <a href="{{ route('sales.orders.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemIndex = 1;

    // Toggle between existing and new customer
    const createNewCustomerCheckbox = document.getElementById('create_new_customer');
    const existingCustomerSection = document.getElementById('existing-customer-section');
    const newCustomerSection = document.getElementById('new-customer-section');
    const customerIdSelect = document.getElementById('customer_id');

    createNewCustomerCheckbox.addEventListener('change', function() {
        if (this.checked) {
            existingCustomerSection.style.display = 'none';
            newCustomerSection.style.display = 'block';
            customerIdSelect.removeAttribute('required');
            document.getElementById('customer_name').setAttribute('required', 'required');
        } else {
            existingCustomerSection.style.display = 'block';
            newCustomerSection.style.display = 'none';
            customerIdSelect.setAttribute('required', 'required');
            document.getElementById('customer_name').removeAttribute('required');
        }
    });

    // Trigger on page load if checkbox is checked
    if (createNewCustomerCheckbox.checked) {
        createNewCustomerCheckbox.dispatchEvent(new Event('change'));
    }

    // Add new item row
    document.getElementById('add-item').addEventListener('click', function() {
        const container = document.getElementById('items-container');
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
            }
        });
        
        container.appendChild(newRow);
        itemIndex++;
    });

    // Auto-fill price and tax when product is selected
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
            const option = e.target.options[e.target.selectedIndex];
            if (option && option.dataset.price) {
                const row = e.target.closest('.item-row');
                const priceInput = row.querySelector('input[name*="[unit_price]"]');
                const taxInput = row.querySelector('input[name*="[tax_rate]"]');
                
                if (priceInput) {
                    priceInput.value = option.dataset.price;
                }
                if (taxInput && option.dataset.tax) {
                    taxInput.value = option.dataset.tax;
                }
            }
        }
    });
});
</script>
@endsection

