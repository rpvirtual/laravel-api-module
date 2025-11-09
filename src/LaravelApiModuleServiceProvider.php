<?php

namespace Rpvirtual\LaravelApiModule;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Rpvirtual\LaravelApiModule\Console\Commands\ModuleApiMakeCommand;
use Rpvirtual\LaravelApiModule\Console\Commands\ApiModulesInstallCommand;
use Rpvirtual\LaravelApiModule\Console\Commands\MakeModuleComponentCommand;

class LaravelApiModuleServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        $this->registerApiModules();
    }

    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->commands([
            ApiModulesInstallCommand::class,
            ModuleApiMakeCommand::class,
            MakeModuleComponentCommand::class,
        ]);

        $this->mergeConfigFrom(
            __DIR__ . '/../config/laravel-api-modules.php',
            'laravel-api-modules'
        );
    }

    /**
     * Detecta y registra automáticamente:
     * - Rutas API
     * - Migraciones
     * - Config
     * - Traducciones
     */
    protected function registerApiModules(): void
    {
        $modulesPath = base_path('Modules');

        if (!File::exists($modulesPath)) {
            return;
        }

        foreach (File::directories($modulesPath) as $modulePath) {
            $moduleName = basename($modulePath);

            // 🛣️ Registrar rutas API
            $apiRoutes = "$modulePath/routes/api.php";
            if (File::exists($apiRoutes)) {
                Route::middleware('api')
                    ->prefix('api')
                    ->group($apiRoutes);
            }

            // 🗃️ Registrar migraciones
            $migrationPath = "$modulePath/Database/Migrations";
            if (File::isDirectory($migrationPath)) {
                $this->loadMigrationsFrom($migrationPath);
            }

            // ⚙️ Registrar configuraciones
            $configPath = "$modulePath/config/config.php";
            if (File::exists($configPath)) {
                $this->mergeConfigFrom($configPath, strtolower($moduleName));
            }

            // 🌐 Registrar traducciones
            $langPath = "$modulePath/resources/lang";
            if (File::isDirectory($langPath)) {
                $this->loadTranslationsFrom($langPath, strtolower($moduleName));
            }

            // 🧠 Registrar policies, observers, listeners, etc. si existen
            $providerPath = "$modulePath/app/Providers/{$moduleName}ServiceProvider.php";
            if (file_exists($providerPath)) {
                require_once $providerPath;

                $namespace = "Modules\\{$moduleName}\\App\\Providers\\{$moduleName}ServiceProvider";

                if (class_exists($namespace)) {
                    $this->app->register($namespace);
                } else {
                    logger()->warning("⚠️ No se pudo registrar el provider {$namespace}");
                }
            }
        }
    }
}
