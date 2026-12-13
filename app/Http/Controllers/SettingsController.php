<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function index(): View
    {
        $this->authorize('view users'); // Using view users permission for now

        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');
        
        $locale = Setting::get('app.locale', config('app.locale', 'en'));
        $smtpHost = Setting::get('mail.host', config('mail.mailers.smtp.host', ''));
        $smtpPort = Setting::get('mail.port', config('mail.mailers.smtp.port', '587'));
        $smtpUsername = Setting::get('mail.username', config('mail.mailers.smtp.username', ''));
        $smtpPassword = Setting::get('mail.password', config('mail.mailers.smtp.password', ''));
        $smtpEncryption = Setting::get('mail.encryption', config('mail.mailers.smtp.encryption', 'tls'));
        $smtpFromAddress = Setting::get('mail.from.address', config('mail.from.address', ''));
        $smtpFromName = Setting::get('mail.from.name', config('mail.from.name', ''));

        return view('settings.index', compact(
            'locale',
            'smtpHost',
            'smtpPort',
            'smtpUsername',
            'smtpPassword',
            'smtpEncryption',
            'smtpFromAddress',
            'smtpFromName'
        ));
    }

    public function updateLocalization(Request $request): RedirectResponse
    {
        $this->authorize('view users');

        $validated = $request->validate([
            'locale' => 'required|string|in:en,es,fr,pt',
        ]);

        Setting::set('app.locale', $validated['locale'], 'string', 'localization', 'Application locale');

        // Update config cache
        config(['app.locale' => $validated['locale']]);

        return redirect()->route('settings.index')
            ->with('success', 'Localization settings updated successfully.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $this->authorize('view users');

        $validated = $request->validate([
            'smtp_host' => 'required|string|max:255',
            'smtp_port' => 'required|integer|min:1|max:65535',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string',
            'smtp_encryption' => 'nullable|string|in:tls,ssl',
            'from_address' => 'required|email|max:255',
            'from_name' => 'required|string|max:255',
        ]);

        Setting::set('mail.host', $validated['smtp_host'], 'string', 'email', 'SMTP Host');
        Setting::set('mail.port', $validated['smtp_port'], 'integer', 'email', 'SMTP Port');
        Setting::set('mail.username', $validated['smtp_username'] ?? '', 'string', 'email', 'SMTP Username');
        Setting::set('mail.password', $validated['smtp_password'] ?? '', 'string', 'email', 'SMTP Password');
        Setting::set('mail.encryption', $validated['smtp_encryption'] ?? 'tls', 'string', 'email', 'SMTP Encryption');
        Setting::set('mail.from.address', $validated['from_address'], 'string', 'email', 'From Email Address');
        Setting::set('mail.from.name', $validated['from_name'], 'string', 'email', 'From Name');

        // Update config
        config([
            'mail.mailers.smtp.host' => $validated['smtp_host'],
            'mail.mailers.smtp.port' => $validated['smtp_port'],
            'mail.mailers.smtp.username' => $validated['smtp_username'] ?? '',
            'mail.mailers.smtp.password' => $validated['smtp_password'] ?? '',
            'mail.mailers.smtp.encryption' => $validated['smtp_encryption'] ?? 'tls',
            'mail.from.address' => $validated['from_address'],
            'mail.from.name' => $validated['from_name'],
        ]);

        return redirect()->route('settings.index')
            ->with('success', 'Email settings updated successfully.');
    }

    public function testEmail(Request $request): RedirectResponse
    {
        $this->authorize('view users');

        $request->validate([
            'test_email' => 'required|email',
        ]);

        try {
            \Mail::raw('This is a test email from Minerva WMS.', function ($message) use ($request) {
                $message->to($request->test_email)
                    ->subject('Test Email - Minerva WMS');
            });

            return redirect()->route('settings.index')
                ->with('success', 'Test email sent successfully to ' . $request->test_email);
        } catch (\Exception $e) {
            return redirect()->route('settings.index')
                ->with('error', 'Failed to send test email: ' . $e->getMessage());
        }
    }
}

