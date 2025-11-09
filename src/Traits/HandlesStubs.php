<?php

namespace Rpvirtual\LaravelApiModule\Traits;

trait HandlesStubs
{
    /**
     * Get the base path to the stubs directory.
     *
     * @return string
     */
    protected function getStubsBasePath()
    {
        return dirname(__DIR__, 3) . '/laravel-api-module/stubs/';
    }

    /**
     * Get the full path to a stub file.
     *
     * @param string $stubName
     * @param string|null $subDirectory
     * @return string
     */
    protected function getStubPath($stubName, $subDirectory = null)
    {
        $basePath = $this->getStubsBasePath();
        
        // Si el stub está en un subdirectorio (como Resource o Skeleton)
        if ($subDirectory) {
            return $basePath . $subDirectory . '/' . $stubName;
        }
        
        // Buscar el stub en la raíz
        $rootStubPath = $basePath . $stubName;
        if (file_exists($rootStubPath)) {
            return $rootStubPath;
        }
        
        // Si no se encuentra en la raíz, buscar en Resource y Skeleton
        foreach (['Resource', 'Skeleton'] as $dir) {
            $path = $basePath . $dir . '/' . $stubName;
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // Si no se encuentra en ningún lado, devolver la ruta de Resource por defecto
        return $basePath . 'Resource/' . $stubName;
    }

    /**
     * Determine the stub subdirectory based on the type.
     *
     * @param bool $isResource
     * @return string
     */
    protected function getStubSubDirectory($isResource)
    {
        return $isResource ? 'Resource' : 'Skeleton';
    }
}