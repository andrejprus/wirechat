<?php

namespace App\Mcp\Tools;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Wirechat\Wirechat\Facades\Wirechat;

#[Description('How many accounts, conversations, messages, attachments, reports and appeals there are. Totals only, soft deleted rows included.')]
#[IsReadOnly]
class Counts extends Tool
{
    public function handle(): ResponseFactory
    {
        $tables = [
            'accounts' => 'users',
            'conversations' => (new (Wirechat::conversationModelClass()))->getTable(),
            'messages' => (new (Wirechat::messageModelClass()))->getTable(),
            'attachments' => (new (Wirechat::attachmentModelClass()))->getTable(),
            'reports' => 'reports',
            'appeals' => 'appeals',
        ];

        return Response::structured(array_map(
            static fn (string $table): ?int => Schema::hasTable($table) ? DB::table($table)->count() : null,
            $tables,
        ));
    }
}
