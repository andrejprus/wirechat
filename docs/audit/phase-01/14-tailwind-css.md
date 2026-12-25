# 14. Tailwind CSS and stylesheets

Commit `b7e36f4`. Script: `evidence/F-css-build.mjs`; result: `F-css-report.json`. Tailwind 4.3.5 via `@tailwindcss/postcss` in a scratch host: `git archive` output under `vendor/wirechat/wirechat`, `.gitignore` containing `/vendor`.

## Facts

- The package ships one source stylesheet, `resources/css/app.scss` (405 lines), and no compiled Wirechat CSS. The only CSS in `dist/` is `fonts/figtree.css`. VERIFIED
- `app.scss` parses as plain CSS; compiling a `.css` copy gives byte-identical output. VERIFIED
- `@source '../views/**/*.blade.php'` and `@source '../../src/Livewire/**/*.php'` (`app.scss:1-2`) work from `vendor/` although `/vendor` is ignored: all 6 probe classes used by package views appear only when the package stylesheet is imported. VERIFIED
- Adding the whole `src/` as a source produced one extra class name, `shrink`; no styling class is lost by scanning only `src/Livewire`. VERIFIED (selector-name diff)
- With the Vite plugin variant (`@tailwindcss/vite`) and with the README's SCSS-entry variant: NOT_TESTED in a host application (the demo builds through the PostCSS path).

## Sizes (bytes, minified; MEASURED)

| Artifact | Raw | gzip -9 | brotli |
|---|---|---|---|
| `app.scss` source (unminified) | 13376 | 2472 | 2057 |
| Host build: Tailwind + package sources only | 92052 | 14871 | 12298 |
| Host build: Tailwind import, no sources | 4166 | 1403 | 1175 |
| `dist/fonts/figtree.css` | 2318 | 379 | 310 |

The difference between rows 2 and 3 (about 87.9 kB raw, 13.5 kB gzip) is an upper bound of the package's share; a real host shares utilities with its own markup.

## Theming

- Runtime colours come from `@wirechatStyles` CSS variables; `@theme inline` maps `primary-*` (`app.scss:4-16`).
- `.wc-border-primary` and its hover variant use the light token in dark mode (`app.scss:331,336`). These are public classes per `docs/DESIGN_SYSTEM.md` (WC-CSS-001).
- The emoji picker's dark variables apply under `@media (prefers-color-scheme: dark)` (`resources/views/livewire/chat/chat.blade.php:134`), so a class-themed host in light mode on a dark OS gets dark picker variables. STATIC_ANALYSIS_ONLY (WC-CSS-002)
- The package layout follows the OS theme only (`resources/views/layouts/app.blade.php:11-35`).
- `AGENTS.md` asks for zinc utilities in new markup; older views still mix `gray-*` and `--wc-*` surface variables.

## Strengths

- One stylesheet, valid CSS, works with Tailwind 4 without Sass; no Sass-only syntax.
- Named `wc-*` classes give hosts a stable override surface.
- Forced-colors handling for checkboxes and radios (`app.scss`, `@media (forced-colors: active)`).

## Recommendations

- Fix the dark token of `.wc-border-primary`; drive picker dark variables from `.dark` only (Phase 23).
- Add a test that compiles the stylesheet from a `vendor/`-shaped tree (the script above is a starting point) (Phase 23/36).
