@extends('layouts.admin')

@section('title', __('lots.title'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('lots.title') }}</h1>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b border-gray-200">
        <form method="GET" action="{{ route('purchases.lots.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('common.search') }}..." class="border rounded-md px-3 py-2 flex-1">
            @if(config('wms.legacy_commercial'))
            <select name="payment_status" class="border rounded-md px-3 py-2">
                <option value="">{{ __('lots.payment_status') }}</option>
                <option value="PENDING" {{ request('payment_status') === 'PENDING' ? 'selected' : '' }}>{{ __('lots.pending') }}</option>
                <option value="PARTIAL" {{ request('payment_status') === 'PARTIAL' ? 'selected' : '' }}>{{ __('lots.partial') }}</option>
                <option value="PAID" {{ request('payment_status') === 'PAID' ? 'selected' : '' }}>{{ __('lots.paid') }}</option>
            </select>
            @endif
            <select name="warehouse_id" class="border rounded-md px-3 py-2">
                <option value="">{{ __('lots.warehouse') }}</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2 rounded-md">
                {{ __('common.search') }}
            </button>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.lot_number') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.product') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.warehouse') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.quantity') }}</th>
@if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.total_cost') }}</th>
@endif
                    @if(config('wms.legacy_commercial'))
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.payment_status') }}</th>
                    @endif
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('lots.received_date') }}</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($lots as $lot)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $lot->lot_number }}</div>
                        <div class="text-sm text-gray-500">{{ $lot->purchaseOrder->po_number }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $lot->product->name }}</div>
                        <div class="text-sm text-gray-500">{{ $lot->product->sku }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $lot->warehouse->name }}</div>
                        <div class="text-sm text-gray-500">{{ $lot->location->code }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ number_format($lot->quantity, 2) }}
                    </td>
                    @if(config('wms.legacy_commercial'))
<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        ${{ number_format($lot->total_cost, 2) }}
                    </td>
@endif
                    @if(config('wms.legacy_commercial'))
<td class="px-6 py-4 whitespace-nowrap">
                        @if($lot->payment_status === 'PAID')
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ __('lots.paid') }}</span>
                        @elseif($lot->payment_status === 'PARTIAL')
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                {{ __('lots.partial') }} ({{ number_format(($lot->paid_amount / $lot->total_cost) * 100, 1) }}%)
                            </span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ __('lots.pending') }}</span>
                        @endif
                    </td>
@endif
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $lot->received_date->format('Y-m-d') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('purchases.lots.show', $lot) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('common.show') }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">{{ __('common.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4 border-t border-gray-200">
        {{ $lots->links() }}
    </div>
</div>
@endsection

