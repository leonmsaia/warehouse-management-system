@extends('layouts.admin')

@section('title', __('attributes.edit'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('attributes.edit') }}</h1>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <form method="POST" action="{{ route('attributes.update', $attribute) }}">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.name') }} *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $attribute->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.description') }}</label>
            <textarea id="description" name="description" rows="2" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('description', $attribute->description) }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_required" value="1" {{ old('is_required', $attribute->is_required) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('attributes.is_required') }}</span>
                </label>
            </div>
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_filterable" value="1" {{ old('is_filterable', $attribute->is_filterable) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-700">{{ __('attributes.is_filterable') }}</span>
                </label>
            </div>
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.sort_order') }}</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $attribute->sort_order) }}" min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('attributes.values') }}</label>
            <div id="values-container">
                @foreach($attribute->values as $index => $value)
                    <div class="flex gap-2 mb-2">
                        <input type="hidden" name="value_ids[]" value="{{ $value->id }}">
                        <input type="text" name="values[]" value="{{ old('values.'.$index, $value->value) }}" class="flex-1 border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <button type="button" onclick="this.parentElement.remove()" class="px-3 py-2 bg-red-100 text-red-700 rounded-md hover:bg-red-200">×</button>
                    </div>
                @endforeach
            </div>
            <button type="button" onclick="addValueField()" class="mt-2 text-sm text-indigo-600 hover:text-indigo-900">+ Agregar valor</button>
            @error('values') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('attributes.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
                {{ __('common.cancel') }}
            </a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                {{ __('common.update') }}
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

