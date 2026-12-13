@extends('layouts.admin')
@section('title','Preparación de pedido')
@section('content')
<a href="{{ route('sales.orders.show',$order) }}">← Volver a la orden</a>
<div class="bg-white rounded shadow p-6 mt-4"><h1 class="text-2xl font-bold">Preparación de {{ $order->order_number }}</h1>
<p class="my-3">Podés escribir los códigos o usar un lector. Cada lectura cuenta una unidad; para cantidades fraccionarias usá la carga manual. El staging traslada físicamente el stock preparado y su reserva a una ubicación de despacho.</p>
@if($errors->any())<div class="bg-red-100 p-3 my-2">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="bg-green-100 p-3 my-2">{{ session('success') }}</div>@endif
<p class="my-3">Operador asignado: {{ $session->assignee ?? 'sin asignar' }}</p>
@can('ship shipments')
@if(!$session || !$session->assigned_user_id)
<form method="POST" action="{{ route('sales.orders.picking.claim',$order) }}">@csrf<button class="bg-blue-600 text-white px-4 py-2 rounded">Tomar preparación</button></form>
@elseif($session->assigned_user_id == auth()->id() || auth()->user()->hasAnyRole(['admin','manager']))
<form method="POST" action="{{ route('sales.orders.picking.release',$order) }}">@csrf<input type="hidden" name="revision" value="{{ $session->revision }}"><button class="bg-gray-600 text-white px-4 py-2 rounded">Liberar para otro operador</button></form>
@endif
@endcan
@if($lines->isEmpty())<p>No hay reservas de stock para preparar.</p>@endif
@foreach($lines as $line)
<div class="border rounded p-4 my-4"><h2 class="font-bold">{{ $line->location }} · {{ $line->name }} ({{ $line->sku }})</h2><p>Reservado: {{ $line->reserved }} · Preparado: <span id="picked-{{ $line->id }}">{{ $line->picked ?? '0.00' }}</span> · Lote: {{ $line->lot_number ?? 'sin lote' }} @if($line->expiry_date) · Vence: {{ $line->expiry_date }} @endif</p>
@if($line->note)<p>Observación: {{ $line->note }}</p>@endif
@can('ship shipments')@if($session && $session->assigned_user_id == auth()->id())
<form method="POST" action="{{ route('sales.orders.picking.scan',$order) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-3 scan-unit">@csrf
<input type="hidden" name="revision" value="{{ $session->revision }}"><input type="hidden" name="allocation_id" value="{{ $line->id }}">
<label>Ubicación<input required name="location" class="border rounded w-full" autocomplete="off"></label>
<label>Lote (vacío si no tiene)<input name="lot" class="border rounded w-full" autocomplete="off"></label>
<label>Leer o escribir producto<input required name="product" class="border rounded w-full" autocomplete="off"></label>
<button class="bg-indigo-600 text-white px-4 py-2 rounded self-end">Contar una unidad</button><p class="scan-result" role="status"></p></form>
@if((float)($line->picked ?? 0) > 0)
@if($stagingLocations->where('id','!=',$line->location_id)->isNotEmpty())
<form method="POST" action="{{ route('sales.orders.picking.stage',$order) }}" class="flex flex-wrap gap-3 items-end mt-3">@csrf
<input type="hidden" name="revision" value="{{ $session->revision }}"><input type="hidden" name="allocation_id" value="{{ $line->id }}">
<label>Ubicación de despacho<select required name="destination_id" class="border rounded"><option value="">Elegir</option>@foreach($stagingLocations->where('id','!=',$line->location_id) as $dest)<option value="{{ $dest->id }}">{{ $dest->code }}</option>@endforeach</select></label>
<label>Cantidad a trasladar<input required name="quantity" type="number" min="0.01" max="{{ $line->picked }}" step="0.01" value="{{ $line->picked }}" class="border rounded w-28"></label><button class="bg-teal-700 text-white px-4 py-2 rounded">Trasladar a despacho</button></form>
@else <p class="my-2 text-sm">Para trasladar, configurá otra ubicación activa de tipo despacho en este depósito.</p> @endif
@endif
<details class="mt-3"><summary class="cursor-pointer">Cargar o corregir cantidad manualmente</summary>
<form method="POST" action="{{ route('sales.orders.picking.update',$order) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">@csrf
<input type="hidden" name="revision" value="{{ $session->revision }}"><input type="hidden" name="allocation_id" value="{{ $line->id }}">
<label>Escanear ubicación<input required name="location" class="border rounded w-full" autocomplete="off"></label>
<label>Escanear SKU o código de barras<input required name="product" class="border rounded w-full" autocomplete="off"></label>
<label>Escanear lote (vacío si no tiene)<input name="lot" class="border rounded w-full" autocomplete="off"></label>
<label>Cantidad total preparada<input required name="quantity" type="number" min="0" max="{{ $line->reserved }}" step="0.01" value="{{ $line->picked ?? '0.00' }}" class="border rounded w-full"></label>
<label>Observación o diferencia<input name="note" maxlength="255" value="{{ $line->note }}" class="border rounded w-full"></label>
<button class="bg-blue-600 text-white px-4 py-2 rounded self-end">Guardar línea</button></form></details>
@endif @endcan</div>
@endforeach
@if($events->isNotEmpty())<h2 class="font-bold mt-6">Historial reciente</h2><ul>@foreach($events as $event)<li>{{ $event->created_at }} · {{ $event->operator ?? 'usuario eliminado' }} · {{ $event->action }} @if($event->allocation_id) · reserva {{ $event->allocation_id }} @endif @if($event->quantity !== null) · {{ $event->quantity }} @endif @if($event->note) · {{ $event->note }} @endif</li>@endforeach</ul>@endif
</div>
<script>document.querySelectorAll('form').forEach(f=>{let a=f.querySelectorAll('input:not([type=hidden])');a.forEach((x,i)=>x.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();if(a[i+1])a[i+1].focus();else if(f.classList.contains('scan-unit')) f.requestSubmit()}}))});document.querySelectorAll('form.scan-unit').forEach(form=>form.addEventListener('submit',async e=>{
 e.preventDefault();const button=form.querySelector('button'),result=form.querySelector('.scan-result'),product=form.querySelector('[name=product]');button.disabled=true;
 try {const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin'});const data=await response.json();
  if(!response.ok){result.textContent=data.message||'No se pudo contar; actualizá la página.';return;}
  document.querySelectorAll('input[name=revision]').forEach(x=>x.value=data.session.revision);
  data.lines.forEach(line=>{const span=document.getElementById('picked-'+line.id);if(span)span.textContent=line.picked||'0.00';});
  result.textContent='Unidad contada. Podés leer el siguiente código; actualizá la página para trasladar a despacho.';product.value='';product.focus();
 } catch(err){result.textContent='No se confirmó la lectura. Actualizá la página antes de reintentar.';} finally {button.disabled=false;}
}));</script>
@endsection
