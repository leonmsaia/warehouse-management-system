<?php

namespace App\Modules\Users\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SecurityController extends Controller
{
    /**
     * Display security settings.
     */
    public function index(): View
    {
        $user = auth()->user();
        
        // Get active sessions (simplified - in production use proper session management)
        $sessions = [];
        
        return view('users.security.index', compact('user', 'sessions'));
    }

    /**
     * Show password change form.
     */
    public function showPasswordForm(): View
    {
        return view('users.security.password');
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('security.index')
            ->with('success', __('users.password_updated_successfully'));
    }

    /**
     * Logout from all other devices.
     */
    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        Auth::guard('web')->logoutOtherDevices($request->input('password'));
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($request->user()->getAuthPassword()));
        return redirect()->route('security.index')->with('success', __('users.logged_out_other_devices'));
    }
}

