<?php

namespace App\View\Composers;

use App\Support\ChatBackgrounds;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

class AppearanceLabels
{
    public function compose(View $view): void
    {
        $themes = $this->labels('wirechat::chats.settings.appearance', ['heading', 'system', 'light', 'dark']);
        $backgrounds = $this->labels('app::auth.chat_appearance.backgrounds', ChatBackgrounds::KEYS);
        $themeModes = Arr::except($themes, 'heading');
        $appearanceSettings = array_filter([
            'theme' => implode(' · ', $themeModes),
            'text_size' => __('app::auth.chat_appearance.text_size'),
            'background' => $backgrounds === [] ? '' : __('app::auth.chat_appearance.background'),
        ]);

        $view->with([
            'themeHeading' => $themes['heading'] ?? __('wirechat::chats.settings.appearance.heading'),
            'themeModes' => $themeModes,
            'themeHints' => $this->labels('app::auth.chat_appearance.theme_hints', ['system', 'light', 'dark']),
            'appearanceSettings' => $appearanceSettings,
            'appearanceKeywords' => ['background' => implode(' ', $backgrounds)],
            'chatBackgroundLabels' => $backgrounds,
        ]);
    }

    /**
     * A missing translation group resolves to its key. Fill partial groups per option.
     *
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    private function labels(string $group, array $keys): array
    {
        $labels = [];
        $locales = array_unique([Lang::getLocale(), Lang::getFallback()]);

        foreach ($keys as $name) {
            $key = $group.'.'.$name;
            foreach ($locales as $locale) {
                $label = Lang::get($key, [], $locale, false);
                if (is_string($label) && $label !== $key && trim($label) !== '') {
                    $labels[$name] = $label;
                    break;
                }
            }
        }

        return $labels;
    }
}
