@extends('layouts.admin')

@section('title', __('suppliers.create_supplier'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('suppliers.create_supplier') }}</h1>
</div>

<form method="POST" action="{{ route('suppliers.store') }}" class="bg-white rounded-lg shadow p-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.name') }} *</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="legal_name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.legal_name') }}</label>
            <input type="text" name="legal_name" id="legal_name" value="{{ old('legal_name') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('legal_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tax_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.tax_id') }}</label>
            <input type="text" name="tax_id" id="tax_id" value="{{ old('tax_id') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('tax_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.phone') }}</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="lead_time_days" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.lead_time_days') }} *</label>
            <input type="number" name="lead_time_days" id="lead_time_days" value="{{ old('lead_time_days', 7) }}" required min="0" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('lead_time_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">{{ __('common.status') }} *</label>
            <select name="status" id="status" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>{{ __('suppliers.active') }}</option>
                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>{{ __('suppliers.inactive') }}</option>
            </select>
            @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="md:col-span-2">
            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('suppliers.address') }}</label>
            <textarea name="address" id="address" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('address') }}</textarea>
            @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.save') }}
        </button>
        <a href="{{ route('suppliers.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
    </div>
</form>
@endsection

