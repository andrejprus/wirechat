<?php

namespace App\View\Composers;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

class AppearanceLabels
{
    public function compose(View $view): void
    {
        if ($view->name() === 'app::settings.preferences') {
            $themes = $this->labels('wirechat::chats.settings.appearance', ['heading', 'system', 'light', 'dark']);
            $view->with([
                'themeHeading' => $themes['heading'] ?? null,
                'themeModes' => Arr::except($themes, 'heading'),
                'themeSearch' => implode(' ', $themes),
            ]);

            return;
        }

        $backgrounds = $this->labels('app::auth.chat_appearance.backgrounds', [
            'default', 'mint', 'sky', 'dusk', 'peach',
        ]);
        $view->with([
            'chatBackgroundLabels' => $backgrounds,
            'chatBackgroundSearch' => implode(' ', $backgrounds),
        ]);
    }

    /**
     * A missing translation group resolves to its key. Fill partial groups per option.
     *
     * @param  list<string>  $keys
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
