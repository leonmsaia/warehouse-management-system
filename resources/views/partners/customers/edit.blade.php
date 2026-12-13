@extends('layouts.admin')

@section('title', __('customers.edit_customer'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('customers.edit_customer') }}</h1>
</div>

<form method="POST" action="{{ route('customers.update', $customer) }}" class="bg-white rounded-lg shadow p-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.name') }} *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $customer->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="legal_name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.legal_name') }}</label>
            <input type="text" name="legal_name" id="legal_name" value="{{ old('legal_name', $customer->legal_name) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('legal_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tax_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.tax_id') }}</label>
            <input type="text" name="tax_id" id="tax_id" value="{{ old('tax_id', $customer->tax_id) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('tax_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email', $customer->email) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.phone') }}</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $customer->phone) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if(config('wms.legacy_commercial'))
<div>
            <label for="payment_terms" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.payment_terms') }} *</label>
            <select name="payment_terms" id="payment_terms" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="cash" {{ old('payment_terms', $customer->payment_terms) === 'cash' ? 'selected' : '' }}>{{ __('customers.cash') }}</option>
                <option value="net_7" {{ old('payment_terms', $customer->payment_terms) === 'net_7' ? 'selected' : '' }}>{{ __('customers.net_7') }}</option>
                <option value="net_15" {{ old('payment_terms', $customer->payment_terms) === 'net_15' ? 'selected' : '' }}>{{ __('customers.net_15') }}</option>
                <option value="net_30" {{ old('payment_terms', $customer->payment_terms) === 'net_30' ? 'selected' : '' }}>{{ __('customers.net_30') }}</option>
            </select>
            @error('payment_terms') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
@endif

        @if(config('wms.legacy_commercial'))
<div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">{{ __('common.status') }} *</label>
            <select name="status" id="status" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>{{ __('customers.active') }}</option>
                <option value="inactive" {{ old('status', $customer->status) === 'inactive' ? 'selected' : '' }}>{{ __('customers.inactive') }}</option>
            </select>
            @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="md:col-span-2">
            <label for="billing_address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.billing_address') }}</label>
            <textarea name="billing_address" id="billing_address" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('billing_address', $customer->billing_address) }}</textarea>
            @error('billing_address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
@endif

        <div class="md:col-span-2">
            <label for="shipping_address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('customers.shipping_address') }}</label>
            <textarea name="shipping_address" id="shipping_address" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('shipping_address', $customer->shipping_address) }}</textarea>
            @error('shipping_address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.update') }}
        </button>
        <a href="{{ route('customers.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>
@endsection

