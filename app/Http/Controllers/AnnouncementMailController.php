<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Moderation\Announcement;
use App\Services\Banners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The page a link in an announcement letter opens. The address is signed for one
 * account. Opening it counts nothing, as mail scanners follow links: the button does.
 */
class AnnouncementMailController
{
    public function show(Request $request, int $announcement, int $user): View
    {
        $one = Announcement::query()->scopes(['sent'])->findOrFail($announcement);

        return view('app::announcement', ['announcement' => $one, 'action' => $request->fullUrl()]);
    }

    public function store(Request $request, int $announcement, int $user, Banners $banners): RedirectResponse
    {
        $banners->read(User::query()->findOrFail($user), Announcement::query()->scopes(['sent'])->findOrFail($announcement), 'mail');

        return redirect($request->fullUrl())->with('status', __('account::usercard.done'));
    }
}
