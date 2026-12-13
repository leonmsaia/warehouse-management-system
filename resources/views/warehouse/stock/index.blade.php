@extends('layouts.admin')

@section('title', 'Stock Levels')

@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-bold">Stock</h1>
    <div class="mt-3 flex flex-wrap gap-4"><a class="text-blue-700" href="{{ route('stock.export', request()->only(['warehouse_id', 'product_id', 'search'])) }}">Descargar stock CSV</a><a class="text-blue-700" href="{{ route('stock.movements.export', request()->only(['warehouse_id', 'product_id'])) }}">Descargar movimientos CSV</a></div>
    @if(auth()->user()->can('adjust stock') || auth()->user()->can('transfer stock'))<a href="{{ route('stock.movements.create') }}" class="inline-block mt-3 text-blue-700">Registrar ajuste o transferencia</a>@endif
</div>

<form method="POST" action="{{ route('stock.scan') }}" class="mb-4 flex gap-2">@csrf
<label for="barcode" class="sr-only">Código de barras</label><input id="barcode" name="barcode" autofocus required autocomplete="off" placeholder="Escaneá o ingresá un código de barras" class="border rounded px-3 py-2 w-80"><button class="bg-blue-700 text-white rounded px-4">Buscar código</button>
</form>
@if(session('error'))<p class="text-red-700 mb-4">{{ session('error') }}</p>@endif
@if($expiring->isNotEmpty())<div class="bg-amber-50 rounded p-4 mb-4"><h2 class="font-bold">Lotes vencidos o próximos a vencer (30 días)</h2><ul>@foreach($expiring as $lot)<li>{{ $lot->product_name }} — {{ $lot->lot_number }} — {{ $lot->location_code }} — {{ $lot->on_hand }} — {{ $lot->expiry_date }}</li>@endforeach</ul><p class="text-sm">Se muestran hasta 50 saldos. Los lotes vencidos no se pueden reservar ni despachar.</p></div>@endif
<details class="bg-white rounded-lg shadow p-4 mb-4"><summary class="cursor-pointer font-semibold">Exportar movimientos por fecha</summary>
<form method="GET" action="{{ route('stock.movements.export') }}" class="flex flex-wrap items-end gap-3 mt-3">
@if(request('product_id'))<input type="hidden" name="product_id" value="{{ request('product_id') }}">@endif
<label>Depósito<select name="warehouse_id" class="block border rounded p-2"><option value="">Todos</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
<label>Desde<input type="date" name="from" class="block border rounded p-2"></label><label>Hasta<input type="date" name="to" class="block border rounded p-2"></label>
<button class="bg-blue-700 text-white rounded px-4 py-2">Descargar CSV</button></form></details>
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b">
        <form method="GET" action="{{ route('stock.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por SKU, producto o código de barras..." class="flex-1 border rounded px-3 py-2">
            <select name="warehouse_id" class="border rounded px-3 py-2">
                <option value="">All Warehouses</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                        {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">Filter</button>
            <a href="{{ route('stock.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">Clear</a>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Warehouse</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Existencia total</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reservado</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencido (incluye reservado)</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Habilitado para reservar</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($stocks as $stock)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $stock->product->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $stock->product->sku }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $stock->location->warehouse->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $stock->location->code }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($stock->qty_on_hand, 2) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($stock->qty_reserved, 2) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($stock->expired_quantity, 2) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600">{{ number_format($stock->location->status === 'active' ? $stock->eligible_quantity : 0, 2) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('stock.show', $stock) }}" class="text-blue-600 hover:text-blue-900">View</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="px-6 py-4 text-center text-gray-500">No stock records found</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4">
        {{ $stocks->links() }}
    </div>
</div>
@endsection

