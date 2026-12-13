@extends('layouts.admin')

@section('title', __('warehouse.warehouse') . ': ' . $warehouse->name)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.warehouse') }}: {{ $warehouse->name }}</h1>
    <div class="flex gap-4">
        <a href="{{ route('warehouses.edit', $warehouse) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.edit') }}
        </a>
        <a href="{{ route('warehouses.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Warehouse Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('warehouse.information') }}</h2>
        
        <div class="space-y-3">
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.code') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $warehouse->code }}</span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('warehouse.name') }}:</span>
                <span class="ml-2 text-sm text-gray-900">{{ $warehouse->name }}</span>
            </div>
            @if($warehouse->address)
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('warehouse.address') }}:</span>
                    <p class="ml-2 text-sm text-gray-900 whitespace-pre-line">{{ $warehouse->address }}</p>
                </div>
            @endif
            <div>
                <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $warehouse->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                    {{ $warehouse->is_active ? __('warehouse.active') : __('warehouse.inactive') }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Locations -->
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold text-gray-900 border-b pb-2 flex-1">{{ __('warehouse.locations') }}</h2>
        <a href="{{ route('locations.create', ['warehouse_id' => $warehouse->id]) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-md text-sm">
            + {{ __('warehouse.add_location') }}
        </a>
    </div>
    
    @if($warehouse->locations->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.code') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.name') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('warehouse.type') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.status') }}</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($warehouse->locations as $location)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $location->code }} <a class="text-blue-600 underline ml-2" href="{{ route('locations.label', $location) }}">Etiqueta</a></td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $location->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ ucfirst($location->type) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $location->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $location->status === 'active' ? __('warehouse.active') : __('warehouse.inactive') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('locations.edit', $location) }}" class="text-indigo-600 hover:text-indigo-900 mr-4">{{ __('common.edit') }}</a>
                            <form method="POST" action="{{ route('locations.destroy', $location) }}" class="inline" onsubmit="return confirm('{{ __('common.confirm') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">{{ __('common.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="text-sm text-gray-500">{{ __('warehouse.no_locations') }}</p>
    @endif
</div>
@endsection

