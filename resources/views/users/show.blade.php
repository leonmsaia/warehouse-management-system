@extends('layouts.admin')

@section('title', __('users.user_details'))

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('users.user_details') }}: {{ $user->name }}</h1>
    <div class="flex gap-4">
        @can('edit users')
        <a href="{{ route('users.edit', $user) }}" class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-6 rounded-md">
            {{ __('common.edit') }}
        </a>
        @endcan
        <a href="{{ route('users.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.back') }}
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- User Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.user_information') }}</h2>
        
        <div class="space-y-4">
            <div>
                <label class="text-sm font-medium text-gray-500">{{ __('users.name') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $user->name }}</p>
            </div>
            
            <div>
                <label class="text-sm font-medium text-gray-500">{{ __('users.email') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $user->email }}</p>
            </div>
            
            <div>
                <label class="text-sm font-medium text-gray-500">{{ __('users.email_verified_at') }}</label>
                <p class="mt-1 text-sm text-gray-900">
                    @if($user->email_verified_at)
                        {{ $user->email_verified_at->format('d/m/Y H:i') }}
                    @else
                        <span class="text-red-600">{{ __('users.not_verified') }}</span>
                    @endif
                </p>
            </div>
            
            <div>
                <label class="text-sm font-medium text-gray-500">{{ __('users.created_at') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $user->created_at->format('d/m/Y H:i') }}</p>
            </div>
            
            <div>
                <label class="text-sm font-medium text-gray-500">{{ __('users.updated_at') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $user->updated_at->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    </div>

    <!-- Roles & Permissions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.roles_and_permissions') }}</h2>
        
        <div class="mb-6">
            <label class="text-sm font-medium text-gray-500 mb-2 block">{{ __('users.roles') }}</label>
            <div class="flex flex-wrap gap-2">
                @forelse($user->roles as $role)
                <span class="px-3 py-1 text-sm font-semibold rounded-full bg-indigo-100 text-indigo-800">
                    {{ $role->name }}
                </span>
                @empty
                <span class="text-sm text-gray-400">{{ __('users.no_roles') }}</span>
                @endforelse
            </div>
        </div>

        <div>
            <label class="text-sm font-medium text-gray-500 mb-2 block">{{ __('users.permissions') }}</label>
            <div class="max-h-64 overflow-y-auto">
                <div class="flex flex-wrap gap-2">
                    @forelse($user->getAllPermissions() as $permission)
                    <span class="px-2 py-1 text-xs rounded bg-gray-100 text-gray-700">
                        {{ $permission->name }}
                    </span>
                    @empty
                    <span class="text-sm text-gray-400">{{ __('users.no_permissions') }}</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

