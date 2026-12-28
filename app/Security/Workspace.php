<?php

declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/** A directory only its owner can enter, for files that hold plain data for a moment. */
final class Workspace
{
    public readonly string $path;

    public function __construct(string $beside)
    {
        $this->path = $beside.'/.wirechat-'.bin2hex(random_bytes(8));

        if (! @mkdir($this->path, 0700)) {
            throw new RuntimeException('Cannot create a working directory in '.$beside.'.');
        }

        // Restoring works beside the database, in the project: never to be committed.
        file_put_contents($this->file('.gitignore'), "*\n");
    }

    public function file(string $name): string
    {
        return $this->path.'/'.$name;
    }

    public function remove(): void
    {
        foreach (array_diff(@scandir($this->path) ?: [], ['.', '..']) as $name) {
            @unlink($this->file($name));
        }

        @rmdir($this->path);
    }
}
