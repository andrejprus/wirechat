<?php

use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Setting;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\JoinRequestData;
use Wirechat\Wirechat\Support\MessageMeta;
use Wirechat\Wirechat\Support\MessageRequestData;

/** A host override that redeclares `$casts`. */
class SettingWithOwnCasts extends Setting
{
    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];
}

/** A host override that casts the column differently. */
class SettingWithArrayObject extends Setting
{
    protected $casts = ['data' => AsArrayObject::class];
}

class SettingWithEncryptedData extends Setting
{
    protected $casts = ['data' => 'encrypted:array'];
}

dataset('typed columns', [
    'settings' => [Setting::class, 'data', 'typed_data', UserSettings::class],
    'attachment meta' => [Attachment::class, 'meta', 'typed_meta', AttachmentMeta::class],
    'message meta' => [Message::class, 'meta', 'typed_meta', MessageMeta::class],
    'message request data' => [MessageRequest::class, 'data', 'typed_data', MessageRequestData::class],
    'join request data' => [JoinRequest::class, 'data', 'typed_data', JoinRequestData::class],
]);

/** Column contents as an earlier version, a host or a broken import may have left them. */
function storedColumnValues(): array
{
    return [
        'SQL null' => null,
        'JSON null' => 'null',
        'empty object' => '{}',
        'empty list' => '[]',
        'broken JSON' => '{bad',
        'number' => '5',
        'string' => '"text"',
        'unknown keys' => '{"custom":{"nested":[1,2]},"size":"12"}',
        'other formatting' => '{ "sound_enabled" : false,  "pending_messages": 2.0, "note": "a\/b \u00e9" }',
        'wrong types' => '{"size":[],"image":"x","video":5,"edited_at":null,"pending_messages":"x","invite_id":[],"token":7}',
    ];
}

/** Inserts a row around Eloquent, so nothing casts what is stored. */
function insertRawRow(string $class, string $column, ?string $value): Model
{
    $model = new $class;

    $row = match (true) {
        $model instanceof Setting => ['owner_type' => 'user', 'owner_id' => 1],
        $model instanceof Attachment => ['attachable_type' => 'group', 'attachable_id' => 1, 'file_path' => '', 'file_name' => 'a', 'original_name' => 'a', 'mime_type' => 'text/plain', 'url' => ''],
        $model instanceof Message => ['conversation_id' => 1, 'participant_id' => 1, 'type' => 'text'],
        $model instanceof MessageRequest => ['sender_type' => 'user', 'sender_id' => 1, 'recipient_type' => 'user', 'recipient_id' => 2, 'status' => 'pending'],
        $model instanceof JoinRequest => ['joinable_type' => 'group', 'joinable_id' => 1, 'requester_type' => 'user', 'requester_id' => 1, 'status' => 'pending'],
    };

    DB::statement('PRAGMA foreign_keys = OFF');
    $id = DB::table($model->getTable())->insertGetId($row + [$column => $value, 'created_at' => now(), 'updated_at' => now()]);

    return $class::query()->withoutGlobalScopes()->findOrFail($id);
}

function rawColumn(Model $model, string $column): ?string
{
    return DB::table($model->getTable())->where('id', $model->getKey())->value($column);
}

it('reads stored rows as before and never rewrites them', function (string $class, string $column, string $typed, string $type) {
    foreach (storedColumnValues() as $name => $stored) {
        DB::table((new $class)->getTable())->delete();
        $model = insertRawRow($class, $column, $stored);

        // What the `array` cast returned before the typed attribute existed.
        $before = $stored === null ? null : json_decode($stored, true);

        expect($model->{$column})->toBe($before, $name)
            ->and($model->{$typed})->toBeInstanceOf($type, $name);

        // The `body` accessor of a message takes its meta as `?array`, typed access or not.
        if ($class !== Message::class || $before === null || is_array($before)) {
            expect($model->toArray())->not->toHaveKey($typed)
                ->and($model->toArray()[$column])->toBe($before, $name);
        }

        json_encode($model->{$typed}, JSON_THROW_ON_ERROR);

        // Saving something else after the typed read leaves the column alone.
        $model->setUpdatedAt(now()->addMinute());
        expect($model->isDirty($column))->toBeFalse($name);
        // Quietly: the saving hook of a message writes `meta` itself (see below).
        $model->saveQuietly();

        // Assigning back what was read is not a change either.
        $model->{$typed} = $model->{$typed};
        expect($model->isDirty($column))->toBeFalse($name);
        $model->saveQuietly();

        expect(rawColumn($model, $column))->toBe($stored, $name);
    }
})->with('typed columns');

