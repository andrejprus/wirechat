<?php

use App\Models\User;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Tests\Application\ApplicationTestCase;
use Wirechat\Wirechat\Tests\TestCase;

require_once __DIR__.'/Support/FilesystemSnapshots.php';

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/
uses(TestCase::class)->in('Unit', 'Feature');
// The application around the package, apart from the tests of the package.
uses(ApplicationTestCase::class)->in('Application');
/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('assertUsesTrait', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * The user models of the tests show no subtitle. Gives every user one, as a
 * host application may, so the places that render it can be checked.
 */
function giveUsersSubtitles(): void
{
    $subtitle = fn (User $user) => $user->setRawAttributes(
        [...$user->getAttributes(), 'wirechat_subtitle' => "@member-{$user->getKey()}"],
        sync: true,
    );

    User::created($subtitle);
    User::retrieved($subtitle);
}

function testPanelProvider(): Panel
{
    return Wirechat::getPanel('test');
}

function primaryInviteFor(User $owner): Invite
{
    return $owner->createGroup('Group')->group->inviteLinks()->create([
        'panel_id' => testPanelProvider()->getId(),
        'created_by_id' => $owner->getKey(),
        'created_by_type' => $owner->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);
}
