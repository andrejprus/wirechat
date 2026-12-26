<?php

use App\Http\Middleware\SetLocale;
use App\Livewire\Account\Profile;
use App\Models\Admin;
use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('offers the signed-in account a profile editor, appearance, language and logout', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Livewire::actingAs($user)->test(Index::class, ['panel' => 'test'])
        ->assertSee($user->email)->assertDontSee($other->email)
        ->assertSeeHtml("component: 'app.settings.profile'")
        ->assertSeeHtml('dusk="settings-edit-profile"')
        ->assertSeeHtml('dusk="settings-theme-system"')
        ->assertSeeHtml('dusk="settings-theme-light"')
        ->assertSeeHtml('dusk="settings-theme-dark"')
        ->assertSeeHtml('action="'.route('locale.update').'"')
        ->assertSeeHtml('action="'.route('logout').'"');

    Livewire::test(Index::class, ['panel' => 'test', 'widget' => true])
        ->assertDontSeeHtml('dusk="settings-appearance"')
        ->assertSeeHtml('dusk="locale"')
        ->assertSeeHtml('dusk="logout"');
});

it('changes only the current account name and returns to the updated window', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $address = $user->email;
    $original = $other->name;

    Livewire::actingAs($user)->test('app.settings.profile', ['panel' => 'test'])
        ->assertSet('name', $user->name)
        ->assertSee($address)
        ->assertDontSeeHtml('name="email"')
        ->set('name', '  Лена   Ким  ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('wc-profile-updated')
        ->assertDispatched('closeChatListDrawer');

    expect($user->refresh()->name)->toBe('Лена Ким')
        ->and($user->email)->toBe($address)
        ->and($other->refresh()->name)->toBe($original);

    Livewire::test(Index::class)->assertSee('Лена Ким')->assertSee('ЛК');
});

it('rejects invalid names without dismissing the editor', function (mixed $name, string $rule) {
    $user = User::factory()->create(['name' => 'Unchanged']);

    Livewire::actingAs($user)->test(Profile::class)
        ->set('name', $name)->call('save')
        ->assertHasErrors(['name' => $rule])
        ->assertSeeHtml('aria-invalid="true"')
        ->assertSeeHtml('role="alert"')
        ->assertNotDispatched('wc-profile-updated')
        ->assertNotDispatched('closeChatListDrawer');

    expect($user->fresh()->name)->toBe('Unchanged');
})->with([['   ', 'required'], [str_repeat('Я', 256), 'max'], [['Alice'], 'string']]);

it('refuses guest, unverified, foreign-model and inaccessible panel profile requests', function () {
    Livewire::test(Profile::class)->assertStatus(401);
    Livewire::actingAs(User::factory()->unverified()->create())->test(Profile::class)->assertForbidden();
    Livewire::actingAs(Admin::factory()->create())->test(Profile::class)->assertForbidden();
    Livewire::actingAs(User::factory()->create())->test(Profile::class, ['panel' => 'admin'])->assertForbidden();
});

it('does not save through an editor after the panel turns settings off', function () {
    $user = User::factory()->create(['name' => 'Original']);
    $profile = Livewire::actingAs($user)->test(Profile::class)->set('name', 'Changed');
    testPanelProvider()->settings(false);
    $profile->call('save')->assertNotFound();
    expect($user->fresh()->name)->toBe('Original');
});

it('applies the same appearance choice before first paint on login and chats', function () {
    get('/login')->assertOk()->assertSeeInOrder(['wirechat.appearance', '</head>'], false);
    actingAs(User::factory()->create());
    get('/test')->assertOk()->assertSeeInOrder(['wirechat.appearance', '</head>'], false);
});

it('renders settings search, the native dropdown and appearance for every locale', function () {
    $user = User::factory()->create();

    foreach (SetLocale::LOCALES as $locale => $nativeName) {
        app()->setLocale($locale);
        Livewire::actingAs($user)->test(Index::class)
            ->assertSee(__('wirechat::chats.settings.search.placeholder', locale: $locale))
            ->assertSee(__('wirechat::chats.settings.edit_profile', locale: $locale))
            ->assertSee(__('wirechat::chats.settings.appearance.heading', locale: $locale))
            ->assertSee($nativeName)
            ->assertSeeHtml('dusk="locale-'.$locale.'" selected')
            ->assertDontSee('wirechat::chats.settings.');
    }
});
