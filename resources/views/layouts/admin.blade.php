<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'WMS') }} - @yield('title', 'Dashboard')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    <style>
        /* Custom scrollbar for sidebar */
        aside::-webkit-scrollbar {
            width: 8px;
        }
        aside::-webkit-scrollbar-track {
            background: #1F2937;
        }
        aside::-webkit-scrollbar-thumb {
            background: #4B5563;
            border-radius: 4px;
        }
        aside::-webkit-scrollbar-thumb:hover {
            background: #6B7280;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/wms-material.css') }}?v=2">
    @stack('styles')
</head>
<body class="wms-app font-sans antialiased bg-gray-100">
    <a class="wms-skip" href="#main-content">Saltar al contenido</a>
    <button class="wms-menu-button" type="button" aria-controls="wms-sidebar" aria-expanded="false" aria-label="Abrir navegación">☰</button>
    <button class="wms-backdrop" type="button" tabindex="-1" aria-label="Cerrar navegación"></button>
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside id="wms-sidebar" aria-label="Navegación principal" class="w-64 bg-gray-800 text-white min-h-screen fixed left-0 top-0 overflow-y-auto" style="max-height: 100vh; scrollbar-width: thin; scrollbar-color: #4B5563 #1F2937;">
            <div class="p-6 border-b border-gray-700">
                <h1 class="text-xl font-bold">{{ config('app.name', 'WMS') }}</h1>
                <p class="text-xs text-gray-400 mt-1">{{ __('common.warehouse_management') }}</p>
            </div>
            <nav class="mt-4">
                <a href="{{ route('dashboard') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('dashboard') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    {{ __('common.dashboard') }}
                </a>
                
                <div class="px-6 py-2 text-gray-400 text-xs font-semibold uppercase mt-4">{{ __('navigation.master_data') }}</div>
                <a href="{{ route('products.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('products.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    {{ __('navigation.products') }}
                </a>
                <a href="{{ route('brands.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('brands.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                    {{ __('navigation.brands') }}
                </a>
                <a href="{{ route('tags.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('tags.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                    {{ __('navigation.tags') }}
                </a>
                <a href="{{ route('attributes.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('attributes.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    {{ __('navigation.attributes') }}
                </a>
                <a href="{{ route('customers.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('customers.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    {{ __('navigation.customers') }}
                </a>
                <a href="{{ route('suppliers.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('suppliers.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    {{ __('navigation.suppliers') }}
                </a>
                
                <div class="px-6 py-2 text-gray-400 text-xs font-semibold uppercase mt-4">{{ __('navigation.warehouse') }}</div>
                <a href="{{ route('warehouses.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('warehouses.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    {{ __('navigation.warehouses') }}
                </a>
                <a href="{{ route('stock.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('stock.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    {{ __('navigation.stock_levels') }}
                </a>
                
                <div class="px-6 py-2 text-gray-400 text-xs font-semibold uppercase mt-4">{{ __('navigation.sales') }}</div>
                <a href="{{ route('sales.orders.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('sales.orders.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('navigation.sales_orders') }}
                </a>
                <a href="{{ route('sales.shipments.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('sales.shipments.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                    </svg>
                    {{ __('navigation.shipments') }}
                </a>
                @if(config('wms.legacy_commercial'))
                <a href="{{ route('sales.invoices.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('sales.invoices.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('navigation.invoices') }}
                </a>
                @endif
                
                <div class="px-6 py-2 text-gray-400 text-xs font-semibold uppercase mt-4">{{ __('navigation.purchases') }}</div>
                <a href="{{ route('purchases.orders.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('purchases.orders.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('navigation.purchase_orders') }}
                </a>
                <a href="{{ route('purchases.receipts.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('purchases.receipts.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    {{ __('navigation.receipts') }}
                </a>
                @if(config('wms.legacy_commercial'))
                <a href="{{ route('purchases.bills.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('purchases.bills.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('navigation.bills') }}
                </a>
                @endif
                <a href="{{ route('purchases.lots.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('purchases.lots.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    {{ __('navigation.lots') }}
                </a>
                
                <div class="px-6 py-2 text-gray-400 text-xs font-semibold uppercase mt-4">{{ __('navigation.system') }}</div>
                <a href="{{ route('documentation.api') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('documentation.api') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M7 3h7l5 5v11a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                    Documentación API
                </a>
                @if(config('wms.legacy_commercial'))
                <a href="{{ route('reports.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('reports.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    {{ __('navigation.reports') }}
                </a>
                @endif
                @can('view users')
                <a href="{{ route('users.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('users.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    {{ __('navigation.users') }}
                </a>
                @endcan
                <a href="{{ route('settings.index') }}" class="flex items-center px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('settings.*') ? 'bg-gray-700 border-r-4 border-indigo-500' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    {{ __('navigation.settings') }}
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col ml-64">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="px-6 py-4 flex justify-between items-center">
                    <h2 class="text-2xl font-semibold text-gray-800">@yield('title', 'Dashboard')</h2>
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-gray-500">{{ auth()->user()->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition">
                            {{ __('users.profile') }}
                        </a>
                        <a href="{{ route('security.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition">
                            {{ __('users.security') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition">
                                {{ __('common.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main id="main-content" class="flex-1 p-6" tabindex="-1">
                @if(session('success'))
                    <div class="mb-4 bg-green-50 border-l-4 border-green-400 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700">{{ session('success') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 bg-red-50 border-l-4 border-red-400 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700">{{ session('error') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 bg-red-50 border-l-4 border-red-400 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">There were errors with your submission:</h3>
                                <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
    (() => {
        const toggle = document.querySelector('.wms-menu-button');
        const backdrop = document.querySelector('.wms-backdrop');
        const close = () => { document.body.classList.remove('wms-nav-open'); toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Abrir navegación'); };
        toggle.addEventListener('click', () => { const open = document.body.classList.toggle('wms-nav-open'); toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Cerrar navegación' : 'Abrir navegación'); });
        backdrop.addEventListener('click', close);
        document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
        document.querySelectorAll('main table').forEach(table => { if (!table.parentElement.classList.contains('wms-table-scroll')) { const region = document.createElement('div'); region.className = 'wms-table-scroll'; region.tabIndex = 0; region.setAttribute('role', 'region'); region.setAttribute('aria-label', 'Tabla con desplazamiento horizontal'); table.before(region); region.appendChild(table); } });
        document.querySelectorAll('#wms-sidebar nav a').forEach(link => { if (link.pathname === location.pathname) link.setAttribute('aria-current', 'page'); });
    })();
    </script>
    @stack('scripts')
</body>
</html>
