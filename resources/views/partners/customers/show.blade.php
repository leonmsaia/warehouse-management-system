@extends('layouts.admin')

@section('title', __('customers.customer') . ': ' . $customer->name)

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('customers.customer') }}: {{ $customer->name }}</h1>
    <div class="flex gap-4">
        <a href="{{ route('customers.edit', $customer) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.edit') }}
        </a>
        <a href="{{ route('customers.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('customers.information') }}</h2>
            
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('customers.name') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ $customer->name }}</span>
                </div>
                @if($customer->legal_name)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('customers.legal_name') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $customer->legal_name }}</span>
                    </div>
                @endif
                @if($customer->tax_id)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('customers.tax_id') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $customer->tax_id }}</span>
                    </div>
                @endif
                @if($customer->email)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('customers.email') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $customer->email }}</span>
                    </div>
                @endif
                @if($customer->phone)
                    <div>
                        <span class="text-sm font-medium text-gray-500">{{ __('customers.phone') }}:</span>
                        <span class="ml-2 text-sm text-gray-900">{{ $customer->phone }}</span>
                    </div>
                @endif
                @if(config('wms.legacy_commercial'))
<div>
                    <span class="text-sm font-medium text-gray-500">{{ __('customers.payment_terms') }}:</span>
                    <span class="ml-2 text-sm text-gray-900">{{ __('customers.' . $customer->payment_terms) }}</span>
                </div>
@endif
                <div>
                    <span class="text-sm font-medium text-gray-500">{{ __('common.status') }}:</span>
                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full {{ $customer->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ $customer->status === 'active' ? __('customers.active') : __('customers.inactive') }}
                    </span>
                </div>
            </div>
        </div>

        <div>
            @if(config('wms.legacy_commercial') && $customer->billing_address)
                <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('customers.billing_address') }}</h2>
                <p class="text-sm text-gray-700 whitespace-pre-line mb-6">{{ $customer->billing_address }}</p>
            @endif

            @if($customer->shipping_address)
                <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('customers.shipping_address') }}</h2>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $customer->shipping_address }}</p>
            @endif
        </div>
    </div>
</div>
@endsection

