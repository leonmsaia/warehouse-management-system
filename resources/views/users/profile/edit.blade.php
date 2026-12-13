@extends('layouts.admin')

@section('title', __('users.profile'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('users.profile') }}</h1>
    <p class="text-gray-600 mt-1">{{ __('users.manage_your_profile') }}</p>
</div>

@if(session('success'))
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
    {{ session('success') }}
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Profile Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.profile_information') }}</h2>
        
        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.name') }} *</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                        class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500 @error('name') border-red-500 @enderror">
                    @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.email') }} *</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                        class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500 @error('email') border-red-500 @enderror">
                    @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @if($user->email_verified_at)
                    <p class="mt-1 text-xs text-green-600">{{ __('users.email_verified') }}: {{ $user->email_verified_at->format('d/m/Y H:i') }}</p>
                    @else
                    <p class="mt-1 text-xs text-yellow-600">{{ __('users.email_not_verified') }}</p>
                    @endif
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                        {{ __('common.save') }}
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Change Password -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.change_password') }}</h2>
        
        <form action="{{ route('profile.password.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.current_password') }} *</label>
                    <input type="password" name="current_password" id="current_password" required
                        class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500 @error('current_password') border-red-500 @enderror">
                    @error('current_password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.new_password') }} *</label>
                    <input type="password" name="password" id="password" required
                        class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500 @error('password') border-red-500 @enderror">
                    @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.confirm_new_password') }} *</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
                        {{ __('users.update_password') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Delete Account -->
<div class="bg-white rounded-lg shadow p-6 mt-6">
    <h2 class="text-xl font-semibold text-red-900 mb-4">{{ __('users.delete_account') }}</h2>
    <p class="text-sm text-gray-600 mb-4">{{ __('users.delete_account_warning') }}</p>
    
    <form action="{{ route('profile.destroy') }}" method="POST" onsubmit="return confirm('{{ __('users.confirm_delete_account') }}');">
        @csrf
        @method('DELETE')

        <div class="mb-4">
            <label for="delete_password" class="block text-sm font-medium text-gray-700 mb-2">{{ __('users.password') }} *</label>
            <input type="password" name="password" id="delete_password" required
                class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500 @error('password', 'userDeletion') border-red-500 @enderror">
            @error('password', 'userDeletion')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('users.delete_account') }}
        </button>
    </form>
</div>
@endsection

