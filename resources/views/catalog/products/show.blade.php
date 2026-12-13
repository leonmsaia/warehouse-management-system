@extends('layouts.admin')

@section('title', __('products.product_details') . ': ' . $product->name)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('products.product_details') }}: {{ $product->name }}</h1>
    <div class="flex gap-4">
        <a href="{{ route('products.label', $product) }}" class="bg-gray-200 px-4 py-2 rounded">Imprimir etiqueta</a>
        <a href="{{ route('products.edit', $product) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.edit') }}
        </a>
        <a href="{{ route('products.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Basic Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.basic_information') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.sku') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $product->sku }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.name') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $product->name }}</span>
            </div>
            @if($product->description)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('products.description') }}:</span>
                    <p class="ml-2 text-sm text-gray-900 whitespace-pre-line">{{ $product->description }}</p>
                </div>
            @endif
            @if($product->category)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('products.category') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $product->category->name }}</span>
                </div>
            @endif
            @if($product->brand)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('products.brand') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $product->brand->name }}</span>
                </div>
            @endif
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.unit_of_measure') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $product->unit_of_measure }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $product->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                    {{ $product->is_active ? __('products.active') : __('products.inactive') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Pricing & Inventory -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">Inventario</h2>
        
        <div class="space-y-3">
            @if(config('wms.legacy_commercial'))
<div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.cost') }}:</span>
                <span class="ml-2 text-sm text-gray-900">${{ number_format($product->cost, 2) }}</span>
            </div>
@endif
            @if(config('wms.legacy_commercial'))
<div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.price') }}:</span>
                <span class="ml-2 text-sm text-gray-900">${{ number_format($product->price, 2) }}</span>
            </div>
@endif
            @if(config('wms.legacy_commercial') && $product->sale_price)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('products.sale_price') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">${{ number_format($product->sale_price, 2) }}</span>
                </div>
            @endif
            @if(config('wms.legacy_commercial'))
<div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.tax_rate') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ number_format($product->tax_rate, 2) }}%</span>
            </div>
@endif
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.track_inventory') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $product->track_inventory ? __('common.yes') : __('common.no') }}</span>
            </div>
            @if($product->track_inventory)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('products.min_stock') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $product->min_stock }}</span>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Tags & Attributes -->
@if($product->tags->count() > 0 || $product->attributes->count() > 0)
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('products.tags_attributes') }}</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @if($product->tags->count() > 0)
            <div>
                <h3 class="text-sm font-medium text-gray-500 mb-2">{{ __('products.tags') }}:</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->tags as $tag)
                        <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">{{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        @if($product->attributes->count() > 0)
            <div>
                <h3 class="text-sm font-medium text-gray-500 mb-2">{{ __('products.attributes') }}:</h3>
                <div class="space-y-2">
                    @foreach($product->attributes as $attribute)
                        <div>
                            <span class="text-sm font-medium text-gray-700">{{ $attribute->name }}:</span>
                            <span class="ml-2 text-sm text-gray-600">
                                @php
                                    $values = $product->attributes()->where('product_attributes.id', $attribute->id)->get()->pluck('pivot.attributeValue.value')->filter()->implode(', ');
                                @endphp
                                {{ $values ?: '-' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endif

<!-- Stock Levels -->
@if($product->track_inventory && $product->stockLevels->count() > 0)
<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_levels') }}</h2>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.location') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_on_hand') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_reserved') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_available') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($product->stockLevels as $stock)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $stock->location->name }} ({{ $stock->location->code }})
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($stock->qty_on_hand, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($stock->qty_reserved, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ number_format($stock->qty_available, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Stock Movements History -->
@if($product->track_inventory && isset($movements) && $movements->count() > 0)
<div class="bg-white rounded-lg shadow p-6 mt-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_movements') }}</h2>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.date') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.type') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.from_location') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.to_location') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.quantity') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.user') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.notes') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($movements as $movement)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $movement->created_at->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @php
                                $typeColors = [
                                    'RECEIPT' => 'bg-green-100 text-green-800',
                                    'SHIPMENT' => 'bg-red-100 text-red-800',
                                    'TRANSFER' => 'bg-blue-100 text-blue-800',
                                    'ADJUSTMENT_IN' => 'bg-yellow-100 text-yellow-800',
                                    'ADJUSTMENT_OUT' => 'bg-orange-100 text-orange-800',
                                    'RESERVATION' => 'bg-purple-100 text-purple-800',
                                    'RELEASE' => 'bg-gray-100 text-gray-800',
                                ];
                                $color = $typeColors[$movement->type] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $color }}">
                                {{ $movement->type }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $movement->fromLocation ? $movement->fromLocation->code : '-' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $movement->toLocation ? $movement->toLocation->code : '-' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                            @if(in_array($movement->type, ['RECEIPT', 'ADJUSTMENT_IN', 'TRANSFER']))
                                <span class="text-green-600">+{{ number_format($movement->quantity, 2) }}</span>
                            @elseif(in_array($movement->type, ['SHIPMENT', 'ADJUSTMENT_OUT', 'RESERVATION']))
                                <span class="text-red-600">-{{ number_format($movement->quantity, 2) }}</span>
                            @else
                                {{ number_format($movement->quantity, 2) }}
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $movement->user ? $movement->user->name : '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $movement->notes ?? '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection

