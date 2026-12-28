<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Foundation\Console\ConfigCacheCommand;

/** config:cache must not copy the key from its file into bootstrap/cache. */
final class CacheConfigWithoutKey extends ConfigCacheCommand
{
    /** @return array<string, mixed> */
    #[\Override]
    protected function getFreshConfiguration()
    {
        $config = parent::getFreshConfiguration();

        if ((string) ($config['security']['key_file'] ?? '') !== '') {
            $config['app']['key'] = null;
            $config['app']['previous_keys'] = [];
        }

        return $config;
    }
}
