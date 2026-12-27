<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\WirechatServiceProvider;

/**
 * components.error-page. An error may strike before there is a session, a user or a
 * working database, so everything taken from them is optional.
 *
 * The exception's message is never shown: it can tell what exists and who is in it.
 */
class ErrorPage extends Composer
{
    /** Status => icon and first action. Other statuses read as their class, 4xx or 5xx. */
    private const array PAGES = [
        '401' => ['lock', 'login'],
        '403' => ['lock', 'home'],
        '404' => ['search', 'home'],
        '419' => ['clock', 'retry'],
        '429' => ['clock', 'retry'],
        '500' => ['warning', 'retry'],
        '503' => ['wrench', 'retry'],
        '4xx' => ['warning', 'home'],
        '5xx' => ['warning', 'retry'],
    ];

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $status = (int) $this->prop($data, 'status');
        $key = isset(self::PAGES[$status]) ? (string) $status : ($status >= 500 ? '5xx' : '4xx');
        [$icon, $primary] = self::PAGES[$key];

        $panel = rescue(fn () => Wirechat::currentPanel(), report: false);
        $signedIn = $status < 500 && rescue(fn () => auth()->check(), false, false);
        $loginUrl = Route::has('login') ? route('login') : null;
        $home = $status === 401 ? null : rescue(fn () => $panel?->chatsRouteIfRegistered(), report: false);
        // A chat list that itself refuses is no way out.
        $home = $home === request()->fullUrl() ? null : $home;
        $back = $this->previous();
        $retry = request()->isMethod('GET') ? request()->fullUrl() : ($back ?? $home);
        $title = __("wirechat::errors.pages.{$key}.title");

        if (($primary === 'login' && $loginUrl === null) || ($primary === 'retry' && $retry === null)) {
            $primary = 'home';
        }

        return [
            'language' => str_replace('_', '-', app()->getLocale()),
            'documentTitle' => $title.' - '.($panel?->getHeading() ?? config('app.name')),
            'title' => $title,
            'text' => __("wirechat::errors.pages.{$key}.text"),
            'icon' => $icon,
            'primary' => $primary,
            'styles' => $this->styles($panel),
            'loginUrl' => $loginUrl,
            'homeUrl' => $home,
            'retryUrl' => $retry,
            'retryLabel' => $status === 419 ? __('wirechat::errors.actions.reload') : __('wirechat::shared.retry'),
            'backUrl' => $back,
            'logoutUrl' => $status === 403 && $signedIn && Route::has('logout') ? route('logout') : null,
        ];
    }

    /** Where the visitor came from, if that is another page of this site. */
    private function previous(): ?string
    {
        $referer = request()->headers->get('referer');

        if ($referer === null || $referer === request()->fullUrl()
            || ! str_starts_with($referer, request()->getSchemeAndHttpHost().'/')) {
            return null;
        }

        return $referer;
    }

    /** The stylesheet and the panel's colours. A missing build must not fail an error page. */
    private function styles(?Panel $panel): HtmlString
    {
        $stylesheet = rescue(fn () => app(Vite::class)([config('wirechat.stylesheet', 'resources/css/app.css')])->toHtml(), '', false);
        $colors = rescue(fn () => WirechatServiceProvider::renderColors($panel), '', false);

        return new HtmlString($stylesheet."\n".$colors);
    }
}
