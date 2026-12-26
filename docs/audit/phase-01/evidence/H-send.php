<?php

// The friend sends one message, broadcast through Reverb. Used by H-browser.mjs in the throwaway copy.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Jobs\NotifyParticipants;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$me = User::where('email', 'demo@example.test')->firstOrFail();
$friend = User::where('email', 'friend@example.test')->firstOrFail();
auth()->login($friend);
$message = $friend->sendMessageTo($me, 'Incoming synthetic message '.($argv[1] ?? ''));
// The model method does not broadcast; do what Chat::dispatchMessageCreatedEvent() does.
broadcast(new MessageCreated($message, 'test'));
NotifyParticipants::dispatch($message->conversation, $message, 'test');
