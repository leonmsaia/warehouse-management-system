@extends('layouts.admin')

@section('title', __('suppliers.title'))

@section('content')
<div class="mb-4 flex justify-between items-center">
    <h1 class="text-2xl font-bold">{{ __('suppliers.title') }}</h1>
    <div class="flex space-x-3">
        <a href="{{ route('suppliers.help') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Ayuda
        </a>
        <a href="{{ route('suppliers.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            {{ __('suppliers.create_supplier') }}
        </a>
    </div>
</div>

<!-- Ayuda Desplegable -->
<div class="mb-6 bg-white rounded-lg shadow">
    <button type="button" id="helpToggle" class="w-full flex justify-between items-center p-4 text-left hover:bg-gray-50 transition">
        <div class="flex items-center">
            <svg class="w-5 h-5 text-indigo-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="font-semibold text-gray-900">Ayuda - {{ __('suppliers.title') }}</span>
        </div>
        <svg id="helpIcon" class="w-5 h-5 text-gray-500 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    <div id="helpContent" class="hidden border-t border-gray-200">
        <div class="p-6 space-y-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-3">¿Qué es la Gestión de Proveedores?</h2>
                <p class="text-gray-700 leading-relaxed">
                    La gestión de proveedores permite mantener un registro completo de todos los proveedores. 
                    Incluye información de contacto, tiempos de entrega e historial de recepciones.
                </p>
            </div>
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-3">Campos Importantes</h2>
                <ul class="list-disc list-inside space-y-2 text-gray-700">
                    <li><strong>Nombre:</strong> Razón social (obligatorio)</li>
                    <li><strong>Tiempo de Entrega:</strong> Días para calcular fechas esperadas</li>
                    <li><strong>Estado:</strong> Activo/Inactivo</li>
                </ul>
            </div>
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                <p class="text-sm text-blue-700">
                    <strong>Consejo:</strong> Configure el tiempo de entrega correctamente para planificación precisa.
                </p>
            </div>
            <div class="pt-2 border-t border-gray-200">
                <a href="{{ route('suppliers.help') }}" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center">
                    Ver documentación completa
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-4 border-b">
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('suppliers.search_placeholder') }}" class="flex-1 border rounded px-3 py-2">
            <select name="status" class="border rounded px-3 py-2">
                <option value="">{{ __('suppliers.all_status') }}</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>{{ __('suppliers.active') }}</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>{{ __('suppliers.inactive') }}</option>
            </select>
            <button type="submit" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">{{ __('common.filter') }}</button>
            <a href="{{ route('suppliers.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">{{ __('common.clear') }}</a>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('suppliers.name') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('suppliers.tax_id') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('suppliers.email') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('suppliers.lead_time_days') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('suppliers.status') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($suppliers as $supplier)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $supplier->name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $supplier->tax_id ?? '-' }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $supplier->email ?? '-' }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $supplier->lead_time_days }} {{ __('common.days') }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $supplier->status == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ ucfirst($supplier->status) }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-blue-600 hover:text-blue-900">{{ __('common.view') }}</a>
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="ml-4 text-indigo-600 hover:text-indigo-900">{{ __('common.edit') }}</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-4 text-center text-gray-500">{{ __('suppliers.no_suppliers_found') }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4">
        {{ $suppliers->links() }}
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const helpToggle = document.getElementById('helpToggle');
    const helpContent = document.getElementById('helpContent');
    const helpIcon = document.getElementById('helpIcon');
    
    if (helpToggle && helpContent && helpIcon) {
        helpToggle.addEventListener('click', function() {
            const isHidden = helpContent.classList.contains('hidden');
            if (isHidden) {
                helpContent.classList.remove('hidden');
                helpIcon.classList.add('rotate-180');
            } else {
                helpContent.classList.add('hidden');
                helpIcon.classList.remove('rotate-180');
            }
        });
    }
});
</script>
@endpush
@endsection

