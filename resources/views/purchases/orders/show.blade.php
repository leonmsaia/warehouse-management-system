@extends('layouts.admin')

@section('title', __('purchases.order_number') . ': ' . $purchaseOrder->po_number)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('purchases.order_number') }}: {{ $purchaseOrder->po_number }}</h1>
    <a href="{{ route('purchases.orders.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
        {{ __('common.back') }}
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Order Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('purchases.purchase_orders') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.supplier') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $purchaseOrder->supplier->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.warehouse') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $purchaseOrder->warehouse->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('purchases.expected_date') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $purchaseOrder->expected_date?->format('Y-m-d') ?? '-' }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $purchaseOrder->status === 'RECEIVED' ? 'bg-green-100 text-green-800' : ($purchaseOrder->status === 'CANCELLED' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                    {{ str_replace('_', ' ', strtoupper($purchaseOrder->status)) }}
                </span>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('common.actions') }}</h2>
        
        <div class="space-y-2">
            @if($purchaseOrder->status === 'DRAFT')
                <form method="POST" action="{{ route('purchases.orders.confirm', $purchaseOrder) }}">
                    @csrf
                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-md" title="Confirma la orden y la envía al proveedor. Ya no podrá editarse.">
                        {{ __('purchases.confirm_order') }}
                    </button>
                </form>
                <p class="text-xs text-gray-500 mb-2">Confirma la orden y la envía al proveedor</p>
                
                <form method="POST" action="{{ route('purchases.orders.cancel', $purchaseOrder) }}">
                    @csrf
                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded-md" title="Cancela la orden. No se procesará.">
                        {{ __('purchases.cancel_order') }}
                    </button>
                </form>
                <p class="text-xs text-gray-500">Cancela la orden permanentemente</p>
            @elseif(in_array($purchaseOrder->status, ['CONFIRMED', 'PARTIALLY_RECEIVED']))
                <form method="POST" action="{{ route('purchases.orders.create-receipt', $purchaseOrder) }}">
                    @csrf
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-md" title="Crea una recepción para registrar el ingreso de productos al almacén. Actualiza el stock automáticamente.">
                        {{ __('purchases.create_receipt') }}
                    </button>
                </form>
                <p class="text-xs text-gray-500">Registra el ingreso de productos al almacén</p>
            @endif

            @if(config('wms.legacy_commercial') && in_array($purchaseOrder->status, ['RECEIVED', 'PARTIALLY_RECEIVED']))
                <form method="POST" action="{{ route('purchases.orders.create-bill', $purchaseOrder) }}">
                    @csrf
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md" title="Registra la factura del proveedor asociada a esta orden para control contable.">
                        {{ __('purchases.create_bill') }}
                    </button>
                </form>
                <p class="text-xs text-gray-500">Registra la factura del proveedor</p>
            @endif
        </div>
    </div>
    
    <!-- Información Contextual -->
    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded mb-6">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-blue-700">
                    @if($purchaseOrder->status === 'DRAFT')
                        <strong>Estado: Borrador</strong> - Esta orden puede editarse. Confirme cuando esté lista para enviar al proveedor.
                    @elseif($purchaseOrder->status === 'CONFIRMED')
                        <strong>Estado: Confirmada</strong> - La orden fue enviada al proveedor. Cree una recepción cuando llegue la mercancía.
                    @elseif($purchaseOrder->status === 'PARTIALLY_RECEIVED')
                        <strong>Estado: Parcialmente Recibida</strong> - Algunos productos ya fueron recibidos. Puede crear más recepciones.
                    @elseif($purchaseOrder->status === 'RECEIVED')
                        <strong>Estado: Recibida</strong> - Todos los productos fueron recibidos.
                    @elseif($purchaseOrder->status === 'CANCELLED')
                        <strong>Estado: Cancelada</strong> - Esta orden fue cancelada y no se procesará.
                    @endif
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Order Items -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('purchases.items') }}</h2>
    
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.sku') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.name') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.location') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.quantity') }}</th>
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('products.cost') }}</th>
@endif
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.total') }}</th>
@endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($purchaseOrder->items as $item)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $item->product->sku }}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">{{ $item->product->name }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $item->location->code ?? '-' }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($item->quantity, 2) }}</td>
@if(config('wms.legacy_commercial'))
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ number_format($item->unit_cost, 2) }}</td>
@endif
@if(config('wms.legacy_commercial'))
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">${{ number_format($item->line_total, 2) }}</td>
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
                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">${{ number_format($purchaseOrder->items->sum('line_total'), 2) }}</td>
            </tr>
        </tfoot>
@endif
    </table>
</div>

<!-- Created Lots -->
@if($purchaseOrder->status === 'RECEIVED' && $purchaseOrder->lots->count() > 0)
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
                @foreach($purchaseOrder->lots as $lot)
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

