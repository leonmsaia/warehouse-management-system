@extends('layouts.admin')

@section('title', __('suppliers.supplier') . ': ' . $supplier->name)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('suppliers.supplier') }}: {{ $supplier->name }}</h1>
    <div class="flex gap-4">
        <a href="{{ route('suppliers.edit', $supplier) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.edit') }}
        </a>
        <a href="{{ route('suppliers.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('suppliers.information') }}</h2>
            
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('suppliers.name') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $supplier->name }}</span>
                </div>
                @if($supplier->legal_name)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('suppliers.legal_name') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $supplier->legal_name }}</span>
                    </div>
                @endif
                @if($supplier->tax_id)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('suppliers.tax_id') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $supplier->tax_id }}</span>
                    </div>
                @endif
                @if($supplier->email)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('suppliers.email') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $supplier->email }}</span>
                    </div>
                @endif
                @if($supplier->phone)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('suppliers.phone') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $supplier->phone }}</span>
                    </div>
                @endif
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('suppliers.lead_time_days') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $supplier->lead_time_days }} {{ __('common.days') }}</span>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $supplier->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ $supplier->status === 'active' ? __('suppliers.active') : __('suppliers.inactive') }}
                    </span>
                </div>
            </div>
        </div>

        @if($supplier->address)
            <div>
                <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('suppliers.address') }}</h2>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $supplier->address }}</p>
            </div>
        @endif
    </div>
</div>
@endsection

