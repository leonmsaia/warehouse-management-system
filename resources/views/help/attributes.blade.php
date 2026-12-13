@extends('layouts.admin')

@section('title', __('attributes.title') . ' - Ayuda')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('attributes.title') }}</h1>
    <p class="text-gray-600 mt-1">Ayuda y Documentación</p>
</div>

<div class="space-y-6">
    <!-- Qué es el módulo -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">¿Qué son los Atributos?</h2>
        <p class="text-gray-700 leading-relaxed">
            Los atributos permiten definir características específicas de los productos como color, tamaño, 
            material, etc. Cada atributo tiene valores predefinidos (ej: Color: Rojo, Azul, Verde). Los productos 
            pueden tener múltiples atributos, lo que es especialmente útil para productos con variantes.
        </p>
    </div>

    <!-- Funcionalidades -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Funcionalidades Principales</h2>
        <ul class="list-disc list-inside space-y-2 text-gray-700">
            <li>Crear atributos personalizados (color, tamaño, material, etc.)</li>
            <li>Definir valores para cada atributo</li>
            <li>Asociar atributos a productos</li>
            <li>Marcar atributos como requeridos u opcionales</li>
            <li>Habilitar atributos para filtrado</li>
            <li>Gestionar variantes de productos</li>
        </ul>
    </div>

    <!-- Explicación de Campos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Explicación de Campos</h2>
        <div class="space-y-4">
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Nombre *</h3>
                <p class="text-sm text-gray-600">
                    Nombre del atributo (ej: "Color", "Talla", "Material", "Capacidad"). 
                    Debe ser descriptivo y claro.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Descripción</h3>
                <p class="text-sm text-gray-600">
                    Descripción opcional del atributo. Útil para explicar su propósito o cómo usarlo.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Valores</h3>
                <p class="text-sm text-gray-600">
                    Lista de valores posibles para el atributo. Por ejemplo, para "Color" podría tener: 
                    Rojo, Azul, Verde, Negro. Puede agregar valores después de crear el atributo.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Requerido</h3>
                <p class="text-sm text-gray-600">
                    Si está marcado, los productos que usen este atributo deben tener un valor asignado. 
                    Útil para atributos esenciales como "Talla" en ropa.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Filtrable</h3>
                <p class="text-sm text-gray-600">
                    Si está marcado, este atributo puede usarse para filtrar productos en búsquedas. 
                    Útil para atributos comunes como "Color" o "Talla".
                </p>
            </div>
        </div>
    </div>

    <!-- Ejemplos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Ejemplos de Atributos</h2>
        <div class="space-y-3">
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Color</h3>
                <p class="text-sm text-gray-600 mb-2">
                    <strong>Valores:</strong> Rojo, Azul, Verde, Negro, Blanco<br>
                    <strong>Requerido:</strong> Sí (para productos con variantes de color)<br>
                    <strong>Filtrable:</strong> Sí
                </p>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Talla</h3>
                <p class="text-sm text-gray-600 mb-2">
                    <strong>Valores:</strong> XS, S, M, L, XL, XXL<br>
                    <strong>Requerido:</strong> Sí (para ropa)<br>
                    <strong>Filtrable:</strong> Sí
                </p>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Material</h3>
                <p class="text-sm text-gray-600 mb-2">
                    <strong>Valores:</strong> Algodón, Poliéster, Cuero, Plástico<br>
                    <strong>Requerido:</strong> No<br>
                    <strong>Filtrable:</strong> Sí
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
                <span class="text-gray-700">Cree atributos antes de crear productos para tenerlos disponibles</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Use valores consistentes (ej: siempre "Rojo" no "rojo" o "ROJO")</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Marque como "Filtrable" los atributos que los usuarios buscarán frecuentemente</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Agregue valores comunes al crear el atributo para ahorrar tiempo</span>
            </li>
        </ul>
    </div>

    <!-- Botón de volver -->
    <div class="flex justify-end">
        <a href="{{ route('attributes.index') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md text-sm font-medium transition">
            Volver a Atributos
        </a>
    </div>
</div>
@endsection
