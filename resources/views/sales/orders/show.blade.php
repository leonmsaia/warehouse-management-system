@extends('layouts.admin')

@section('title', 'Sales Order: ' . $salesOrder->order_number)

@section('content')
<div class="mb-4">
    <a href="{{ route('sales.orders.index') }}" class="text-blue-600 hover:text-blue-800">← Back to Sales Orders</a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-4">
    <div class="flex justify-between items-start mb-4">
        <div>
            <h1 class="text-2xl font-bold">Sales Order: {{ $salesOrder->order_number }}</h1>
            <p class="text-gray-500">Customer: {{ $salesOrder->customer->name }}</p>
            <p class="text-gray-500">Warehouse: {{ $salesOrder->warehouse->name }}</p>
        </div>
        <div class="text-right">
            <div class="flex items-center space-x-2">
                <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full 
                    {{ $salesOrder->status == 'DRAFT' ? 'bg-gray-100 text-gray-800' : '' }}
                    {{ in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']) ? 'bg-blue-100 text-blue-800' : '' }}
                    {{ $salesOrder->status == 'SHIPPED' ? 'bg-green-100 text-green-800' : '' }}
                    {{ $salesOrder->status == 'CANCELLED' ? 'bg-red-100 text-red-800' : '' }}">
                    {{ $salesOrder->status }}
                </span>
                <span class="text-gray-400 cursor-help" title="@if($salesOrder->status == 'DRAFT') Borrador: Puede editarse o eliminarse. No reserva stock.@elseif(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED'])) Confirmada: El stock está reservado. Puede cancelarse o completarse.@elseif($salesOrder->status == 'SHIPPED') Enviada: Todos los productos fueron enviados.@elseif($salesOrder->status == 'CANCELLED') Cancelada: La orden fue cancelada y el stock reservado se libera.@endif">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Información Contextual -->
    <div class="mb-4 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-blue-700">
                    @if($salesOrder->status == 'DRAFT')
                        <strong>Estado: Borrador</strong> - Esta orden puede editarse o eliminarse. El stock no está reservado todavía. 
                        Confirme la orden cuando esté lista para procesar.
                    @elseif(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))
                        <strong>Orden preparada</strong> - El saldo pendiente continúa reservado. Podés despachar una parte o cancelar lo pendiente. 
                        Ya no puede editarse.
                    @elseif($salesOrder->status == 'SHIPPED')
                        <strong>Estado: Enviada</strong> - Todos los productos fueron enviados.
                    @elseif($salesOrder->status == 'CANCELLED')
                        <strong>Estado: Cancelada</strong> - Esta orden fue cancelada. El stock reservado ha sido liberado.
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
            <p class="text-sm text-gray-500">Requested Ship Date</p>
            <p class="font-medium">{{ $salesOrder->requested_ship_date->format('Y-m-d') }}</p>
        </div>
        @if(config('wms.legacy_commercial'))
<div>
            <p class="text-sm text-gray-500">Payment Terms</p>
            <p class="font-medium">{{ str_replace('_', ' ', strtoupper($salesOrder->payment_terms)) }}</p>
        </div>
@endif
    </div>

    <div class="flex gap-2">
        @if(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))<a href="{{ route('sales.orders.picking', $salesOrder) }}" class="bg-blue-600 text-white px-4 py-2 rounded">Guía de picking</a>@endif
        @if($salesOrder->status == 'DRAFT')
            <form method="POST" action="{{ route('sales.orders.confirm', $salesOrder) }}">
                @csrf
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('sales.confirm_order') }}
                </button>
            </form>
            <form method="POST" action="{{ route('sales.orders.destroy', $salesOrder) }}" onsubmit="return confirm('{{ __('sales.confirm_delete') }}');">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('common.delete') }}
                </button>
            </form>
        @elseif(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))
            <form id="complete-form" method="POST" action="{{ route('sales.orders.complete', $salesOrder) }}" onsubmit="return confirm('{{ __('sales.confirm_complete') }}');">
                @csrf
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('sales.complete') }}
                </button>
            </form>
            <form method="POST" action="{{ route('sales.orders.cancel', $salesOrder) }}" onsubmit="return confirm('{{ __('sales.confirm_cancel') }}');">
                @csrf
                <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('sales.cancel') }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-bold mb-4">Items</h2>
    @if(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))
    <label class="block mb-3"><input form="complete-form" type="checkbox" name="scan_mode" value="1" @checked(old('scan_mode'))> Verificar productos por código de barras al despachar</label>
    <p class="text-sm text-gray-600 mb-3">Solo se puede despachar stock preparado. Indicá la cantidad a despachar ahora; usá cero para dejar un artículo pendiente. El escaneo opcional verifica el producto, no cuenta unidades.</p>
    @if($errors->any())<p class="text-red-700 mb-3">{{ $errors->first() }}</p>@endif
    @endif
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
@endif
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Shipped</th>
                @if(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))<th>Cantidad a despachar</th><th>Código escaneado</th>@endif
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoiced</th>
@endif
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
@endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($salesOrder->items as $item)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $item->product->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $item->quantity }}</td>
@if(config('wms.legacy_commercial'))
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${{ number_format($item->unit_price, 2) }}</td>
@endif
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $item->quantity_shipped }}</td>
                @if(in_array($salesOrder->status, ['CONFIRMED', 'PARTIALLY_SHIPPED']))<td><input form="complete-form" type="hidden" name="expected_shipped[{{ $item->id }}]" value="{{ $item->quantity_shipped }}"><input form="complete-form" type="number" min="0" step="0.01" required name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id, $readyToShip[$item->id]) }}" aria-label="Cantidad a despachar de {{ $item->product->name }}" class="border rounded p-2 w-28"></td><td><input form="complete-form" onkeydown="if(event.key === 'Enter') event.preventDefault()" name="scan_codes[{{ $item->id }}]" value="{{ old('scan_codes.'.$item->id) }}" aria-label="Código de {{ $item->product->name }}" class="border rounded p-2" autocomplete="off"></td>@endif
@if(config('wms.legacy_commercial'))
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $item->quantity_invoiced }}</td>
@endif
@if(config('wms.legacy_commercial'))
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${{ number_format($item->line_total, 2) }}</td>
@endif
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

