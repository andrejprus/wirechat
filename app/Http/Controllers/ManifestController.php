<?php

namespace App\Http\Controllers;

use App\Admin\SettingsCatalogue;
use App\Services\Admin\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * public/manifest.json with the pictures and name an administrator saved. Only
 * linked when there is something of theirs; otherwise the file is served.
 */
class ManifestController
{
    public function __invoke(Settings $settings): JsonResponse
    {
        $manifest = (array) json_decode((string) file_get_contents(public_path('manifest.json')), true);

        if (filled($name = $settings->get('interface.name'))) {
            $manifest['name'] = $manifest['short_name'] = $name;
        }

        // The logo is what a phone puts on the home screen; without one, the icon.
        // Only a square picture of at least 512 pixels can stand in for the set
        // that ships: a smaller one would stop the application being installable.
        $path = (string) ($settings->get('interface.logo') ?: $settings->get('interface.icon'));
        $size = $path !== '' && Storage::disk('public')->exists($path) ? getimagesize(Storage::disk('public')->path($path)) : false;

        if ($size !== false && $size[0] === $size[1] && $size[0] >= 512) {
            $manifest['icons'] = [['src' => SettingsCatalogue::url($path), 'sizes' => $size[0].'x'.$size[1], 'type' => $size['mime']]];
        }

        return response()->json($manifest, headers: ['Content-Type' => 'application/manifest+json'], options: JSON_UNESCAPED_SLASHES);
    }
}
