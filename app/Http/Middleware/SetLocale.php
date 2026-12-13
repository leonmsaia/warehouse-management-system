<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Modules\Settings\Models\Setting;
use Carbon\Carbon;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get locale from settings or use default
        $locale = Setting::get('app_locale', config('app.locale', 'en'));
        
        // Set the application locale
        app()->setLocale($locale);
        
        // Set Carbon locale for date formatting
        Carbon::setLocale($locale);
        
        return $next($request);
    }
}

