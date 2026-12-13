@extends('layouts.admin')

@section('title', __('users.security_settings'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('users.security_settings') }}</h1>
    <p class="text-gray-600 mt-1">{{ __('users.manage_your_security') }}</p>
</div>

@if(session('error'))<div class="bg-red-100 text-red-700 px-4 py-3 rounded mb-6">{{ session('error') }}</div>@endif
@if(session('success'))
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
    {{ session('success') }}
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Change Password -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.change_password') }}</h2>
        
        <form action="{{ route('security.password.update') }}" method="POST">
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
                    <p class="mt-1 text-xs text-gray-500">{{ __('users.password_requirements') }}</p>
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

    <!-- Active Sessions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">{{ __('users.active_sessions') }}</h2>
        
        <div class="space-y-4">
            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ __('users.current_session') }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ __('users.this_device') }}</p>
                    </div>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                        {{ __('users.active') }}
                    </span>
                </div>
            </div>

            @if(count($sessions) > 0)
            @foreach($sessions as $session)
            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $session->device ?? __('users.unknown_device') }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $session->ip ?? __('users.unknown_ip') }}</p>
                    </div>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                        {{ __('users.other_device') }}
                    </span>
                </div>
            </div>
            @endforeach
            @endif

            <p class="text-sm text-gray-600">Se muestra solo esta sesión. Podés cerrar las demás sesiones con tu contraseña.</p>
            <form action="{{ route('security.logout-other-devices') }}" method="POST">@csrf
                <label for="logout_password" class="block text-sm font-medium">Contraseña actual</label>
                <input type="password" name="password" id="logout_password" required autocomplete="current-password" class="w-full border rounded-md py-2 px-3">
                @error('password')<p class="text-red-600">{{ $message }}</p>@enderror
                <button type="submit" class="mt-3 bg-red-600 text-white font-bold py-2 px-4 rounded-md">Cerrar otras sesiones</button>
            </form>
        </div>
    </div>
</div>
@endsection

