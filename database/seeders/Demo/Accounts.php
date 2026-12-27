<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use App\Services\Account\UpdateProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Facades\Wirechat;

final readonly class Accounts
{
    public function __construct(private Manifest $manifest, private Directory $directory, private MediaLibrary $library) {}

    public static function configuredPassword(): ?string
    {
        $password = config('demo.password');
        Dataset::ensure($password === null || (is_string($password) && strlen($password) >= 12 && strlen($password) <= 72
            && ! preg_match('/[\x00-\x1f]/', $password)), 'Set a local WIRECHAT_DEMO_PASSWORD of 12 to 72 bytes without control characters.');

        return $password;
    }

    /** The password never appears in the manifest, a report, the console log or a URL. */
    public static function password(Manifest $manifest): string
    {
        $generated = $manifest->files()->where('fixture', 'access')->first();
        if (! $generated) {
            $password = self::configuredPassword();
            Dataset::ensure($password !== null, 'The original local WIRECHAT_DEMO_PASSWORD is required.');

            return $password;
        }

        $path = (new Ownership($manifest))->path($generated);
        clearstatcache(true, $path);
        Dataset::ensure(is_file($path) && (DIRECTORY_SEPARATOR !== '/' || (fileperms($path) & 0077) === 0),
            'The local login envelope must exist and remain private.');
        $encrypted = Storage::disk('local')->get($generated->path);
        Dataset::ensure(is_string($encrypted)
            && hash_equals($generated->sha256, hash('sha256', $encrypted)), 'The local login envelope is missing or changed.');

        return Crypt::decryptString($encrypted);
    }

    /** One shared local login hash per dataset. The manifest also checks each row individually. */
    public static function verifyLogin(Manifest $manifest): void
    {
        $hashes = $manifest->rows('user')->distinct()->limit(2)->pluck('password');
        Dataset::ensure($hashes->count() === 1 && Hash::check(self::password($manifest), $hashes->first()),
            'The stored demo login does not match. Use the original local WIRECHAT_DEMO_PASSWORD.');
    }

    private function provision(): void
    {
        $m = $this->manifest;
        $m->checkpoint('access', function () use ($m): void {
            if (self::configuredPassword() !== null) {
                return;
            }

            $file = $m->directory().'/login.enc';
            $disk = Storage::disk('local');
            Dataset::ensure(! $disk->exists($file), 'Refusing to overwrite an existing login file.');
            $encrypted = Crypt::encryptString(bin2hex(random_bytes(16)));
            DB::afterRollBack(static fn () => $disk->delete($file));
            Dataset::ensure($disk->put($file, $encrypted, 'private'), 'Unable to save the private login envelope.');
            $m->file('access', 'local', $file, 'generated/access', 'application/octet-stream');
        });
    }

    /** @return array<int, User> keyed by logical identity */
    public function seed(): array
    {
        $m = $this->manifest;
        $this->provision();
        $password = self::password($m);
        $hash = $m->rows('user')->value('password');
        if ($hash === null) {
            $hash = Hash::make($password);
        } else {
            Dataset::ensure(Hash::check($password, $hash), 'Use the original password to resume this dataset.');
        }

        foreach (array_chunk($this->directory->people, min(25, $m->spec->batch), true) as $first => $batch) {
            $m->checkpoint("accounts/{$first}", function () use ($batch, $m, $hash): void {
                foreach ($batch as $i => $details) {
                    $created = $m->spec->reference->subDays($m->spec->days + 21 + $m->spec->number("joined:{$i}", 380))
                        ->subMinutes($m->spec->number("signup:{$i}", 720));
                    Carbon::setTestNow($created->addMinutes(1 + $m->spec->number("verified:{$i}", 40)));
                    $user = (new User)->forceFill([
                        'name' => $details['name'], 'email' => $details['email'], 'password' => $hash,
                        'email_verified_at' => now(), 'created_at' => $created,
                    ]);
                    // The dataset brings its own nickname with the profile below.
                    User::withoutEvents(fn () => $user->saveOrFail());
                    $user->refresh();
                    $photo = $m->spec->media ? $this->library->portrait($i) : null;
                    app(UpdateProfile::class)->handle($user, UpdateProfile::versionFor($user, null), $user->name, $photo, $details);
                    $m->own('user', "person/{$i}", $user);
                    $m->own('profile', "profile/{$i}", $user->profile()->firstOrFail());
                    if ($photo !== null) {
                        $path = ProfilePhoto::path($user);
                        Dataset::ensure($path !== null, "Invalid profile photo path for person/{$i}.");
                        $m->file("portrait/{$i}", 'local', $path, $this->library->portraitId($i), 'image/jpeg', 512, 512);
                    }

                    $manager = Wirechat::settingsManager();
                    $settings = $this->directory->settings($i);
                    $manager->saveFor($user, $settings);
                    if ($row = $manager->rowFor($user)) {
                        $m->own('setting', "settings/{$i}", $row);
                    }
                    Dataset::ensure($manager->for($user)->toArray() === $settings->toArray(), "Settings mismatch for person/{$i}.");
                }
            });
        }

        $users = self::load($m);
        LastSeenPreferences::seed($m, $users);

        return $users;
    }

    /** @return array<int, User> */
    public static function load(Manifest $m): array
    {
        $ids = $m->records('user')->pluck('record_id', 'fixture');
        $users = User::query()->whereIn('id', $m->ids('user'))->get()->keyBy('id');
        $result = [];
        for ($i = 1; $i <= $m->spec->users; $i++) {
            $id = $ids["person/{$i}"] ?? null;
            Dataset::ensure(isset($users[$id]), "Missing person/{$i} (#{$id}).");
            $result[$i] = $users[$id];
        }

        return $result;
    }
}
