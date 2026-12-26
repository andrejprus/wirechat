<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Wirechat\Wirechat\Facades\Wirechat;

// Model booting, polymorphic pivot names and DELETE compilation (Laravel 13 guide).

test('every package model boots without creating an instance of itself', function () {
    Model::clearBootedModels();
    $models = [];

    foreach (File::files(dirname(__DIR__, 3).'/app/Models') as $file) {
        if (! str_contains($file->getContents(), 'namespace Wirechat\\Wirechat\\Models;')) {
            continue;
        }

        $class = 'Wirechat\\Wirechat\\Models\\'.$file->getFilenameWithoutExtension();

        if (is_subclass_of($class, Model::class)) {
            $models[] = new $class;
        }
    }

    expect(count($models))->toBeGreaterThan(8);
});

test('the conversations relation uses the configured participants table', function () {
    expect(User::factory()->create()->conversations()->getTable())->toBe(Wirechat::participantModelTable());
});

test('deletes carry no join, order or limit', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $conversation = $owner->createGroup('Group');
    $participant = $conversation->addParticipant($member);
    $message = $owner->sendMessageTo($conversation, 'hello');
    $member->sendMessageTo($conversation, 'reply');

    $deletes = [];
    DB::listen(function ($query) use (&$deletes) {
        if (str_starts_with(strtolower($query->sql), 'delete')) {
            $deletes[] = strtolower($query->sql);
        }
    });

    $this->actingAs($owner);
    $message->deleteFor($owner);
    $participant->removeByAdmin($owner);
    $conversation->addParticipant($member, undoAdminRemovalAction: true);
    $conversation->group->delete();
    $conversation->forceDelete();

    expect($deletes)->not->toBeEmpty()
        ->and(preg_grep('/\b(join|order by|limit)\b/', $deletes))->toBe([]);
});
