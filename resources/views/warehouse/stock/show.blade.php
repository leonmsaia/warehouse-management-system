@extends('layouts.admin')

@section('title', __('warehouse.stock_details'))

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.stock_details') }}</h1>
    <a href="{{ route('stock.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
        {{ __('common.back') }}
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Stock Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_information') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('products.product') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $stock->product->name }} ({{ $stock->product->sku }})</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.warehouse') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $stock->location->warehouse->name }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.location') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $stock->location->name }} ({{ $stock->location->code }})</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.location_type') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ __('warehouse.' . $stock->location->type) }}</span>
            </div>
            @if($stock->lot)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('lots.lot_number') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $stock->lot->lot_number }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Stock Levels -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_levels') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.qty_on_hand') }}:</span>
                <span class="ml-2 text-sm text-gray-900 font-semibold">{{ number_format($stock->qty_on_hand, 2) }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.qty_reserved') }}:</span>
                <span class="ml-2 text-sm text-gray-900 font-semibold">{{ number_format($stock->qty_reserved, 2) }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">Vencido (incluye reservado):</span>
                <span class="ml-2 text-sm text-gray-900">{{ number_format($stock->expired_quantity, 2) }}</span>
            </div><div>
                <span class="text-sm font-medium text-gray-500">Habilitado para reservar:</span>
                <span class="ml-2 text-sm font-semibold text-green-600">{{ number_format($stock->location->status === 'active' ? $stock->eligible_quantity : 0, 2) }}</span>
            </div>
        </div>
    </div>
</div>

@can('adjust stock')
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-xl font-semibold mb-3">Conciliar conteo físico</h2>
    <p class="text-sm mb-3">Contá el stock total de esta ubicación, incluidas las unidades reservadas. El ajuste negativo utiliza saldos disponibles; el positivo queda sin lote identificado.</p>
    @if(session('success'))<p class="text-green-700">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="text-red-700">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('stock.count', $stock) }}" class="space-y-3">@csrf
      <input type="hidden" name="expected_movement" value="{{ $lastMovementId }}"><input type="hidden" name="expected" value="{{ $stock->qty_on_hand }}"><input type="hidden" name="expected_reserved" value="{{ $stock->qty_reserved }}">
      <label class="block">Cantidad contada <input type="number" name="counted" min="0" step="0.01" required class="border rounded p-2"></label>
      <label class="block">Motivo <input type="text" name="reason" minlength="3" maxlength="200" required class="border rounded p-2"></label>
      <button class="bg-blue-700 text-white rounded px-4 py-2">Registrar conteo</button>
    </form>
    @if($counts->isNotEmpty())<h3 class="font-semibold mt-5">Últimos conteos</h3><ul>@foreach($counts as $count)<li>{{ $count->created_at }} — esperado {{ $count->expected_quantity }}, contado {{ $count->counted_quantity }} — {{ $count->user_name ?? 'Usuario eliminado' }} — {{ $count->reason }}</li>@endforeach</ul>@endif
</div>
@endcan
<!-- Stock Movements -->
<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.stock_movements') }}</h2>
    
    @if($stock->movements->count() > 0)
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
                    @foreach($stock->movements as $movement)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $movement->created_at->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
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
                                {{ number_format($movement->quantity, 2) }}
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
    @else
        <p class="text-gray-500 text-center py-8">{{ __('warehouse.no_movements') }}</p>
    @endif
</div>
@endsection

