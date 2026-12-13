<?php

namespace App\Modules\Settings\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class SettingsController extends Controller
{
    public function index(): View
    {
        $this->authorize('view users');

        $settings = [
            'app_name' => Setting::get('app_name', config('app.name', 'Minerva WMS')),
            'app_locale' => Setting::get('app_locale', config('app.locale', 'en')),
            'app_timezone' => Setting::get('app_timezone', config('app.timezone', 'UTC')),
            'api_token' => Setting::get('api_token', ''),
            'mail_mailer' => Setting::get('mail_mailer', config('mail.default', 'smtp')),
            'mail_host' => Setting::get('mail_host', config('mail.mailers.smtp.host', '')),
            'mail_port' => Setting::get('mail_port', config('mail.mailers.smtp.port', 587)),
            'mail_username' => Setting::get('mail_username', config('mail.mailers.smtp.username', '')),
            'mail_encryption' => Setting::get('mail_encryption', config('mail.mailers.smtp.encryption', '')),
            'mail_from_address' => Setting::get('mail_from_address', config('mail.from.address', '')),
            'mail_from_name' => Setting::get('mail_from_name', config('mail.from.name', '')),
        ];

        $availableLocales = [
            'en' => 'English',
            'es' => 'Español',
            'fr' => 'Français',
            'pt' => 'Português',
        ];

        return view('settings.index', compact('settings', 'availableLocales'));
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('edit users');

        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'app_locale' => 'required|string|in:en,es,fr,pt',
            'app_timezone' => 'required|string',
            'api_token' => 'nullable|string|max:255',
            'mail_mailer' => 'required|string|in:smtp,sendmail,mailgun,ses,postmark,log',
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|string|in:tls,ssl',
            'mail_from_address' => 'required|email|max:255',
            'mail_from_name' => 'required|string|max:255',
        ]);

        // Save settings to database
        Setting::updateOrCreate(['key' => 'app_name'], ['value' => $validated['app_name'], 'type' => 'string', 'group' => 'app']);
        Setting::updateOrCreate(['key' => 'app_locale'], ['value' => $validated['app_locale'], 'type' => 'string', 'group' => 'app']);
        Setting::updateOrCreate(['key' => 'app_timezone'], ['value' => $validated['app_timezone'], 'type' => 'string', 'group' => 'app']);
        
        if (!empty($validated['api_token'])) {
            Setting::updateOrCreate(['key' => 'api_token'], ['value' => $validated['api_token'], 'type' => 'string', 'group' => 'api']);
        }
        
        Setting::updateOrCreate(['key' => 'mail_mailer'], ['value' => $validated['mail_mailer'], 'type' => 'string', 'group' => 'mail']);
        Setting::updateOrCreate(['key' => 'mail_host'], ['value' => $validated['mail_host'], 'type' => 'string', 'group' => 'mail']);
        Setting::updateOrCreate(['key' => 'mail_port'], ['value' => (string)$validated['mail_port'], 'type' => 'integer', 'group' => 'mail']);
        
        if (!empty($validated['mail_username'])) {
            Setting::updateOrCreate(['key' => 'mail_username'], ['value' => $validated['mail_username'], 'type' => 'string', 'group' => 'mail']);
        }
        
        if (!empty($validated['mail_password'])) {
            Setting::updateOrCreate(['key' => 'mail_password'], ['value' => $validated['mail_password'], 'type' => 'string', 'group' => 'mail']);
        }
        
        Setting::updateOrCreate(['key' => 'mail_encryption'], ['value' => $validated['mail_encryption'] ?? '', 'type' => 'string', 'group' => 'mail']);
        Setting::updateOrCreate(['key' => 'mail_from_address'], ['value' => $validated['mail_from_address'], 'type' => 'string', 'group' => 'mail']);
        Setting::updateOrCreate(['key' => 'mail_from_name'], ['value' => $validated['mail_from_name'], 'type' => 'string', 'group' => 'mail']);

        // Clear config cache
        Artisan::call('config:clear');

        return redirect()->route('settings.index')
            ->with('success', __('settings.updated_successfully'));
    }
}
