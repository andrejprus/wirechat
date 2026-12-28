<?php

/*
 * MCP servers of the application (laravel/mcp, a development dependency). Local
 * only: `php artisan mcp:start wirechat` speaks over stdin and stdout, for a
 * client on this machine. There is no web endpoint.
 */

use App\Mcp\WirechatServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::local('wirechat', WirechatServer::class);
