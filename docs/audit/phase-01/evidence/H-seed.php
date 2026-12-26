<?php

// Synthetic data for H-browser.mjs. Run ONLY in a throwaway copy (see H-setup.sh), after `migrate:fresh --seed`.
// One private chat with 1100 messages (20 a day, every 10th a reply) and 30 short chats for the chat list.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['broadcasting.default' => 'null']);

$me = User::where('email', 'demo@example.test')->firstOrFail();
$friend = User::where('email', 'friend@example.test')->firstOrFail();
auth()->login($me);
$table = config('wirechat.table_prefix', 'wirechat_').'messages';

DB::transaction(function () use ($me, $friend, $table) {
    for ($i = 1; $i <= 30; $i++) {
        $u = User::query()->forceCreate(['name' => "Synthetic Person $i", 'email' => "s$i@example.test", 'password' => 'password', 'email_verified_at' => now()]);
        $me->sendMessageTo($u, "Hello $i");
    }
    $ids = [];
    for ($i = 0; $i < 1100; $i++) {
        [$from, $to] = $i % 2 ? [$me, $friend] : [$friend, $me];
        $m = $from->sendMessageTo($to, "Synthetic message number $i ".str_repeat('lorem ipsum ', $i % 7));
        $at = now()->subDays(intdiv(1099 - $i, 20))->startOfDay()->addMinutes(($i % 20) * 2);
        DB::table($table)->where('id', $m->id)->update(['created_at' => $at, 'updated_at' => $at]
            + ($i % 10 === 9 ? ['reply_id' => $ids[$i - 3]] : []));
        $ids[] = $m->id;
    }
    file_put_contents('H-conversation.txt', (string) $m->conversation_id);
});
echo 'messages '.DB::table($table)->count()."\n";
