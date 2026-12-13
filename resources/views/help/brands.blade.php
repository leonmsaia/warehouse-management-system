@extends('layouts.admin')

@section('title', __('brands.title') . ' - Ayuda')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('brands.title') }}</h1>
    <p class="text-gray-600 mt-1">Ayuda y Documentación</p>
</div>

<div class="space-y-6">
    <!-- Qué es el módulo -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">¿Qué son las Marcas?</h2>
        <p class="text-gray-700 leading-relaxed">
            Las marcas permiten organizar y clasificar productos por fabricante o marca comercial. 
            Son útiles para filtros, reportes y organización del catálogo. Cada producto puede estar 
            asociado a una marca para facilitar la búsqueda y gestión.
        </p>
    </div>

    <!-- Funcionalidades -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Funcionalidades Principales</h2>
        <ul class="list-disc list-inside space-y-2 text-gray-700">
            <li>Crear y gestionar marcas de productos</li>
            <li>Asociar productos a marcas</li>
            <li>Subir logos de marcas</li>
            <li>Agregar sitios web de marcas</li>
            <li>Activar o desactivar marcas</li>
            <li>Filtrar productos por marca</li>
            <li>Ver cantidad de productos por marca</li>
        </ul>
    </div>

    <!-- Explicación de Campos -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-semibold text-gray-900 mb-4">Explicación de Campos</h2>
        <div class="space-y-4">
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Nombre *</h3>
                <p class="text-sm text-gray-600">
                    Nombre de la marca (ej: "Nike", "Samsung", "Coca-Cola"). Debe ser único y descriptivo.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Logo</h3>
                <p class="text-sm text-gray-600">
                    Imagen del logo de la marca. Se muestra en listados y puede ayudar en la identificación visual.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Sitio Web</h3>
                <p class="text-sm text-gray-600">
                    URL del sitio web oficial de la marca. Útil para referencia y enlaces directos.
                </p>
            </div>
            <div class="border-l-4 border-indigo-500 pl-4">
                <h3 class="font-semibold text-gray-900 mb-1">Estado</h3>
                <p class="text-sm text-gray-600">
                    Activo: La marca está disponible para asociar a productos. Inactivo: La marca existe 
                    pero no aparece en opciones de selección para nuevos productos.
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
                <span class="text-gray-700">Use nombres de marcas consistentes y oficiales</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Subir logos mejora la identificación visual en listados</span>
            </li>
            <li class="flex items-start">
                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="text-gray-700">Use marcas para filtrar y organizar productos en reportes</span>
            </li>
        </ul>
    </div>

    <!-- Botón de volver -->
    <div class="flex justify-end">
        <a href="{{ route('brands.index') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md text-sm font-medium transition">
            Volver a Marcas
        </a>
    </div>
</div>
@endsection
