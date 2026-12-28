<?php

namespace App\Mcp;

use App\Mcp\Tools\Counts;
use App\Mcp\Tools\Health;
use App\Mcp\Tools\QueueStatus;
use App\Mcp\Tools\RecentErrors;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * The application's own MCP server, over stdio only (routes/ai.php). Every tool
 * reads and none returns message contents, names, addresses, job payloads or
 * the text of an exception.
 */
#[Name('Wirechat')]
#[Version('1.0.0')]
#[Instructions('Read-only state of this Wirechat installation: health, queues and failed jobs, record counts and recent errors. No message contents or personal data.')]
class WirechatServer extends Server
{
    protected array $tools = [
        Health::class,
        QueueStatus::class,
        Counts::class,
        RecentErrors::class,
    ];
}
