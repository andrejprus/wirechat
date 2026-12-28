<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;

/** The photo of an account or a group, found from its id alone. For staff who may see that kind of record. */
final class PhotoController
{
    public function __invoke(string $kind, int $id): StreamedResponse
    {
        abort_unless(request()->user()?->canAdminister($kind === 'user' ? 'users.view' : 'groups.view'), 403);

        if ($kind === 'user') {
            $user = User::query()->findOrFail($id);
            $path = ProfilePhoto::path($user);
            $disk = Storage::disk('local');
        } else {
            $path = Wirechat::groupModelClass()::query()->findOrFail($id)->cover?->file_path;
            $disk = Storage::disk(Wirechat::storage()->diskOf((string) $path));
        }

        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
