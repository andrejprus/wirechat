<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Services\Privacy;

final class ProfilePhotoController
{
    public function __invoke(Request $request, User $owner, string $version): StreamedResponse
    {
        abort_unless($request->user() instanceof User, 403);
        abort_unless(app(Privacy::class)->showsPhoto($owner), 404);
        $path = ProfilePhoto::path($owner);
        abort_unless($path !== null && pathinfo($path, PATHINFO_FILENAME) === $version, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Content-Type' => str_ends_with($path, '.webp') ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
