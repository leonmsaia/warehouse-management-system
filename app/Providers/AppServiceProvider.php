<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Modules\Settings\Models\Setting;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(ModuleServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        
        // Set locale from settings if available
        try {
            if (Schema::hasTable('settings')) {
                $locale = Setting::get('app_locale', config('app.locale', 'en'));
                app()->setLocale($locale);
                Carbon::setLocale($locale);
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // During first install the database or settings table may not exist yet.
        }
    }
}

