@extends('layouts.admin')
@section('title','Importar productos')
@section('content')
<a href="{{ route('products.index') }}">← Productos</a>
<div class="bg-white rounded-lg shadow p-6 mt-4"><h1 class="text-2xl font-bold">Importar productos</h1>
<p class="my-3">CSV UTF-8 separado por punto y coma, hasta 1000 filas y 1 MB. Crea productos nuevos; no modifica existentes ni carga saldos.</p>
<a class="text-blue-700 underline" href="{{ route('products.import.template') }}">Descargar plantilla</a>
<form method="POST" enctype="multipart/form-data" action="{{ route('products.import.preview') }}" class="my-4">@csrf<input type="file" name="file" accept=".csv,text/csv" required><button class="bg-blue-600 text-white rounded px-4 py-2">Validar archivo</button></form>
@if($errors->any()) <div class="bg-red-100 p-3">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
@if(isset($rows))
@if($problems)<div class="bg-red-100 p-3"><strong>Corregí estos errores antes de importar:</strong>@foreach(array_slice($problems,0,100) as $error)<p>{{ $error }}</p>@endforeach</div>
@else <p>{{ count($rows) }} productos válidos para crear.</p><form method="POST" action="{{ route('products.import.confirm') }}" class="my-3">@csrf<button class="bg-green-700 text-white rounded px-4 py-2">Confirmar importación</button></form>@endif
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th>Línea</th><th>SKU</th><th>Nombre</th><th>Código de barras</th><th>Unidad</th><th>Stock mínimo</th></tr></thead><tbody>@foreach($rows as $row)<tr class="border-t"><td>{{ $row['_line'] }}</td><td>{{ $row['sku'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['barcode'] }}</td><td>{{ $row['unit_of_measure'] }}</td><td>{{ $row['min_stock'] }}</td></tr>@endforeach</tbody></table></div>
@endif</div>@endsection
