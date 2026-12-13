@extends('layouts.admin')

@section('title', __('attributes.title'))

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('attributes.title') }}</h1>
    <div class="flex space-x-3">
        <a href="{{ route('attributes.help') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Ayuda
        </a>
        <a href="{{ route('attributes.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('attributes.create') }}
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
            <span class="font-semibold text-gray-900">Ayuda - {{ __('attributes.title') }}</span>
        </div>
        <svg id="helpIcon" class="w-5 h-5 text-gray-500 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    <div id="helpContent" class="hidden border-t border-gray-200">
        <div class="p-6 space-y-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-3">¿Qué son los Atributos?</h2>
                <p class="text-gray-700 leading-relaxed">
                    Los atributos permiten definir características específicas de los productos como color, 
                    tamaño, material, etc. Cada atributo tiene valores predefinidos.
                </p>
            </div>
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-3">Ejemplos</h2>
                <ul class="list-disc list-inside space-y-2 text-gray-700">
                    <li><strong>Color:</strong> Rojo, Azul, Verde, Negro</li>
                    <li><strong>Talla:</strong> XS, S, M, L, XL</li>
                    <li><strong>Material:</strong> Algodón, Poliéster, Cuero</li>
                </ul>
            </div>
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                <p class="text-sm text-blue-700">
                    <strong>Consejo:</strong> Cree atributos antes de crear productos para tenerlos disponibles.
                </p>
            </div>
            <div class="pt-2 border-t border-gray-200">
                <a href="{{ route('attributes.help') }}" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center">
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
    <div class="p-4 border-b border-gray-200">
        <form method="GET" action="{{ route('attributes.index') }}" class="flex gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('common.search') }}..." class="border rounded-md px-3 py-2 flex-1">
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2 rounded-md">
                {{ __('common.search') }}
            </button>
        </form>
    </div>

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('attributes.name') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('attributes.values') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('attributes.is_required') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('attributes.is_filterable') }}</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($attributes as $attribute)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $attribute->name }}</div>
                        @if($attribute->description)
                            <div class="text-sm text-gray-500">{{ Str::limit($attribute->description, 50) }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1">
                            @foreach($attribute->values->take(5) as $value)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                    {{ $value->value }}
                                </span>
                            @endforeach
                            @if($attribute->values->count() > 5)
                                <span class="px-2 py-1 text-xs text-gray-500">+{{ $attribute->values->count() - 5 }} {{ __('common.more') }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($attribute->is_required)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ __('common.yes') }}</span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ __('common.no') }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($attribute->is_filterable)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ __('common.yes') }}</span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ __('common.no') }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('attributes.edit', $attribute) }}" class="text-indigo-600 hover:text-indigo-900 mr-4">{{ __('common.edit') }}</a>
                        <form action="{{ route('attributes.destroy', $attribute) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('common.confirm') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-900">{{ __('common.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">{{ __('common.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4 border-t border-gray-200">
        {{ $attributes->links() }}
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

