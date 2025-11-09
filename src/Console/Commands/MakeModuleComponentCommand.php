<?php

namespace Rpvirtual\LaravelApiModule\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Rpvirtual\LaravelApiModule\Traits\HandlesStubs;

class MakeModuleComponentCommand extends Command
{
    use HandlesStubs;

    protected $signature = 'moduleapi:make-component 
                          {module : Module name (e.g. Blog)}
                          {component : Component type (observer|event|command|policy|job|service|interface|seeder|migration)}
                          {name : Component name (e.g. BlogCreated or table name for migration)}
                          {--force : Overwrite existing files}';

    protected $description = 'Create a new component for an API module';

    protected $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        parent::__construct();
        $this->filesystem = $filesystem;
    }

    public function handle()
    {
        $module = $this->argument('module');
        $componentType = $this->argument('component');
        $componentName = $this->argument('name');
        $force = $this->option('force');

        // Validar tipo de componente
        $validComponents = ['observer', 'event', 'command', 'policy', 'job', 'service', 'interface', 'seeder', 'migration'];
        if (!in_array($componentType, $validComponents)) {
            $this->error("Invalid component type. Use: " . implode(', ', $validComponents));
            return;
        }

        // Verificar si el módulo existe
        $modulePath = base_path("Modules/{$module}");
        if (!$this->filesystem->isDirectory($modulePath)) {
            $this->error("Module [{$module}] does not exist!");
            return;
        }

        if ($componentType === 'migration') {
            $this->generateMigration($module, $componentName, $force);
            return;
        }

        // Generar otros componentes
        $this->generateComponent($module, $componentType, $componentName, $force);
    }

    protected function generateComponent($module, $componentType, $componentName, $force)
    {
        $componentDir = ucfirst(Str::plural($componentType));
        $targetDir = base_path("Modules/{$module}/{$componentDir}");
        $filePath = "{$targetDir}/{$componentName}.php";

        if (!$force && $this->filesystem->exists($filePath)) {
            $this->error("Component [{$componentName}] already exists!");
            return;
        }

        try {
            $content = $this->getStubContent("{$componentType}.stub", [
                '{{namespace}}' => "Modules\\{$module}\\{$componentDir}",
                '{{class}}' => $componentName,
                '{{module}}' => $module,
                // Puedes añadir más replacements según necesites
            ]);

            $this->filesystem->ensureDirectoryExists($targetDir);
            $this->filesystem->put($filePath, $content);

            $this->info("{$componentDir} [{$componentName}] created successfully in module [{$module}]!");
            $this->line("Path: {$filePath}");
        } catch (\Exception $e) {
            $this->error("Failed to create component: " . $e->getMessage());
        }
    }

    protected function generateMigration($module, $migrationName, $force)
    {
        // Extraer el nombre de la tabla del nombre de migración (create_[table]_table)
        $tableName = str_replace(['create_', '_table'], '', $migrationName);

        // Nombre completo del archivo CON TIMESTAMP
        $fileName = date('Y_m_d_His') . '_' . $migrationName . '.php'; 

        // Ruta completa dentro del módulo
        $migrationDir = base_path("Modules/{$module}/Database/Migrations");
        $filePath = "{$migrationDir}/{$fileName}";

        if (!$force && $this->filesystem->exists($filePath)) {
            $this->error("Migration [{$fileName}] already exists!");
            return;
        }

        try {
            // Obtener el stub correcto usando el trait
            $stubPath = $this->getStubPath('MigrationWithColumns.stub', 'Resource');

            $content = str_replace(
                [
                    '{{table}}',
                    '{{module}}',
                    '{{migration}}'
                ],
                [
                    $tableName,
                    $module,
                    $migrationName
                ],
                $this->filesystem->get($stubPath)
            );

            // Aseguramos que exista el directorio
            $this->filesystem->ensureDirectoryExists($migrationDir);
            $this->filesystem->put($filePath, $content);

            $this->info("Migration created successfully!");
            $this->line("Module: {$module}");
            $this->line("Table: {$tableName}");
            $this->line("Path: {$filePath}");
        } catch (\Exception $e) {
            $this->error("Migration creation failed: " . $e->getMessage());
        }
    }
}
