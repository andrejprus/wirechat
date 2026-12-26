# 15. Vite and assets

Baseline `b7e36f4`. Sizes are MEASURED on a clean `npm ci && npm run build`; gzip `-9`, brotli `-q 11`.

## Two separate pipelines (VERIFIED)

| Pipeline | Command step | Output | Tracked | Distributed |
| --- | --- | --- | --- | --- |
| Demo application | `vite build` (`vite.config.js`: `resources/css/demo.scss`, `resources/js/app.js`) | `public/build` | no (ignored) | no |
| Package assets | `node scripts/build-assets.mjs` | `dist/`, copied to `public/vendor/wirechat` for the demo | `dist/` yes | `dist/` yes |

The package ships **no compiled CSS or application JavaScript**. `resources/css/app.scss` is compiled by the host's Tailwind 4 build; page JavaScript is Alpine (from Livewire) plus inline `<script>` in Blade.

Clean build: exit 0; `dist/` is byte-identical to the tracked copy and `public/vendor/wirechat` equals `dist/` (VERIFIED). `public/build` has no tracked copy, so there is nothing to diff. Vite warns that two `/brand/*.svg` references stay runtime URLs (expected).

```mermaid
flowchart LR
  subgraph build["Asset build (maintainer, existing)"]
    NM[node_modules] --> BA[scripts/build-assets.mjs] --> DIST[dist/ committed]
    SRC[demo.scss, app.js] --> V[vite build] --> PB[public/build, ignored]
  end
  subgraph publish["Publishing (host, existing)"]
    DIST --> T["vendor:publish tag wirechat-assets / laravel-assets"]
    T --> PV[public/vendor/wirechat]
    SCSS[vendor app.scss] --> HV[host Vite + Tailwind] --> HB[host public/build]
  end
  PV --> B[Browser]
  HB --> B
```

## Size table (MEASURED, bytes)

| File | Raw | gzip | brotli | Loaded |
| --- | ---: | ---: | ---: | --- |
| dist/emoji/picker.js | 47 983 | 14 683 | 13 021 | by the chat view, on demand |
| dist/emoji/data.json | 441 321 | 72 703 | 55 054 | by the picker |
| dist/fonts/figtree.css | 2 318 | 387 | 310 | package layout |
| figtree latin 400 / 500 / 600 woff2 | 11 384 / 11 432 / 11 544 | ~ raw | ~ raw | browser, as needed |
| figtree latin-ext 400 / 500 / 600 woff2 | 6 188 / 6 156 / 6 240 | ~ raw | ~ raw | browser, as needed |
| public/build app.js (demo) | 92 991 | 25 503 | 22 789 | demo only |
| public/build demo.css (demo) | 94 890 | 15 368 | 12 684 | demo only |

In a clean Laravel 13 host the whole host CSS (Laravel skeleton plus Wirechat) built to 121.6 kB, 21.3 kB gzip, and contained the `wc-*` classes and the arbitrary `--wc-*` utilities (VERIFIED).

## Publishing lifecycle (VERIFIED in a clean host, see 31)

- `composer require` publishes `dist/` through the host's `post-update-cmd` (`laravel-assets`); `wirechat:install` publishes it again with `--force`.
- `composer install` on a deploy does **not** run `post-update-cmd`; `public/vendor/wirechat` must be deployed or published there.
- Tags: `wirechat-assets`/`laravel-assets`, `wirechat-config`, `wirechat-migrations`, `wirechat-views`, `wirechat-translations`, `wirechat-update-morphs-migration`, `wirechat-upgrade-0.4` (`src/WirechatServiceProvider.php:107-141`). All published successfully.

## Observations

- `asset()` URLs for the picker and its data carry no version (`resources/views/livewire/chat/chat.blade.php:15`, `resources/views/livewire/chat/partials/footer.blade.php:86`), so after an upgrade a cached copy can stay in use, depending on the web server's cache headers (WC-VITE-001, STATIC_ANALYSIS_ONLY).
- `resources/js/sw.js` is tracked, contains only the text `existing sw.js content`, and is referenced by nothing (WC-VITE-002).
- The package layout requires host entries `resources/js/app.js` and `config('wirechat.stylesheet')` (`resources/views/layouts/app.blade.php:48`).

## Strengths

- No CDN; `tests/Feature/LocalAssetsTest.php` guards against external hosts.
- Reproducible `dist/`; the build script fails if the upstream emoji data constant changes (`scripts/build-assets.mjs`).
- Licences of bundled assets are shipped in `dist/licenses`.

## Recommendations

- Add a version query (from `dist/versions.json` or a file hash) to the two asset URLs.
- Check `dist/` freshness in CI.
