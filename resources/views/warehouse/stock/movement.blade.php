@extends('layouts.admin')
@section('title', 'Movimiento de stock')
@section('content')
<div class="max-w-2xl bg-white rounded-lg shadow p-6">
<h1 class="text-2xl font-bold mb-4">Movimiento de stock</h1>
@if($errors->any())<div class="text-red-700 mb-4">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('stock.movements.store') }}" class="space-y-4">@csrf
<label class="block">Operación<select name="type" required class="block w-full border rounded p-2">
@can('adjust stock')<option value="ADJUSTMENT_IN" @selected(old('type') === 'ADJUSTMENT_IN')>Ajuste de entrada</option><option value="ADJUSTMENT_OUT" @selected(old('type') === 'ADJUSTMENT_OUT')>Ajuste de salida</option>@endcan
@can('transfer stock')<option value="TRANSFER" @selected(old('type') === 'TRANSFER')>Transferencia</option>@endcan
</select></label>
<label class="block">Producto<select name="product_id" required class="block w-full border rounded p-2"><option value="">Seleccionar</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->sku }} — {{ $product->name }}</option>@endforeach</select></label>
<label class="block">Ubicación de origen o ajuste<select name="location_id" required class="block w-full border rounded p-2"><option value="">Seleccionar</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->warehouse->name }} — {{ $location->code }}</option>@endforeach</select></label>
<label class="block">Ubicación de destino (solo transferencia)<select name="to_location_id" class="block w-full border rounded p-2"><option value="">Seleccionar</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old('to_location_id') == $location->id)>{{ $location->warehouse->name }} — {{ $location->code }}</option>@endforeach</select></label>
<label class="block">Cantidad<input name="quantity" type="number" min="0.01" step="0.01" required value="{{ old('quantity') }}" class="block w-full border rounded p-2"></label>
<label class="block">Motivo<input name="reason" minlength="3" maxlength="255" required value="{{ old('reason') }}" class="block w-full border rounded p-2"></label>
<p class="text-sm text-gray-600">Las entradas por ajuste se registran sin lote de origen. Las salidas y transferencias conservan la trazabilidad disponible.</p>
<button class="bg-blue-700 text-white rounded px-4 py-2">Registrar movimiento</button> <a href="{{ route('stock.index') }}">Volver</a>
</form></div>@endsection
