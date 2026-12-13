<?php

if (!function_exists('module_path')) {
    /**
     * Get the path to a module
     */
    function module_path(string $module, string $path = ''): string
    {
        $basePath = app_path("Modules/{$module}");
        
        return $path ? "{$basePath}/{$path}" : $basePath;
    }
}

if (!function_exists('document_number')) {
    /**
     * Generate a document number with prefix and sequence
     */
    function document_number(string $prefix, string $type = 'default'): string
    {
        $sequence = \DB::table('sequences')
            ->where('type', $type)
            ->where('prefix', $prefix)
            ->lockForUpdate()
            ->value('next_number') ?? 1;

        \DB::table('sequences')
            ->updateOrInsert(
                ['type' => $type, 'prefix' => $prefix],
                ['next_number' => $sequence + 1]
            );

        return sprintf('%s-%06d', $prefix, $sequence);
    }
}

