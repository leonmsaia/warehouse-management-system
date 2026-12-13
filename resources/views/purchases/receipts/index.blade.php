@extends('layouts.admin')

@section('title', __('purchases.receipts'))

@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-bold">{{ __('purchases.receipts') }}</h1>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b">
        <form method="GET" action="{{ route('purchases.receipts.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('purchases.search_placeholder') }}" class="flex-1 border rounded px-3 py-2">
            <select name="status" class="border rounded px-3 py-2">
                <option value="">{{ __('purchases.all_status') }}</option>
                <option value="DRAFT" {{ request('status') == 'DRAFT' ? 'selected' : '' }}>{{ __('purchases.draft') }}</option>
                <option value="RECEIVED" {{ request('status') == 'RECEIVED' ? 'selected' : '' }}>{{ __('purchases.received') }}</option>
                <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>{{ __('purchases.cancelled') }}</option>
            </select>
            <button type="submit" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">{{ __('common.filter') }}</button>
            <a href="{{ route('purchases.receipts.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">{{ __('common.clear') }}</a>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.receipt_number') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.purchase_orders') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.supplier') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.warehouse') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.receipt_date') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.status') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($receipts as $receipt)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $receipt->receipt_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $receipt->purchaseOrder->po_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $receipt->purchaseOrder->supplier->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $receipt->warehouse->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $receipt->receipt_date->format('Y-m-d') }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        {{ $receipt->status == 'DRAFT' ? 'bg-gray-100 text-gray-800' : '' }}
                        {{ $receipt->status == 'RECEIVED' ? 'bg-green-100 text-green-800' : '' }}
                        {{ $receipt->status == 'CANCELLED' ? 'bg-red-100 text-red-800' : '' }}">
                        {{ $receipt->status }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('purchases.receipts.show', $receipt) }}" class="text-blue-600 hover:text-blue-900">{{ __('common.view') }}</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-4 text-center text-gray-500">{{ __('purchases.no_receipts_found') }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4">
        {{ $receipts->links() }}
    </div>
</div>
@endsection

