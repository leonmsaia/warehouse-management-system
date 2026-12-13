@extends('layouts.admin')

@section('title', __('warehouse.title') . ' - ' . __('common.help'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('warehouse.title') }}</h1>
    <p class="text-gray-600 mt-1">{{ __('common.help') }} y {{ __('common.documentation') }}</p>
</div>

<div class="space-y-6">
    <!-- Qué es el módulo -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">¿Qué es la Gestión de Almacenes?</h2>
        <p class="text-gray-700 leading-relaxed">
            La gestión de almacenes permite administrar los depósitos físicos donde se almacenan los productos. 
            Incluye la configuración de almacenes, ubicaciones dentro de cada almacén, control de stock por ubicación 
            y seguimiento de movimientos de inventario. Es fundamental para mantener un control preciso del inventario.
        </p>
    </div>

    <!-- Funcionalidades -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Funcionalidades Principales</h2>
        <ul class="list-disc list-inside space-y-2 text-gray-700">
            <li>Crear y configurar múltiples almacenes</li>
            <li>Gestión de ubicaciones dentro de cada almacén</li>
            <li>Control de stock por almacén y ubicación</li>
            <li>Seguimiento de movimientos de inventario</li>
            <li>Visualización de disponibilidad de productos</li>
            <li>Historial de transacciones de stock</li>
            <li>Reportes de inventario</li>
        </ul>
    </div>

    <!-- Conceptos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Conceptos Clave</h2>
        <div class="space-y-4">
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Almacén (Warehouse)</h3>
                <p class="text-sm text-gray-600">
                    Un depósito físico donde se almacenan productos. Puede tener múltiples ubicaciones. 
                    Cada almacén tiene un código único y puede estar en una dirección específica.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Ubicación (Location)</h3>
                <p class="text-sm text-gray-600">
                    Una posición específica dentro de un almacén (ej: "Estante A-1", "Zona 3", "Frío 2"). 
                    Permite organizar el almacén y ubicar productos rápidamente.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Stock</h3>
                <p class="text-sm text-gray-600">
                    La cantidad disponible de un producto en un almacén específico. Se actualiza automáticamente 
                    con cada movimiento (entrada, salida, ajuste).
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Movimiento de Stock</h3>
                <p class="text-sm text-gray-600">
                    Cualquier transacción que afecta el inventario: recepciones, envíos, ajustes, transferencias. 
                    Todos los movimientos quedan registrados para auditoría.
                </p>
            </div>
        </div>
    </div>

    <!-- Flujo de Trabajo -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Flujo de Trabajo Recomendado</h2>
        <div class="space-y-4">
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-2">1. Crear Almacenes</h3>
                <p class="text-gray-700 text-sm mb-2">
                    Configure todos los almacenes físicos que utilizará. Asigne códigos únicos y direcciones.
                </p>
            </div>
            
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-2">2. Configurar Ubicaciones</h3>
                <p class="text-gray-700 text-sm mb-2">
                    Cree ubicaciones dentro de cada almacén para organizar el espacio físico.
                </p>
            </div>
            
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-2">3. Ingresar Stock Inicial</h3>
                <p class="text-gray-700 text-sm mb-2">
                    Use órdenes de compra o ajustes de inventario para registrar el stock inicial de cada almacén.
                </p>
            </div>
            
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-2">4. Monitorear Stock</h3>
                <p class="text-gray-700 text-sm mb-2">
                    Revise regularmente el stock disponible en cada almacén para planificar compras y ventas.
                </p>
            </div>
        </div>
    </div>

    <!-- Consejos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Consejos y Mejores Prácticas</h2>
        <ul class="space-y-3">
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Use códigos descriptivos para almacenes y ubicaciones</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Organice las ubicaciones de manera lógica (por zona, tipo de producto, etc.)</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Revise el stock regularmente para detectar discrepancias</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Use el historial de movimientos para auditoría y trazabilidad</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Realice conteos físicos periódicos y ajuste el stock cuando sea necesario</span>
            </li>
        </ul>
    </div>

    <!-- Botón de volver -->
    <div class="flex justify-end">
        <a href="{{ route('warehouses.index') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md text-sm font-medium transition">
            Volver a Almacenes
        </a>
    </div>
</div>
@endsection
