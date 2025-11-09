<?php

namespace Rpvirtual\LaravelApiModule\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ApiModulesInstallCommand extends Command
{
    protected $signature = 'moduleapi:install';

    protected $description = 'Initial setup for Laravel API Modules';

    protected $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        parent::__construct();
        $this->filesystem = $filesystem;
    }

    public function handle()
    {
        $this->info('Installing Laravel API Modules...');

        $this->configureAutoload();

        $this->createModulesDirectory();

        $this->info('✅ Installation completed!');
        $this->line('You can now start creating modules using: php artisan moduleapi:make ModuleName');
    }

    protected function configureAutoload()
    {
        $composerPath = base_path('composer.json');

        try {
            $composer = json_decode($this->filesystem->get($composerPath), true, 512, JSON_THROW_ON_ERROR);

            if (!isset($composer['autoload']['psr-4']['Modules\\'])) {
                $composer['autoload']['psr-4']['Modules\\'] = 'Modules/';

                $this->filesystem->put(
                    $composerPath,
                    json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                );

                $this->runComposerDumpAutoload();
            }
        } catch (\Exception $e) {
            $this->warn('Could not configure autoload automatically.');
            $this->line('Please add the following manually to composer.json:');
            $this->line('"autoload": {');
            $this->line('    "psr-4": {');
            $this->line('        "Modules\\\\": "Modules/"');
            $this->line('    }');
            $this->line('}');
            $this->line('Then run: composer dump-autoload');
        }
    }

    protected function runComposerDumpAutoload()
    {
        $this->info('Updating Composer autoload...');

        try {
            $composer = $this->findComposer();
            $command = PHP_OS_FAMILY === 'Windows' ? '"' . $composer . '"' : $composer;

            $process = Process::fromShellCommandline($command . ' dump-autoload');
            $process->setTimeout(300);
            $process->setWorkingDirectory(base_path());

            $process->mustRun();

            $this->info('Autoload updated successfully.');
        } catch (ProcessFailedException $e) {
            $this->warn('Could not update autoload automatically.');
            $this->line('Please run the following command manually:');
            $this->line('  composer dump-autoload');
            $this->line('Error: ' . $e->getMessage());
        }
    }
    protected function findComposer()
    {
        // 1. Check for local composer.phar
        if ($this->filesystem->exists($composer = base_path('composer.phar'))) {
            return $this->escapePath($composer);
        }

        // 2. Check for Windows global composer
        if (PHP_OS_FAMILY === 'Windows') {
            // Common Windows paths for Composer
            $paths = [
                getenv('LOCALAPPDATA') . '\\Programs\\Composer\\bin\\composer',
                getenv('APPDATA') . '\\Composer\\vendor\\bin\\composer',
                'C:\\Program Files\\Composer\\bin\\composer',
                'C:\\ProgramData\\ComposerSetup\\bin\\composer'
            ];

            foreach ($paths as $path) {
                if ($this->filesystem->exists($path)) {
                    return $this->escapePath($path);
                }
            }
        }

        // 3. Check global composer (Linux/Mac)
        if (function_exists('exec') && $path = exec('which composer')) {
            return trim($path);
        }

        // 4. Fallback
        return 'composer';
    }

    protected function escapePath($path)
    {
        return str_replace(' ', '\ ', $path);
    }

    protected function createModulesDirectory()
    {
        $modulesPath = base_path('Modules');

        if ($this->filesystem->exists(base_path('Modules'))) {
            $this->info('Modules directory already exists.');
        }

        if (!$this->filesystem->exists($modulesPath)) {
            $this->filesystem->makeDirectory($modulesPath);
            $this->info('Modules directory created at the root of the project.');
        }
    }
}
