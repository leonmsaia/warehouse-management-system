@extends('layouts.admin')

@section('title', __('sales.shipments'))

@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-bold">{{ __('sales.shipments') }}</h1>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b">
        <form method="GET" action="{{ route('sales.shipments.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('sales.search_placeholder') }}" class="flex-1 border rounded px-3 py-2">
            <select name="status" class="border rounded px-3 py-2">
                <option value="">{{ __('sales.all_status') }}</option>
                <option value="DRAFT" {{ request('status') == 'DRAFT' ? 'selected' : '' }}>{{ __('sales.draft') }}</option>
                <option value="PICKING" {{ request('status') == 'PICKING' ? 'selected' : '' }}>Picking</option>
                <option value="SHIPPED" {{ request('status') == 'SHIPPED' ? 'selected' : '' }}>{{ __('sales.shipped') }}</option>
                <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>{{ __('sales.cancelled') }}</option>
            </select>
            <button type="submit" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">{{ __('common.filter') }}</button>
            <a href="{{ route('sales.shipments.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">{{ __('common.clear') }}</a>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('sales.shipment_number') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('sales.sales_orders') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('sales.customer') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.warehouse') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('sales.ship_date') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('sales.status') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($shipments as $shipment)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $shipment->shipment_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $shipment->salesOrder->order_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $shipment->salesOrder->customer->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $shipment->warehouse->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $shipment->ship_date ? $shipment->ship_date->format('Y-m-d') : '-' }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        {{ $shipment->status == 'DRAFT' ? 'bg-gray-100 text-gray-800' : '' }}
                        {{ $shipment->status == 'PICKING' ? 'bg-yellow-100 text-yellow-800' : '' }}
                        {{ $shipment->status == 'SHIPPED' ? 'bg-green-100 text-green-800' : '' }}
                        {{ $shipment->status == 'CANCELLED' ? 'bg-red-100 text-red-800' : '' }}">
                        {{ $shipment->status }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('sales.shipments.show', $shipment) }}" class="text-blue-600 hover:text-blue-900">{{ __('common.view') }}</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-4 text-center text-gray-500">{{ __('sales.no_shipments_found') }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4">
        {{ $shipments->links() }}
    </div>
</div>
@endsection

