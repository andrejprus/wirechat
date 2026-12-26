<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\PanelRegistry;

class HiddenAttachment extends Attachment
{
    #[Override]
    protected static function booted(): void
    {
        static::addGlobalScope('none', fn (Builder $query) => $query->whereRaw('1 = 0'));
    }
}

class UnregisteredPanelProvider extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel->id('unregistered');
    }
}

beforeEach(function () {
    testPanelProvider()->attachments();
    Storage::fake('public');
});

/** A conversation between two users with one file, served by the protected route. */
function requestAttachment(?User $sender = null): array
{
    $sender ??= User::factory()->create();
    $conversation = $sender->createConversationWith(User::factory()->create());
    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('media', [UploadedFile::fake()->image('a.png')])->call('sendMessage');
    config(['wirechat.storage.protect_attachments' => true]);
    $attachment = Attachment::latest('id')->firstOrFail();
    auth()->logout();

    return [$sender, $attachment, $attachment->url];
}

function missingUrl(string $url, Attachment $attachment): string
{
    return str_replace('/attachments/'.$attachment->id, '/attachments/999999', $url);
}

it('serves a found attachment to a member', function () {
    [$sender, , $url] = requestAttachment();

    $this->actingAs($sender)->get($url)->assertOk();
});

it('answers a missing id with 404', function () {
    [$sender, $attachment, $url] = requestAttachment();

    $this->actingAs($sender)->get(missingUrl($url, $attachment))->assertNotFound();
});

it('refuses an attachment of a conversation the user is not in', function () {
    [, , $url] = requestAttachment();

    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
});

it('gives a signed-in user the same answer for a missing attachment and a forbidden one', function (string $who) {
    config(['app.debug' => false]);
    [, $attachment, $url] = requestAttachment();
    $user = $who === 'outsider' ? User::factory()->create() : User::factory()->unverified()->create();
    $answers = fn (): array => array_map(
        fn (TestResponse $response): array => [$response->getStatusCode(), $response->getContent()],
        [$this->actingAs($user)->get($url), $this->actingAs($user)->getJson($url)],
    );

    $forbidden = $answers();
    $attachment->delete();

    expect($answers())->toBe($forbidden)
        ->and(array_column($forbidden, 0))->toBe([404, 404]);
})->with(['outsider', 'without panel access']);

it('takes the id from the route, not from the query string', function () {
    [$sender, $own, $url] = requestAttachment();
    [, $foreign] = requestAttachment();

    $response = $this->actingAs($sender)->get($url.'&attachment='.$foreign->id)->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain($own->file_name);
});

it('checks the user before it looks the id up', function () {
    [, $attachment, $url] = requestAttachment();

    $this->get(missingUrl($url, $attachment))->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create())->get(missingUrl($url, $attachment))->assertNotFound();
});

it('accepts a user of another guard of the panel', function () {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
    testPanelProvider()->guards(['web', 'admin'])->attachments();
    [$sender, , $url] = requestAttachment();

    $this->actingAs(Admin::factory()->create(), 'admin')->get($url)->assertNotFound();
    auth('admin')->logout();
    $this->actingAs($sender, 'web')->get($url)->assertOk();
});

it('requires a login on a configured guard even for a member with a web session', function () {
    [$sender, , $url] = requestAttachment();
    config(['auth.guards.staff' => ['driver' => 'session', 'provider' => 'users']]);
    testPanelProvider()->guards(['staff']);

    $this->actingAs($sender, 'web')->get($url)->assertUnauthorized();
    $this->actingAs($sender, 'staff')->get($url)->assertOk();
});

it('looks the id up in the configured attachment model', function () {
    [$sender, , $url] = requestAttachment();
    config(['wirechat.models.attachment' => HiddenAttachment::class]);

    $this->actingAs($sender)->get($url)->assertNotFound();
});

it('treats an unknown panel as the default panel', function () {
    [$sender, $attachment] = requestAttachment();
    $url = route('wirechat.attachment', ['attachment' => $attachment->id, 'panel' => 'nope']);

    $this->get($url)->assertUnauthorized();
    $this->actingAs($sender)->get($url)->assertOk();
});

it('does not let the query string load a panel provider', function () {
    [$sender, $attachment] = requestAttachment();

    $this->actingAs($sender)
        ->get(route('wirechat.attachment', ['attachment' => $attachment->id, 'panel' => UnregisteredPanelProvider::class]))
        ->assertOk();

    expect(app(PanelRegistry::class)->all())->not->toHaveKey('unregistered');
});

it('treats a panel that is not a string as the default panel', function () {
    [$sender, , $url] = requestAttachment();

    $this->actingAs($sender)->get(Str::before($url, '?').'?panel[]=test')->assertOk();
});

it('keeps working when the application rejects unknown fields in form requests', function () {
    [$sender, , $url] = requestAttachment();
    FormRequest::failOnUnknownFields();

    $this->actingAs($sender)->get($url.'&v=2')->assertOk();
});
