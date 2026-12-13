@extends('layouts.admin')

@section('title', __('purchases.purchase_orders'))

@section('content')
<div class="mb-4 flex justify-between items-center">
    <h1 class="text-2xl font-bold">{{ __('purchases.purchase_orders') }}</h1>
    <div class="flex space-x-3">
        <a href="{{ route('purchases.orders.help') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Ayuda
        </a>
        <a href="{{ route('purchases.orders.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            {{ __('purchases.create_order') }}
        </a>
    </div>
</div>

<!-- Ayuda Desplegable -->
<div class="mb-6 bg-white rounded-lg shadow">
    <button type="button" id="helpToggle" class="w-full flex justify-between items-center p-4 text-left hover:bg-gray-50 transition">
        <div class="flex items-center">
            <svg class="w-5 h-5 text-indigo-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="font-semibold text-gray-900">Ayuda - {{ __('purchases.purchase_orders') }}</span>
        </div>
        <svg id="helpIcon" class="w-5 h-5 text-gray-500 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    <div id="helpContent" class="hidden border-t border-gray-200">
        <div class="p-6 space-y-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-3">Flujo de Trabajo</h2>
                <ol class="list-decimal list-inside space-y-2 text-gray-700">
                    <li><strong>DRAFT:</strong> Crear orden de compra</li>
                    <li><strong>CONFIRMED:</strong> Confirmar y enviar al proveedor</li>
                    <li><strong>RECEIPT:</strong> Registrar recepción de mercancía</li>
                    <li><strong>LOTS:</strong> Control de lotes si aplica</li>
                </ol>
            </div>
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                <p class="text-sm text-blue-700">
                    <strong>Consejo:</strong> Registre recepciones tan pronto como llegue la mercancía para mantener stock actualizado.
                </p>
            </div>
            <div class="pt-2 border-t border-gray-200">
                <a href="{{ route('purchases.orders.help') }}" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center">
                    Ver documentación completa
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b">
        <form method="GET" action="{{ route('purchases.orders.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('purchases.search_placeholder') }}" class="flex-1 border rounded px-3 py-2">
            <select name="status" class="border rounded px-3 py-2">
                <option value="">{{ __('purchases.all_status') }}</option>
                <option value="DRAFT" {{ request('status') == 'DRAFT' ? 'selected' : '' }}>{{ __('purchases.draft') }}</option>
                <option value="CONFIRMED" {{ request('status') == 'CONFIRMED' ? 'selected' : '' }}>{{ __('purchases.confirmed') }}</option>
                <option value="PARTIALLY_RECEIVED" {{ request('status') == 'PARTIALLY_RECEIVED' ? 'selected' : '' }}>{{ __('purchases.partially_received') }}</option>
                <option value="RECEIVED" {{ request('status') == 'RECEIVED' ? 'selected' : '' }}>{{ __('purchases.received') }}</option>
                <option value="CANCELLED" {{ request('status') == 'CANCELLED' ? 'selected' : '' }}>{{ __('purchases.cancelled') }}</option>
            </select>
            <button type="submit" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">{{ __('common.filter') }}</button>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.order_number') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.supplier') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.warehouse') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.expected_date') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('purchases.status') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($orders as $order)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $order->po_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $order->supplier->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $order->warehouse->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $order->expected_date->format('Y-m-d') }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        {{ $order->status == 'DRAFT' ? 'bg-gray-100 text-gray-800' : '' }}
                        {{ $order->status == 'CONFIRMED' ? 'bg-blue-100 text-blue-800' : '' }}
                        {{ $order->status == 'RECEIVED' ? 'bg-green-100 text-green-800' : '' }}
                        {{ $order->status == 'CANCELLED' ? 'bg-red-100 text-red-800' : '' }}">
                        {{ $order->status }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('purchases.orders.show', $order) }}" class="text-blue-600 hover:text-blue-900">{{ __('common.view') }}</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-4 text-center text-gray-500">{{ __('purchases.no_orders_found') }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4">
        {{ $orders->links() }}
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const helpToggle = document.getElementById('helpToggle');
    const helpContent = document.getElementById('helpContent');
    const helpIcon = document.getElementById('helpIcon');
    
    if (helpToggle && helpContent && helpIcon) {
        helpToggle.addEventListener('click', function() {
            const isHidden = helpContent.classList.contains('hidden');
            if (isHidden) {
                helpContent.classList.remove('hidden');
                helpIcon.classList.add('rotate-180');
            } else {
                helpContent.classList.add('hidden');
                helpIcon.classList.remove('rotate-180');
            }
        });
    }
});
</script>
@endpush
@endsection

