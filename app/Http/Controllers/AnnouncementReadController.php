<?php

namespace App\Http\Controllers;

use App\Moderation\Announcement;
use App\Services\Banners;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "I have read it": the banner does not come back for this account. */
class AnnouncementReadController
{
    public function __invoke(Request $request, int $announcement, Banners $banners): RedirectResponse
    {
        $banners->read($request->user(), Announcement::query()->whereNotNull('sent_at')->findOrFail($announcement));

        return back();
    }
}
