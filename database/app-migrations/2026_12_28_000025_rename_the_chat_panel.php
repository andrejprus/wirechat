<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/** The chat panel is "chats": stored invites and links to this application follow. */
return new class extends Migration
{
    public function up(): void
    {
        $invites = (new (Wirechat::inviteModelClass()))->getTable();
        if (Schema::hasTable($invites)) {
            DB::table($invites)->where('panel_id', 'test')->update(['panel_id' => 'chats']);
        }

        $messages = (new (Wirechat::messageModelClass()))->getTable();
        if (Schema::hasTable($messages)) {
            $base = rtrim((string) config('app.url'), '/');
            $old = $base.'/test/';
            // Only the address changes, and the message does not count as edited.
            DB::table($messages)->whereRaw('instr(body, ?) > 0', [$old])->update([
                'body' => DB::raw('replace(body, '.DB::getPdo()->quote($old).', '.DB::getPdo()->quote($base.'/chats/').')'),
            ]);
        }
    }

    public function down(): void
    {
        // Rows written since then cannot be told from the renamed ones.
    }
};
