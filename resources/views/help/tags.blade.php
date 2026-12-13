@extends('layouts.admin')

@section('title', __('tags.title') . ' - Ayuda')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('tags.title') }}</h1>
    <p class="text-gray-600 mt-1">Ayuda y Documentación</p>
</div>

<div class="space-y-6">
    <!-- Qué es el módulo -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">¿Qué son las Etiquetas?</h2>
        <p class="text-gray-700 leading-relaxed">
            Las etiquetas (tags) son una forma flexible de clasificar y organizar productos. A diferencia 
            de las categorías, un producto puede tener múltiples etiquetas, lo que permite crear agrupaciones 
            personalizadas y búsquedas más flexibles. Son útiles para promociones, temporadas, características 
            especiales, etc.
        </p>
    </div>

    <!-- Funcionalidades -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Funcionalidades Principales</h2>
        <ul class="list-disc list-inside space-y-2 text-gray-700">
            <li>Crear etiquetas personalizadas</li>
            <li>Asignar múltiples etiquetas a un producto</li>
            <li>Búsqueda y filtrado por etiquetas</li>
            <li>Organización flexible del catálogo</li>
            <li>Crear agrupaciones temporales (promociones, temporadas)</li>
            <li>Ver cantidad de productos por etiqueta</li>
        </ul>
    </div>

    <!-- Explicación de Campos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Explicación de Campos</h2>
        <div class="space-y-4">
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Nombre *</h3>
                <p class="text-sm text-gray-600">
                    Nombre de la etiqueta (ej: "Oferta", "Nuevo", "Destacado", "Verano 2024"). 
                    Debe ser descriptivo y claro.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Slug</h3>
                <p class="text-sm text-gray-600">
                    Versión URL-friendly del nombre. Se genera automáticamente pero puede editarse. 
                    Útil para URLs y búsquedas.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Descripción</h3>
                <p class="text-sm text-gray-600">
                    Descripción opcional de la etiqueta. Útil para explicar cuándo y cómo usar esta etiqueta.
                </p>
            </div>
        </div>
    </div>

    <!-- Casos de Uso -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Casos de Uso Comunes</h2>
        <div class="space-y-3">
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Promociones</h3>
                <p class="text-sm text-gray-600">
                    Etiquete productos en oferta con "Oferta", "Descuento", "Black Friday", etc.
                </p>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Temporadas</h3>
                <p class="text-sm text-gray-600">
                    Organice productos por temporada: "Verano", "Invierno", "Navidad", etc.
                </p>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-semibold text-gray-900 mb-2">Características</h3>
                <p class="text-sm text-gray-600">
                    Marque productos especiales: "Nuevo", "Destacado", "Más Vendido", "Ecológico", etc.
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
                <span class="text-gray-700">Use etiquetas para crear agrupaciones flexibles sin depender solo de categorías</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Un producto puede tener múltiples etiquetas para mayor flexibilidad</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Use nombres consistentes para etiquetas similares</span>
            </li>
        </ul>
    </div>

    <!-- Botón de volver -->
    <div class="flex justify-end">
        <a href="{{ route('tags.index') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md text-sm font-medium transition">
            Volver a Etiquetas
        </a>
    </div>
</div>
@endsection
