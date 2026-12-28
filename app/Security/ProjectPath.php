<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Settings that name a file keep it relative to the project root, so the folder works wherever
 * it is copied to. An absolute path is taken as it is.
 */
final class ProjectPath
{
    public static function resolve(string $path): string
    {
        return $path === '' || str_starts_with($path, '/') ? $path : base_path($path);
    }

    /** Whether an existing directory is the project folder or lies in it. */
    public static function contains(string $directory): bool
    {
        return str_starts_with($directory.'/', (realpath(base_path()) ?: base_path()).'/');
    }

    /** Whether a directory is the named one, kept out of Git, archives and the web root. */
    public static function is(string $directory, string $name): bool
    {
        return $directory === (realpath(base_path()) ?: base_path()).'/'.$name;
    }
}
