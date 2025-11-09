<?php

namespace Rpvirtual\LaravelApiModule\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Rpvirtual\LaravelApiModule\Traits\HandlesStubs;

class ModuleApiMakeCommand extends Command
{
    use HandlesStubs;

    protected $signature = 'moduleapi:make {name : Nombre del módulo}
                            {--resource : Crear con CRUD completo}
                            {--force : Sobrescribir archivos existentes}';

    protected $description = 'Crea un nuevo módulo API';

    protected $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        parent::__construct();
        $this->filesystem = $filesystem;
    }

    public function handle()
    {
        $moduleName = $this->argument('name');
        $isResource = $this->option('resource');
        $force = $this->option('force');

        if (!preg_match('/^[a-zA-Z]+$/', $moduleName)) {
            $this->error('El nombre del módulo solo debe contener letras');
            return;
        }

        try {
            $this->createDirectoryStructure($moduleName);
            $this->generateModuleFiles($moduleName, $isResource, $force);
            $this->generateCommonFiles($moduleName, $isResource, $force);
        } catch (\Exception $e) {
            $this->error("Error al crear el módulo: " . $e->getMessage());
            return;
        }

        $this->info("Módulo API [$moduleName] creado como " . ($isResource ? 'CRUD completo' : 'Skeleton'));
    }

    protected function createDirectoryStructure($moduleName)
    {
        $basePath = base_path("Modules/{$moduleName}/app");

        $directories = [
            "$basePath/Http/Controllers",
            "$basePath/Http/Requests",
            "$basePath/Http/Resources",
            "$basePath/Models",
            "$basePath/Services",
            "$basePath/Traits",
            "$basePath/Providers",
            base_path("Modules/{$moduleName}/config"),
            base_path("Modules/{$moduleName}/database/factories"),
            base_path("Modules/{$moduleName}/database/migrations"),
            base_path("Modules/{$moduleName}/database/seeders"),
            base_path("Modules/{$moduleName}/routes"),
            base_path("Modules/{$moduleName}/tests/Feature"),
            base_path("Modules/{$moduleName}/tests/Unit"),
        ];

        foreach ($directories as $directory) {
            if (!$this->filesystem->isDirectory($directory)) {
                $this->filesystem->makeDirectory($directory, 0755, true);
            }
        }
    }

    protected function generateModuleFiles($moduleName, $isResource, $force)
    {
        $moduleNamespace = "Modules\\$moduleName";
        $modelVariable = Str::camel($moduleName);
        $tableName = Str::snake(Str::plural($moduleName));
        $stubSubDir = $this->getStubSubDirectory($isResource);

        // Archivos específicos del módulo
        $moduleFiles = [
            'Model.stub' => "app/Models/{$moduleName}.php",
            'Routes.stub' => "routes/api.php",
        ];

        if ($isResource) {
            $moduleFiles = array_merge($moduleFiles, [
                'ControllerWithCrud.stub' => "app/Http/Controllers/{$moduleName}Controller.php",
                'ServiceWithMethods.stub' => "app/Services/{$moduleName}Service.php",
                'StoreRequestWithValidation.stub' => "app/Http/Requests/Store{$moduleName}Request.php",
                'UpdateRequestWithValidation.stub' => "app/Http/Requests/Update{$moduleName}Request.php",
                'ResourceWithData.stub' => "app/Http/Resources/{$moduleName}Resource.php",
                'FeatureTestWithCrud.stub' => "tests/Feature/{$moduleName}ControllerTest.php",
                'UnitTestWithMethods.stub' => "tests/Unit/{$moduleName}ServiceTest.php",
            ]);
            $configPath = base_path("Modules/{$moduleName}/config/config.php");
            if ($force || !$this->filesystem->exists($configPath)) {
                $this->filesystem->put($configPath, "<?php\n\nreturn [\n    // Opciones de configuración del módulo\n];\n");
            }

            $traitPath = base_path("Modules/{$moduleName}/app/Traits/{$moduleName}ModelTrait.php");

            if ($force || !$this->filesystem->exists($traitPath)) {
                $this->filesystem->put(
                    $traitPath,
                    "<?php\n\nnamespace Modules\\{$moduleName}\\Traits;\n\ntrait {$moduleName}ModelTrait\n{\n    // Métodos comunes del módulo\n}\n"
                );
            }
        } else {
            $moduleFiles = array_merge($moduleFiles, [
                'Controller.stub' => "app/Http/Controllers/{$moduleName}Controller.php",
                'Service.stub' => "app/Services/{$moduleName}Service.php",
            ]);
        }

        // Generar migración
        $this->generateMigration($moduleName, $isResource, $tableName, $stubSubDir);

        // Generar los archivos del módulo
        $this->generateFiles($moduleFiles, $moduleName, $moduleNamespace, $modelVariable, $tableName, $stubSubDir, $force);
    }

    protected function generateCommonFiles($moduleName, $isResource, $force)
    {
        $moduleNamespace = "Modules\\$moduleName";
        $modelVariable = Str::camel($moduleName);
        $tableName = Str::snake(Str::plural($moduleName));

        // Archivos comunes (que no dependen de si es resource o skeleton)
        $commonFiles = [
            // 👇 Asegúrate de indicar correctamente la carpeta Providers
            'ApiServiceProvider.stub' => "app/Providers/{$moduleName}ServiceProvider.php",
        ];

        $this->generateFiles(
            $commonFiles,
            $moduleName,
            $moduleNamespace,
            $modelVariable,
            $tableName,
            null,
            $force
        );
    }

    protected function generateFiles($files, $moduleName, $namespace, $variable, $tableName, $stubSubDir, $force)
    {
        foreach ($files as $stub => $target) {
            $targetPath = base_path("Modules/$moduleName/$target");

            if (!$force && $this->filesystem->exists($targetPath)) {
                $this->warn("El archivo $target ya existe. Usa --force para sobrescribir.");
                continue;
            }

            $replacements = [
                '{{module}}' => $moduleName,
                '{{ module }}' => $moduleName,
                '{{namespace}}' => $namespace,
                '{{ namespace }}' => $namespace,
                '{{class}}' => $moduleName,
                '{{ class }}' => $moduleName,
                '{{model}}' => $moduleName,
                '{{ model }}' => $moduleName,
                '{{table}}' => $tableName,
                '{{variable}}' => $variable,
                '{{namespaceRequest}}' => "{$namespace}\\App\\Http\\Requests",
                '{{namespaceService}}' => "{$namespace}\\App\\Services",
                '{{storeRequest}}' => "Store{$moduleName}Request",
                '{{updateRequest}}' => "Update{$moduleName}Request",
                '{{service}}' => "{$moduleName}Service",
                '{{route}}' => Str::kebab(Str::plural($moduleName)),
                '{{controller}}' => "{$moduleName}Controller",
                '{{lowerModule}}' => strtolower($moduleName),
            ];


            $content = $this->replacePlaceholders(
                $this->filesystem->get($this->getStubPath($stub, $stubSubDir)),
                $replacements
            );

            // Asegurar que el directorio destino existe
            $targetDir = dirname($targetPath);
            if (!$this->filesystem->isDirectory($targetDir)) {
                $this->filesystem->makeDirectory($targetDir, 0755, true);
            }

            $this->filesystem->put($targetPath, $content);
        }
    }

    protected function replacePlaceholders($content, array $replacements)
    {
        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $content
        );
    }

    protected function generateMigration($moduleName, $isResource, $tableName, $stubSubDir)
    {
        $migrationStub = $isResource ? 'MigrationWithColumns.stub' : 'Migration.stub';

        $replacements = [
            '{{table}}' => $tableName,
            '{{isResource}}' => $isResource ? 'true' : 'false',
        ];

        $content = $this->replacePlaceholders(
            $this->filesystem->get($this->getStubPath($migrationStub, $stubSubDir)),
            $replacements
        );

        $migrationFileName = date('Y_m_d_His') . '_create_' . $tableName . '_table.php';
        $this->filesystem->put(
            base_path("Modules/{$moduleName}/Database/Migrations/{$migrationFileName}"),
            $content
        );
    }
}
