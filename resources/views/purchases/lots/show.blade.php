@extends('layouts.admin')

@section('title', __('lots.lot_number') . ': ' . $lot->lot_number)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('lots.lot_number') }}: {{ $lot->lot_number }}</h1>
    <a href="{{ route('purchases.lots.label', $lot) }}" class="bg-gray-200 px-4 py-2 rounded">Imprimir etiqueta</a>
    <a href="{{ route('purchases.lots.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
        {{ __('common.back') }}
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Lot Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('lots.title') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.lot_number') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $lot->lot_number }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.purchase_order') }}:</span>
                <a href="{{ route('purchases.orders.show', $lot->purchase_order_id) }}" class="ml-2 text-sm text-indigo-600 hover:text-indigo-900">{{ $lot->purchaseOrder->po_number }}</a>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.receipt') }}:</span>
                @if($lot->receipt)
                    <a href="{{ route('purchases.receipts.show', $lot->receipt_id) }}" class="ml-2 text-sm text-indigo-600 hover:text-indigo-900">{{ $lot->receipt->receipt_number }}</a>
                @else
                    <span class="ml-2 text-sm text-gray-500">-</span>
                @endif
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.product') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $lot->product->name }} ({{ $lot->product->sku }})</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.warehouse') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $lot->warehouse->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.location') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $lot->location->code }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.quantity') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ number_format($lot->quantity, 2) }}</span>
            </div>
            @if(config('wms.legacy_commercial'))
<div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.unit_cost') }}:</span>
                <span class="ml-2 text-sm text-gray-900">${{ number_format($lot->unit_cost, 2) }}</span>
            </div>
@endif
            @if(config('wms.legacy_commercial'))
<div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.total_cost') }}:</span>
                <span class="ml-2 text-sm font-semibold text-gray-900">${{ number_format($lot->total_cost, 2) }}</span>
            </div>
@endif
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.received_date') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $lot->received_date->format('Y-m-d') }}</span>
            </div>
            @if($lot->expiry_date)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('lots.expiry_date') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $lot->expiry_date->format('Y-m-d') }}</span>
                </div>
            @endif
        </div>
    </div>

    @if(config('wms.legacy_commercial'))
    <!-- Payment Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('lots.payment_status') }}</h2>
        
        <div class="space-y-3 mb-4">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.total_cost') }}:</span>
                <span class="ml-2 text-sm font-semibold text-gray-900">${{ number_format($lot->total_cost, 2) }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.paid_amount') }}:</span>
                <span class="ml-2 text-sm text-gray-900">${{ number_format($lot->paid_amount, 2) }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.remaining_amount') }}:</span>
                <span class="ml-2 text-sm font-semibold text-red-600">${{ number_format($lot->remaining_amount, 2) }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('lots.payment_status') }}:</span>
                @if($lot->payment_status === 'PAID')
                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ __('lots.paid') }}</span>
                @elseif($lot->payment_status === 'PARTIAL')
                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ __('lots.partial') }}</span>
                @else
                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ __('lots.pending') }}</span>
                @endif
            </div>
            @if($lot->paid_date)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('lots.paid_date') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $lot->paid_date->format('Y-m-d') }}</span>
                </div>
            @endif
        </div>

        @if(config('wms.legacy_commercial') && $lot->payment_status !== 'PAID')
            <form method="POST" action="{{ route('purchases.lots.payment', $lot) }}" class="border-t pt-4">
                @csrf
                <div class="mb-4">
                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">{{ __('lots.register_payment') }}</label>
                    <input type="number" step="0.01" id="amount" name="amount" value="{{ old('amount', $lot->remaining_amount) }}" min="0.01" max="{{ $lot->remaining_amount }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="mb-4">
                    <label for="payment_date" class="block text-sm font-medium text-gray-700 mb-2">{{ __('lots.paid_date') }}</label>
                    <input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md w-full">
                    {{ __('lots.register_payment') }}
                </button>
            </form>
        @endif
    </div>
    @endif
</div>

@if($lot->notes)
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('lots.notes') }}</h2>
        <p class="text-sm text-gray-700">{{ $lot->notes }}</p>
    </div>
@endif

<!-- Stock Information -->
<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_levels') }}</h2>
    
    @if($lot->balances->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_on_hand') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_reserved') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.qty_available') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($lot->balances as $stock)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($stock->on_hand, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($stock->reserved, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">{{ number_format(($stock->on_hand - $stock->reserved), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="text-sm text-gray-500">{{ __('common.no_records') }}</p>
    @endif
</div>
@endsection

