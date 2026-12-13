@extends('layouts.admin')
@section('title', 'Panel operativo')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><h1 class="text-3xl font-bold text-gray-900">Panel operativo</h1><p class="text-gray-600 mt-1">Hola, {{ auth()->user()->name }}. Acá está el estado del depósito.</p></div>
    @can('view warehouses')<form method="GET" action="{{ route('dashboard') }}" class="flex gap-2"><label class="sr-only" for="warehouse_id">Depósito</label><select id="warehouse_id" name="warehouse_id" class="border rounded px-3 py-2"><option value="">Todos los depósitos</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected($warehouseId == $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select><button class="bg-blue-700 text-white rounded px-4">Filtrar</button></form>@endcan
</div>
<div class="flex flex-wrap gap-3 mb-6">
@can('create products')<a class="text-blue-700 bg-white rounded px-3 py-2 shadow" href="{{ route('products.create') }}">Nuevo producto</a>@endcan
@can('create sales orders')<a class="text-blue-700 bg-white rounded px-3 py-2 shadow" href="{{ route('sales.orders.create') }}">Nueva salida</a>@endcan
@can('create purchase orders')<a class="text-blue-700 bg-white rounded px-3 py-2 shadow" href="{{ route('purchases.orders.create') }}">Nueva entrada</a>@endcan
@can('view stock')<a class="text-blue-700 bg-white rounded px-3 py-2 shadow" href="{{ route('stock.index') }}">Ver stock</a>@endcan
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
@if(isset($summary['outbound']))<a href="{{ route('sales.orders.index') }}" class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-600">Salidas pendientes</p><p class="text-3xl font-bold mt-2">{{ $summary['outbound'] }}</p><p class="text-sm text-blue-700 mt-2">Confirmadas o parciales →</p></a>@endif
@if(isset($summary['inbound']))<a href="{{ route('purchases.orders.index') }}" class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-600">Entradas pendientes</p><p class="text-3xl font-bold mt-2">{{ $summary['inbound'] }}</p><p class="text-sm text-blue-700 mt-2">Confirmadas o parciales →</p></a>@endif
@if(isset($summary['overdue']))<a href="{{ route('purchases.orders.index') }}" class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-600">Entradas demoradas</p><p class="text-3xl font-bold mt-2 text-amber-700">{{ $summary['overdue'] }}</p><p class="text-sm text-gray-600 mt-2">Fecha esperada anterior a hoy</p></a>@endif
@if(isset($summary['receipts']))<a href="{{ route('purchases.receipts.index', ['status'=>'DRAFT']) }}" class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-600">Recepciones en borrador</p><p class="text-3xl font-bold mt-2">{{ $summary['receipts'] }}</p><p class="text-sm text-blue-700 mt-2">Ver recepciones →</p></a>@endif
</div>
@can('view stock')<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
<section class="bg-white rounded-lg shadow p-5"><h2 class="text-xl font-semibold mb-2">Lotes vencidos o próximos a vencer</h2><p class="text-sm text-gray-500 mb-4">Saldos con existencia, hasta 30 días. Se muestran los primeros 10.</p>
@forelse($expiring as $lot)<div class="border-t py-3"><a class="text-blue-700 font-medium" href="{{ route('stock.show',$lot->stock_id) }}">{{ $lot->name }} · {{ $lot->sku }}</a><p class="text-sm text-gray-600">{{ $lot->lot_number }} · {{ $lot->location }} · {{ number_format($lot->on_hand,2) }} · vence {{ $lot->expiry_date }}</p></div>@empty<p class="text-gray-500">No hay lotes vencidos o próximos a vencer.</p>@endforelse</section>
@can('view products')<section class="bg-white rounded-lg shadow p-5"><h2 class="text-xl font-semibold mb-2">Stock bajo</h2><p class="text-sm text-gray-500 mb-4">Productos activos con mínimo configurado; compara stock habilitado para reservar. Primeros 10.</p>
@forelse($lowStock as $product)<div class="border-t py-3"><a class="text-blue-700 font-medium" href="{{ route('stock.index',['product_id'=>$product->id]) }}">{{ $product->name }} · {{ $product->sku }}</a><p class="text-sm text-gray-600">Habilitado {{ number_format($product->eligible,2) }} · mínimo {{ number_format($product->min_stock,2) }}</p></div>@empty<p class="text-gray-500">No hay productos bajo el mínimo configurado.</p>@endforelse</section>@endcan
</div>@endcan
@endsection
