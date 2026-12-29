<?php

namespace App\View\Composers;

use App\Admin\Icons;
use Illuminate\View\View;

/** The pictures of the labels, headings and dropdown choices of the administration: app::admin.* */
class AdminOptionGlyphs
{
    public function compose(View $view): void
    {
        $view->with([
            'adminGlyphs' => Icons::VALUES,
            'choiceGlyphs' => Icons::CHOICES,
            'fieldGlyphs' => Icons::FIELDS,
            'sectionGlyphs' => Icons::SECTIONS,
        ]);
        $data = $view->getData();

        match ($view->name()) {
            // An input is included by its name; one that means something else than its name says says what.
            'app::admin.field' => $view->with('labelGlyph', isset($data['iconKey']) ? Icons::field($data['iconKey']) : Icons::input($data['name'])),
            'app::admin.confirm' => $view->with('reasonGlyphs', Icons::reasons($data['reasons'] ?? [])),
            'app::admin.restrict' => $view->with('reasonGlyphs', Icons::reasons([...($data['groups'] ?? []), '' => $data['frequent'] ?? []])),
            'app::admin.reason-form' => $view->with('categoryGlyphs', Icons::choices('category', array_keys($data['categories'] ?? []))),
            'app::admin.roles' => $view->with('abilityGlyphs', Icons::abilities(array_keys($data['abilities'] ?? []))),
            default => null,
        };
    }
}
