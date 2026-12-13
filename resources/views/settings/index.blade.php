@extends('layouts.admin')

@section('title', __('settings.title'))

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">{{ __('settings.title') }}</h1>
    <p class="text-gray-600 mt-1">{{ __('settings.description') }}</p>
</div>

<form method="POST" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')

    <!-- Application Settings -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('settings.application_settings') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="app_name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.app_name') }}</label>
                <input type="text" id="app_name" name="app_name" value="{{ old('app_name', $settings['app_name']) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('app_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="app_locale" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.language') }}</label>
                <select id="app_locale" name="app_locale" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    @foreach($availableLocales as $code => $name)
                        <option value="{{ $code }}" {{ old('app_locale', $settings['app_locale']) == $code ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                @error('app_locale') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="app_timezone" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.timezone') }}</label>
                <select id="app_timezone" name="app_timezone" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="UTC" {{ old('app_timezone', $settings['app_timezone']) == 'UTC' ? 'selected' : '' }}>UTC</option>
                    <option value="America/Argentina/Buenos_Aires" {{ old('app_timezone', $settings['app_timezone']) == 'America/Argentina/Buenos_Aires' ? 'selected' : '' }}>Buenos Aires (GMT-3)</option>
                    <option value="America/Mexico_City" {{ old('app_timezone', $settings['app_timezone']) == 'America/Mexico_City' ? 'selected' : '' }}>Mexico City (GMT-6)</option>
                    <option value="America/New_York" {{ old('app_timezone', $settings['app_timezone']) == 'America/New_York' ? 'selected' : '' }}>New York (GMT-5)</option>
                    <option value="Europe/London" {{ old('app_timezone', $settings['app_timezone']) == 'Europe/London' ? 'selected' : '' }}>London (GMT+0)</option>
                    <option value="Europe/Madrid" {{ old('app_timezone', $settings['app_timezone']) == 'Europe/Madrid' ? 'selected' : '' }}>Madrid (GMT+1)</option>
                </select>
                @error('app_timezone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="api_token" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.api_token') }}</label>
                <div class="flex gap-2">
                    <input type="text" id="api_token" name="api_token" value="{{ old('api_token', $settings['api_token']) }}" class="flex-1 border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ __('settings.api_token_placeholder') }}">
                    <button type="button" onclick="generateApiToken()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-4 rounded-md">
                        {{ __('settings.generate_token') }}
                    </button>
                </div>
                <p class="mt-1 text-xs text-gray-500">{{ __('settings.api_token_help') }}</p>
                @error('api_token') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <!-- Email Settings -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4 border-b pb-2">{{ __('settings.email_settings') }}</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="mail_mailer" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.mail_driver') }}</label>
                <select id="mail_mailer" name="mail_mailer" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="smtp" {{ old('mail_mailer', $settings['mail_mailer']) == 'smtp' ? 'selected' : '' }}>SMTP</option>
                    <option value="sendmail" {{ old('mail_mailer', $settings['mail_mailer']) == 'sendmail' ? 'selected' : '' }}>Sendmail</option>
                    <option value="mailgun" {{ old('mail_mailer', $settings['mail_mailer']) == 'mailgun' ? 'selected' : '' }}>Mailgun</option>
                    <option value="ses" {{ old('mail_mailer', $settings['mail_mailer']) == 'ses' ? 'selected' : '' }}>Amazon SES</option>
                    <option value="postmark" {{ old('mail_mailer', $settings['mail_mailer']) == 'postmark' ? 'selected' : '' }}>Postmark</option>
                    <option value="log" {{ old('mail_mailer', $settings['mail_mailer']) == 'log' ? 'selected' : '' }}>Log (Testing)</option>
                </select>
                @error('mail_mailer') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_host" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.smtp_host') }}</label>
                <input type="text" id="mail_host" name="mail_host" value="{{ old('mail_host', $settings['mail_host']) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_host') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_port" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.smtp_port') }}</label>
                <input type="number" id="mail_port" name="mail_port" value="{{ old('mail_port', $settings['mail_port']) }}" required min="1" max="65535" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_port') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_username" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.smtp_username') }}</label>
                <input type="text" id="mail_username" name="mail_username" value="{{ old('mail_username', $settings['mail_username']) }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_username') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_password" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.smtp_password') }}</label>
                <input type="password" id="mail_password" name="mail_password" placeholder="{{ __('settings.password_placeholder') }}" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_encryption" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.smtp_encryption') }}</label>
                <select id="mail_encryption" name="mail_encryption" class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">{{ __('settings.none') }}</option>
                    <option value="tls" {{ old('mail_encryption', $settings['mail_encryption']) == 'tls' ? 'selected' : '' }}>TLS</option>
                    <option value="ssl" {{ old('mail_encryption', $settings['mail_encryption']) == 'ssl' ? 'selected' : '' }}>SSL</option>
                </select>
                @error('mail_encryption') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_from_address" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.from_email') }}</label>
                <input type="email" id="mail_from_address" name="mail_from_address" value="{{ old('mail_from_address', $settings['mail_from_address']) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_from_address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mail_from_name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('settings.from_name') }}</label>
                <input type="text" id="mail_from_name" name="mail_from_name" value="{{ old('mail_from_name', $settings['mail_from_name']) }}" required class="w-full border rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                @error('mail_from_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-4">
        <a href="{{ route('dashboard') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded-md">
            {{ __('common.cancel') }}
        </a>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-md">
            {{ __('settings.save_settings') }}
        </button>
    </div>
</form>

<script>
function generateApiToken() {
    // Generate a random 64-character token
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let token = '';
    for (let i = 0; i < 64; i++) {
        token += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('api_token').value = token;
}
</script>
@endsection