it('does not change what an ordinary message save does to meta', function (?string $stored) {
    $message = insertRawRow(Message::class, 'meta', $stored);
    $twin = insertRawRow(Message::class, 'meta', $stored);

    $message->typed_meta;
    $message->setUpdatedAt(now()->addMinute())->save();
    $twin->setUpdatedAt(now()->addMinute())->save();

    expect(rawColumn($message, 'meta'))->toBe(rawColumn($twin, 'meta'));
})->with([null, 'null', '{}', '{bad', '{"custom":1}']);

it('takes null, an array or its own value object', function (string $class, string $column, string $typed, string $type) {
    $model = insertRawRow($class, $column, null);

    $model->{$typed} = ['custom' => 'kept', 'sound_enabled' => false];
    $model->save();

    expect(json_decode(rawColumn($model, $column), true))->toHaveKey($type === UserSettings::class ? 'sound_enabled' : 'custom')
        ->and($model->fresh()->{$typed})->toBeInstanceOf($type);

    $model->{$typed} = null;
    $model->save();

    expect(rawColumn($model, $column))->toBeNull();

    expect(fn () => $model->{$typed} = 'text')->toThrow(InvalidArgumentException::class);
})->with('typed columns');

it('survives serialization for queued jobs', function (string $class, string $column, string $typed, string $type) {
    $model = insertRawRow($class, $column, '{"custom":1}');
    $model->{$typed};

    $restored = unserialize(serialize($model));

    expect($restored->{$typed})->toBeInstanceOf($type)
        ->and($restored->{$column})->toBe(['custom' => 1])
        ->and($restored->isDirty())->toBeFalse();
})->with('typed columns');

it('stores only changed settings and keeps keys it does not know', function () {
    $setting = insertRawRow(Setting::class, 'data', '{"custom":"x","sound_enabled":false}');

    $settings = $setting->typed_data;
    expect($settings->sound_enabled)->toBeFalse()->and($settings->read_receipts_enabled)->toBeTrue();

    // A copy: changing it does nothing until it is assigned.
    $settings->sound_enabled = true;
    $settings->read_receipts_enabled = false;
    expect($setting->typed_data->sound_enabled)->toBeFalse();

    $setting->typed_data = $settings;
    $setting->save();

    expect($setting->fresh()->data)->toBe(['custom' => 'x', 'read_receipts_enabled' => false]);
});

it('keeps unknown keys when an attachment or message is written through its value object', function () {
    $attachment = insertRawRow(Attachment::class, 'meta', '{"size":"12","custom":true,"image":{"width":4,"height":2}}');

    expect($attachment->typed_meta->size())->toBe(12)
        ->and($attachment->size)->toBe(12)
        ->and($attachment->typed_meta->image())->toBe(['width' => 4, 'height' => 2])
        ->and($attachment->typed_meta->video())->toBe([]);

    $message = insertRawRow(Message::class, 'meta', '{"custom":true,"encryption":{"v":1}}');
    $message->typed_meta = $message->typed_meta->edited(now());

    expect($message->isEdited())->toBeTrue()
        ->and($message->meta)->toHaveKeys(['custom', 'edited_at'])
        ->and($message->meta)->not->toHaveKey('encryption');
});

it('reserves and releases pending messages on invalid stored data', function () {
    foreach ([null, '{bad', '"text"', '{"custom":1}'] as $stored) {
        DB::table((new MessageRequest)->getTable())->delete();
        $request = insertRawRow(MessageRequest::class, 'data', $stored);

        expect($request->reservePendingMessages(2, 5))->toBeTrue();
        $request->releasePendingMessages(1);

        expect($request->fresh()->data['pending_messages'])->toBe(1)
            ->and($request->fresh()->data['custom'] ?? null)->toBe($stored === '{"custom":1}' ? 1 : null);
    }
});

it('keeps model overrides working', function (string $class) {
    config()->set('wirechat.models.setting', $class);

    $setting = insertRawRow($class, 'data', null);
    $setting->typed_data = new UserSettings(sound_enabled: false);
    $setting->save();

    $fresh = $setting->fresh();

    expect($fresh)->toBeInstanceOf($class)
        ->and($fresh->typed_data->sound_enabled)->toBeFalse()
        ->and(collect($fresh->data)->all())->toBe(['sound_enabled' => false]);

    if ($class === SettingWithEncryptedData::class) {
        expect(rawColumn($setting, 'data'))->not->toContain('sound_enabled');
    }
})->with([SettingWithOwnCasts::class, SettingWithArrayObject::class, SettingWithEncryptedData::class]);

it('lets a model keep its own cast of the same name', function () {
    $model = new class extends Setting
    {
        protected $casts = ['typed_data' => 'string'];
    };

    expect($model->getCasts()['typed_data'])->toBe('string');
});
