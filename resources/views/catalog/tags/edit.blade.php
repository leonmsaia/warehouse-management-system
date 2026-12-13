@extends('layouts.admin')

@section('title', __('tags.edit'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('tags.edit') }}</h1>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <form method="POST" action="{{ route('tags.update', $tag) }}">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('tags.name') }} *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $tag->name) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('tags.description') }}</label>
            <textarea id="description" name="description" rows="3" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('description', $tag->description) }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('tags.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
                {{ __('common.cancel') }}
            </a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                {{ __('common.update') }}
            </button>
        </div>
    </form>
</div>
@endsection

