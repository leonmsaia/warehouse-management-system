@extends('layouts.admin')

@section('title', __('warehouse.edit_warehouse'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.edit_warehouse') }}</h1>
</div>

<form method="POST" action="{{ route('warehouses.update', $warehouse) }}" class="bg-white rounded-lg shadow p-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div>
            <label for="code" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.code') }} *</label>
            <input type="text" name="code" id="code" value="{{ old('code', $warehouse->code) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.name') }} *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $warehouse->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="md:col-span-2">
            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('warehouse.address') }}</label>
            <textarea name="address" id="address" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('address', $warehouse->address) }}</textarea>
            @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <!-- Locations Section -->
    <div class="mb-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-900">{{ __('warehouse.locations') }}</h2>
            <a href="{{ route('locations.create', ['warehouse_id' => $warehouse->id]) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-md text-sm">
                + {{ __('warehouse.add_location') }}
            </a>
        </div>
        
        @if($warehouse->locations->count() > 0)
            <div class="space-y-2">
                @foreach($warehouse->locations as $location)
                    <div class="flex items-center justify-between border rounded-lg p-3 bg-gray-50">
                        <div class="flex-1">
                            <span class="font-medium text-gray-900">{{ $location->code }}</span>
                            @if($location->name)
                                <span class="text-gray-500 ml-2">- {{ $location->name }}</span>
                            @endif
                            <span class="text-sm text-gray-500 ml-2">({{ __('warehouse.' . $location->type) }})</span>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('locations.edit', $location) }}" class="text-indigo-600 hover:text-indigo-900 text-sm">{{ __('common.edit') }}</a>
                            <form method="POST" action="{{ route('locations.destroy', $location) }}" class="inline" onsubmit="return confirm('{{ __('common.confirm') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900 text-sm">{{ __('common.delete') }}</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500">{{ __('warehouse.no_locations') }}</p>
        @endif
    </div>

    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.update') }}
        </button>
        <a href="{{ route('warehouses.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>
@endsection

