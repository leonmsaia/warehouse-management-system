@extends('layouts.admin')
@section('title', 'Despacho ' . $shipment->shipment_number)
@section('content')
<div class="mb-6">
    <a href="{{ route('sales.shipments.index') }}" class="text-blue-600">← Despachos</a>
    <h1 class="text-2xl font-bold mt-3">Despacho {{ $shipment->shipment_number }}</h1>
    <p class="text-gray-600">Estado: {{ $shipment->status }} · Depósito: {{ $shipment->warehouse->name }} · Orden: {{ $shipment->salesOrder->order_number }}</p>
</div>
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-xl font-semibold mb-4">Artículos</h2>
    <table class="min-w-full"><thead><tr><th class="text-left">Producto</th><th class="text-left">Ubicación</th><th class="text-left">Cantidad</th></tr></thead>
    <tbody>@foreach($shipment->items as $item)<tr><td class="py-2">{{ $item->product->name }}</td><td>{{ $item->location?->code ?? 'Sin seguimiento' }}</td><td>{{ number_format($item->quantity, 2) }}</td></tr>@endforeach</tbody></table>
</div>
<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-semibold mb-4">Lotes despachados</h2>
    @forelse($lotLines as $line)
        <p class="py-1">{{ $line->product }} · {{ $line->lot_number ?? 'Origen desconocido' }} · {{ number_format($line->quantity, 2) }}</p>
    @empty
        <p class="text-gray-500">No hay movimientos de lote para este despacho.</p>
    @endforelse
</div>
@endsection
