<?php

// Synthetic data for the browser checks (F-*.mjs). Run ONLY inside a throwaway copy of the repository, from its root,
// after `php artisan migrate:fresh --seed`. Copy setup: .env from .env.example with APP_URL=http://127.0.0.1:8857,
// SESSION_SECURE_COOKIE=false, MAIL_MAILER=array, an absolute DB_DATABASE inside the copy, Reverb port 8858;
// resources/js/app.js wsPort/wssPort 8858 and forceTLS false; DemoServiceProvider allowed_origins + '127.0.0.1';
// routes /widget (a page with <livewire:wirechat />) and /other (wire:navigate target); `npm run build`.
// Node scripts need playwright-core and axe-core in their own directory and a cached Playwright chromium.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['broadcasting.default' => 'null']);
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;

$me = User::where('email', 'demo@example.test')->first();
Model::unguard();
auth()->login($me);
$friend = User::where('email', 'friend@example.test')->first();
$mk = fn (string $name, int $i) => User::query()->create(['name' => $name, 'email' => "s$i@example.test", 'password' => 'password', 'email_verified_at' => now()]);
$long = $mk(str_repeat('Longunbrokenname', 6), 1);
$rtl = $mk('مستخدم تجريبي', 2);
$others = [$long, $rtl];
for ($i = 3; $i < 40; $i++) {
    $others[] = $mk("Synthetic Person $i", $i);
}
foreach ($others as $u) {
    $me->sendMessageTo($u, 'Hello '.$u->id);
}
$me->sendMessageTo($rtl, 'مرحبا! هذه رسالة تجريبية طويلة قليلاً.');
$rtl->sendMessageTo($me, 'أهلاً وسهلاً 123');
$me->sendMessageTo($long, str_repeat('A', 400));
$long->sendMessageTo($me, '<script>alert(1)</script> & https://example.test/'.str_repeat('x', 200));
for ($i = 0; $i < 150; $i++) {
    ($i % 2 ? $me : $friend)->sendMessageTo($i % 2 ? $friend : $me, "Synthetic message number $i");
}
$g = $me->createGroup(str_repeat('GroupNameWithoutSpaces', 3), 'Synthetic description');
foreach ([$friend, $long, $rtl, $others[2]] as $u) {
    $g->addParticipant($u);
}
foreach ([$me, $friend, $long] as $i => $u) {
    $u->sendMessageTo($g, "group message $i");
}
echo 'users '.User::count().' messages '.Message::count()."\n";
