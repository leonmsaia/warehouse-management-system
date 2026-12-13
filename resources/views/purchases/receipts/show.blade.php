@extends('layouts.admin')

@section('title', __('purchases.receipts') . ': ' . $receipt->receipt_number)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('purchases.receipts') }}: {{ $receipt->receipt_number }}</h1>
    <div class="flex gap-4">
        @if($receipt->status === 'DRAFT')
            <form id="receive-form" method="POST" action="{{ route('purchases.receipts.receive', $receipt) }}" class="inline">
                @csrf
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-md">
                    {{ __('purchases.receive') }}
                </button>
            </form>
        @elseif($receipt->status === 'RECEIVED' && config('wms.legacy_commercial'))
            <form method="POST" action="{{ route('purchases.receipts.create-bill', $receipt) }}" class="inline">
                @csrf
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                    {{ __('purchases.create_bill') }}
                </button>
            </form>
        @endif
        <a href="{{ route('purchases.receipts.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Receipt Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('purchases.receipts') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.order_number') }}:</span>
                <a href="{{ route('purchases.orders.show', $receipt->purchase_order_id) }}" class="ml-2 text-sm text-indigo-600 hover:text-indigo-900">{{ $receipt->purchaseOrder->po_number }}</a>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.supplier') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $receipt->purchaseOrder->supplier->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.warehouse') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $receipt->warehouse->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $receipt->status === 'RECEIVED' ? 'bg-green-100 text-green-800' : ($receipt->status === 'CANCELLED' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                    {{ strtoupper($receipt->status) }}
                </span>
            </div>
            @if($receipt->receipt_date)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('purchases.receive_date') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $receipt->receipt_date->format('Y-m-d') }}</span>
                </div>
            @endif
            @if($receipt->received_at)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('purchases.received_at') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $receipt->received_at->format('Y-m-d H:i') }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Purchase Order Summary -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('purchases.purchase_orders') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.order_number') }}:</span>
                <a href="{{ route('purchases.orders.show', $receipt->purchase_order_id) }}" class="ml-2 text-sm text-indigo-600 hover:text-indigo-900">{{ $receipt->purchaseOrder->po_number }}</a>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.expected_date') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $receipt->purchaseOrder->expected_date?->format('Y-m-d') ?? '-' }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $receipt->purchaseOrder->status === 'RECEIVED' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                    {{ str_replace('_', ' ', strtoupper($receipt->purchaseOrder->status)) }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Items -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('purchases.items') }}</h2>
    @if($receipt->status === 'DRAFT')<p class="mb-4 text-sm text-gray-600">Indicá la cantidad recibida ahora; usá cero para dejar un artículo pendiente. El escaneo verifica el producto, no cuenta unidades.</p><label class="block mb-4"><input form="receive-form" type="checkbox" name="scan_mode" value="1" @checked(old('scan_mode'))> Verificar productos por código de barras</label>@endif
    @if($errors->any())<div class="mb-4 text-red-700">{{ $errors->first() }}</div>@endif
    
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.sku') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.name') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.location') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.quantity') }}</th>
                @if($receipt->status === 'DRAFT')<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencimiento del lote (opcional)</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Código escaneado</th>@endif
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.cost') }}</th>
@endif
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.total') }}</th>
@endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($receipt->items as $item)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $item->product->sku }}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item->product->name }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $item->location->code }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        @if($receipt->status === 'DRAFT')
                            <input aria-label="Cantidad a recibir de {{ $item->product->name }}" form="receive-form" type="number" min="0" step="0.01" required name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id, $item->quantity) }}" class="w-28 border rounded p-2">
                        @else {{ number_format($item->quantity, 2) }} @endif
                    </td>
                    @if($receipt->status === 'DRAFT')<td class="px-6 py-4"><input aria-label="Vencimiento de {{ $item->product->name }}" form="receive-form" type="date" name="expiry_dates[{{ $item->id }}]" value="{{ old('expiry_dates.'.$item->id) }}" class="border rounded p-2"></td><td><input form="receive-form" onkeydown="if(event.key === 'Enter') event.preventDefault()" name="scan_codes[{{ $item->id }}]" value="{{ old('scan_codes.'.$item->id) }}" aria-label="Código de {{ $item->product->name }}" class="border rounded p-2" autocomplete="off"></td>@endif
@if(config('wms.legacy_commercial'))
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ number_format($item->unit_cost, 2) }}</td>
@endif
                </tr>
            @endforeach
        </tbody>
@if(config('wms.legacy_commercial'))
        <tfoot class="bg-gray-50">
            <tr>
@if(config('wms.legacy_commercial'))
                <td colspan="5" class="px-6 py-4 text-right text-sm font-semibold text-gray-900">{{ __('common.total') }}:</td>
@endif
                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">${{ number_format($receipt->items->sum('total'), 2) }}</td>
            </tr>
        </tfoot>
@endif
    </table>
</div>

<!-- Created Lots -->
@if($receipt->status === 'RECEIVED' && $receipt->lots->count() > 0)
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('lots.title') }}</h2>
        
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.lot_number') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.name') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.quantity') }}</th>
@if(config('wms.legacy_commercial'))
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.total_cost') }}</th>
@endif
                    @if(config('wms.legacy_commercial'))
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.payment_status') }}</th>
                    @endif
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($receipt->lots as $lot)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $lot->lot_number }}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $lot->product->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($lot->quantity, 2) }}</td>
@if(config('wms.legacy_commercial'))
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ number_format($lot->total_cost, 2) }}</td>
@endif
                        @if(config('wms.legacy_commercial'))
<td class="px-6 py-4 whitespace-nowrap">
                            @if($lot->payment_status === 'PAID')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ __('lots.paid') }}</span>
                            @elseif($lot->payment_status === 'PARTIAL')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ __('lots.partial') }}</span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ __('lots.pending') }}</span>
                            @endif
                        </td>
@endif
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('purchases.lots.show', $lot) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('common.show') }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection

