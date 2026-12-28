# Laravel Boost

## Tools
- Laravel Boost is an MCP server with tools for this application. Prefer its tools over manual alternatives.
- `database-schema` shows the tables; `database-query` runs read-only queries. The database holds real accounts: read only what the task needs and never copy it out.
- `get-absolute-url` gives the right scheme and host for a project URL.
- The `wirechat` MCP server of this application reports health, queues, counts and recent errors.

## Searching Documentation
- Use `search-docs` before changes that depend on Laravel ecosystem APIs. It returns documentation for the installed versions.
- Pass a `packages` array to narrow the results, and several broad queries such as `['rate limiting', 'routing rate limiting']`. Do not put package names in the queries.

## Artisan
- Run Artisan commands on the command line: `php artisan list`, `php artisan route:list --except-vendor`, `php artisan config:show app.name`.
