<?php

namespace App\Support;

class StudentDocumentFile
{
    public static function path(?string $storedPath): ?string
    {
        if (!$storedPath || !str_starts_with($storedPath, 'imagesapi/') || str_contains($storedPath, "\0")) {
            return null;
        }

        $root = realpath(public_path('imagesapi'));
        $file = realpath(public_path($storedPath));

        return $root !== false && $file !== false
            && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)
                ? $file
                : null;
    }

    public static function publicUrl(?string $storedPath): ?string
    {
        if (!$storedPath || !str_starts_with($storedPath, 'imagesapi/') || str_contains($storedPath, "\0")) {
            return null;
        }

        $segments = explode('/', $storedPath);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, '\\')) {
                return null;
            }
        }

        return asset(implode('/', array_map('rawurlencode', $segments)));
    }
}
