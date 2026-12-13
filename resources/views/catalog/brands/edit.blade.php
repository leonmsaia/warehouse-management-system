@extends('layouts.admin')

@section('title', __('brands.edit'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('brands.edit') }}</h1>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <form method="POST" action="{{ route('brands.update', $brand) }}">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('brands.name') }} *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $brand->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('brands.description') }}</label>
            <textarea id="description" name="description" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('description', $brand->description) }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="logo" class="block text-sm font-medium text-gray-700 mb-2">{{ __('brands.logo') }} (URL)</label>
            <input type="text" id="logo" name="logo" value="{{ old('logo', $brand->logo) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('logo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="website" class="block text-sm font-medium text-gray-700 mb-2">{{ __('brands.website') }}</label>
            <input type="url" id="website" name="website" value="{{ old('website', $brand->website) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('website') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label class="flex items-center">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $brand->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <span class="ml-2 text-sm text-gray-700">{{ __('common.active') }}</span>
            </label>
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('brands.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
                {{ __('common.cancel') }}
            </a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                {{ __('common.update') }}
            </button>
        </div>
    </form>
</div>
@endsection

