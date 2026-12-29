<?php

namespace Wirechat\Wirechat\Ui;

use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Decides what is drawn with Vue: by the screen's stage, by whether the signed-in
 * account previews, by its cookie and by the runtime that is published. One per
 * request, so that every part of a page hears the same.
 */
final class Screens
{
    /** "new" or "old". It picks among what a preview account may see, and proves nothing. */
    public const string COOKIE = 'wirechat_ui';

    /** Under public_path(), which a host may have moved away from the application. */
    private const string ASSETS = 'vendor/wirechat/';

    /** @var list<class-string<SwitchableScreen>> */
    private static array $enums = [Screen::class];

    private ?bool $runtime = null;

    private ?int $published = null;

    /**
     * Screens of the application beside the package's own.
     *
     * @param  class-string<SwitchableScreen>  $enum
     */
    public static function register(string $enum): void
    {
        if (! in_array($enum, self::$enums, true)) {
            self::$enums[] = $enum;
        }
    }

    public function find(string $name): ?SwitchableScreen
    {
        foreach (self::$enums as $enum) {
            if (($screen = $enum::tryFrom($name)) !== null) {
                return $screen;
            }
        }

        return null;
    }

    /** The revision of the published Vue runtime, or 0 without one. */
    public function published(): int
    {
        return $this->published ??= $this->readPublished();
    }

    /**
     * Whether the page of this request runs the Vue runtime. A preview account may ask
     * for it with its cookie while no screen is switched on.
     */
    public function runtime(): bool
    {
        return $this->runtime ??= $this->chooseRuntime();
    }

    /** Whether this request draws the screen with Vue. Page templates and window shells ask. */
    public function draws(SwitchableScreen $screen): bool
    {
        // An update is answered for the runtime that the tab loaded, a page for the published one.
        $revision = request()->hasHeader('X-Livewire') ? UiRequest::revision(request()) : $this->published();

        if ($revision < $screen->revision()) {
            return false;
        }

        $choice = $this->choice();

        // The cookie is the browser's to write: it counts for a preview account only.
        if ($choice !== null && $this->previews()) {
            return $choice === 'new';
        }

        return match ($screen->stage()) {
            ScreenStage::All => true,
            ScreenStage::Staff => $this->previews(),
            ScreenStage::Off => false,
        };
    }

    /**
     * Whether endpoints of these screens answer the signed-in account. The widest stage
     * counts. Neither the cookie nor the published files have a say.
     */
    public function serves(SwitchableScreen ...$screens): bool
    {
        if ($screens === []) {
            return false;
        }

        return array_any($screens, static fn (SwitchableScreen $screen): bool => $screen->stage() === ScreenStage::All)
            || $this->previews();
    }

    private function chooseRuntime(): bool
    {
        // A tab keeps the runtime that it loaded.
        if (request()->hasHeader('X-Livewire')) {
            return UiRequest::revision(request()) > 0;
        }

        if ($this->published() === 0) {
            return false;
        }

        foreach (self::$enums as $enum) {
            foreach ($enum::cases() as $screen) {
                if ($this->draws($screen)) {
                    return true;
                }
            }
        }

        return $this->choice() === 'new' && $this->previews();
    }

    private function readPublished(): int
    {
        $versions = public_path(self::ASSETS.'versions.json');

        // Assets of an earlier release, or ones that were not published again: the Blade screens stay.
        if (! is_file(public_path(self::ASSETS.'wirechat-ui.min.js')) || ! is_file($versions)) {
            return 0;
        }

        $read = json_decode((string) file_get_contents($versions), true);

        return is_array($read) && is_int($read['ui'] ?? null) ? $read['ui'] : 0;
    }

    private function choice(): ?string
    {
        $choice = request()->cookie(self::COOKIE);

        return $choice === 'new' || $choice === 'old' ? $choice : null;
    }

    private function previews(): bool
    {
        $panel = Wirechat::currentPanel();

        return $panel !== null && $panel->previewsVue($panel->auth());
    }
}
