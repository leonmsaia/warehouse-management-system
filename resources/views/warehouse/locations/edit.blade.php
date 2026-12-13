@extends('layouts.admin')

@section('title', __('warehouse.edit_location'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.edit_location') }}</h1>
</div>

<form method="POST" action="{{ route('locations.update', $location) }}" class="bg-white rounded-lg shadow p-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.warehouse') }}</label>
            <input type="text" value="{{ $location->warehouse->name }} ({{ $location->warehouse->code }})" disabled class="w-full border rounded-md px-3 py-2 bg-gray-100">
        </div>

        <div>
            <label for="code" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.code') }} *</label>
            <input type="text" name="code" id="code" value="{{ old('code', $location->code) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.name') }}</label>
            <input type="text" name="name" id="name" value="{{ old('name', $location->name) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.type') }} *</label>
            <select name="type" id="type" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="storage" {{ old('type', $location->type) === 'storage' ? 'selected' : '' }}>{{ __('warehouse.storage') }}</option>
                <option value="picking" {{ old('type', $location->type) === 'picking' ? 'selected' : '' }}>{{ __('warehouse.picking') }}</option>
                <option value="receiving" {{ old('type', $location->type) === 'receiving' ? 'selected' : '' }}>{{ __('warehouse.receiving') }}</option>
                <option value="shipping" {{ old('type', $location->type) === 'shipping' ? 'selected' : '' }}>{{ __('warehouse.shipping') }}</option>
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="flex items-center">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $location->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <span class="ml-2 text-sm text-gray-700">{{ __('warehouse.active') }}</span>
            </label>
        </div>
    </div>

    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.update') }}
        </button>
        <a href="{{ route('warehouses.show', $location->warehouse_id) }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>
@endsection

