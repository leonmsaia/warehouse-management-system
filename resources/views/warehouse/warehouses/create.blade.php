@extends('layouts.admin')

@section('title', __('warehouse.create_warehouse'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.create_warehouse') }}</h1>
</div>

<form method="POST" action="{{ route('warehouses.store') }}" class="bg-white rounded-lg shadow p-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div>
            <label for="code" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.code') }} *</label>
            <input type="text" name="code" id="code" value="{{ old('code') }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.name') }} *</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="md:col-span-2">
            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.address') }}</label>
            <textarea name="address" id="address" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('address') }}</textarea>
            @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <!-- Locations Section -->
    <div class="mb-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-900">{{ __('warehouse.locations') }}</h2>
            <button type="button" id="add-location" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded-md text-sm">
                + {{ __('warehouse.add_location') }}
            </button>
        </div>
        
        <div id="locations-container" class="space-y-4">
            <!-- Location rows will be added here dynamically -->
        </div>
    </div>

    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.save') }}
        </button>
        <a href="{{ route('warehouses.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let locationIndex = 0;
    const container = document.getElementById('locations-container');
    const addButton = document.getElementById('add-location');

    function createLocationRow() {
        const row = document.createElement('div');
        row.className = 'border rounded-lg p-4 bg-gray-50 location-row';
        row.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.code') }} *</label>
                    <input type="text" name="locations[${locationIndex}][code]" required class="w-full border rounded-md px-3 py-2" placeholder="A1-01-01">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.name') }}</label>
                    <input type="text" name="locations[${locationIndex}][name]" class="w-full border rounded-md px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.type') }} *</label>
                    <select name="locations[${locationIndex}][type]" required class="w-full border rounded-md px-3 py-2">
                        <option value="storage">{{ __('warehouse.storage') }}</option>
                        <option value="picking">{{ __('warehouse.picking') }}</option>
                        <option value="receiving">{{ __('warehouse.receiving') }}</option>
                        <option value="shipping">{{ __('warehouse.shipping') }}</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center">
                        <input type="checkbox" name="locations[${locationIndex}][is_active]" value="1" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="ml-2 text-sm text-gray-700">{{ __('warehouse.active') }}</span>
                    </label>
                    <button type="button" class="ml-auto text-red-600 hover:text-red-900 remove-location" title="Eliminar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        `;
        
        container.appendChild(row);
        locationIndex++;
        
        // Add remove functionality
        row.querySelector('.remove-location').addEventListener('click', function() {
            row.remove();
        });
    }

    addButton.addEventListener('click', createLocationRow);
    
    // Add initial location row
    createLocationRow();
});
</script>
@endsection

