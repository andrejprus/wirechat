#!/bin/sh
# Agent E inventories. Run from a clone at b7e36f471ae90a238f90cfc2d9514b4a860e9d72.
echo '## static state';   grep -rnE 'static \??[A-Za-z\\]* ?\$' src --include='*.php' | grep -v function
echo '## container';      grep -nE 'singleton\(|scoped\(' src/WirechatServiceProvider.php
echo '## cache + limits'; grep -rnE 'Cache::|\$cache->|RateLimiter::|#\[Computed' src
echo '## dispatch sites'; grep -rnE 'broadcast\(|::dispatch\(|event\(new|->transaction\(|afterCommit' src
echo '## events';         grep -nE '^class .*implements' src/Events/*.php src/Jobs/*.php
echo '## memo';           grep -rn '??=' src --include='*.php'
echo '## client';         grep -rnE 'getListeners|echo-private|Echo\.private|connection\.bind' src resources/views
echo '## authorization';  grep -rnE 'abort_unless|abort_if|abort\(|Access::' src/Livewire src/Models src/Traits src/Http src/Middleware
