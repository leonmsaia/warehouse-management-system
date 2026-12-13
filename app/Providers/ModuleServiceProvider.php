<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * List of modules to load
     */
    protected array $modules = [
        'Auth',
        'Catalog',
        'Partners',
        'Warehouse',
        'Sales',
        'Purchases',
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        foreach ($this->modules as $module) {
            $this->loadModuleRoutes($module);
            $this->loadModuleMigrations($module);
            $this->loadModuleViews($module);
        }
    }

    /**
     * Load routes for a module
     */
    protected function loadModuleRoutes(string $module): void
    {
        $routesPath = app_path("Modules/{$module}/routes.php");
        
        if (file_exists($routesPath)) {
            Route::middleware(['web', 'auth'])
                ->prefix(strtolower($module))
                ->group($routesPath);
        }

        // API routes
        $apiRoutesPath = app_path("Modules/{$module}/routes-api.php");
        if (file_exists($apiRoutesPath)) {
            Route::middleware(['api', 'auth:sanctum'])
                ->prefix("api/v1/" . strtolower($module))
                ->group($apiRoutesPath);
        }
    }

    /**
     * Load migrations for a module
     */
    protected function loadModuleMigrations(string $module): void
    {
        $migrationsPath = app_path("Modules/{$module}/database/migrations");
        
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * Load views for a module
     */
    protected function loadModuleViews(string $module): void
    {
        $viewsPath = app_path("Modules/{$module}/views");
        
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, strtolower($module));
        }
    }
}

