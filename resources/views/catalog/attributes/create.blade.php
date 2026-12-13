@extends('layouts.admin')

@section('title', __('attributes.create'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('attributes.create') }}</h1>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <form method="POST" action="{{ route('attributes.store') }}">
        @csrf

        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.name') }} *</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Ej: Color, Tamaño, Material">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.description') }}</label>
            <textarea id="description" name="description" rows="2" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('description') }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_required" value="1" {{ old('is_required') ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('attributes.is_required') }}</span>
                </label>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_filterable" value="1" {{ old('is_filterable', true) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('attributes.is_filterable') }}</span>
                </label>
            </div>
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.sort_order') }}</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.values') }} *</label>
            <div id="values-container">
                <div class="flex gap-2 mb-2">
                    <input type="text" name="values[]" class="flex-1 border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Ej: Rojo, Azul, Verde">
                </div>
            </div>
            <button type="button" onclick="addValueField()" class="mt-2 text-sm text-indigo-600 hover:text-indigo-900">+ Agregar valor</button>
            @error('values') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('attributes.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
                {{ __('common.cancel') }}
            </a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                {{ __('common.save') }}
            </button>
        </div>
    </form>
</div>

<script>
function addValueField() {
    const container = document.getElementById('values-container');
    const div = document.createElement('div');
    div.className = 'flex gap-2 mb-2';
    div.innerHTML = `
        <input type="text" name="values[]" class="flex-1 border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Valor del atributo">
        <button type="button" onclick="this.parentElement.remove()" class="px-3 py-2 bg-red-100 text-red-700 rounded-md hover:bg-red-200">×</button>
    `;
    container.appendChild(div);
}
</script>
@endsection

