# Design system

Tailwind 4 is the design system. `resources/css/app.scss` holds what utilities cannot
express; it is valid plain CSS. This file describes what exists; it adds no new rules to
the look.

## Colour

| Token | Set by | Use |
|---|---|---|
| `primary-50` ... `primary-950` | `@theme inline`, from `--wc-primary-*` | Accents, actions, focus rings |
| `--wc-brand-primary` | `@wirechatStyles` | Brand colour (`primary-500`) |
| `--wc-light-primary`, `-secondary`, `-accent`, `-border` | `@wirechatStyles` | Surfaces and borders, light |
| `--wc-dark-primary`, `-secondary`, `-accent`, `-border` | `@wirechatStyles` | Surfaces and borders, dark |
| `--wc-primary-tone-*` | `@wirechatStyles`, panel `colorTone()` | Outgoing messages |
| zinc utilities | Tailwind | Neutral UI in new markup |
| `wc-brand`, `wc-light-*`, `wc-dark-*` colours | `@theme inline` | Utilities for the values above, such as `bg-wc-light-primary` |

All runtime values come from the panel's `colors()`, so host applications theme the chat
without rebuilding.

## Variables

Each variable below is optional. `app.scss` reads it with its default and never declares
it, so a host can set it on `:root`, on a wrapper or on the element, without rebuilding:

```css
:root { --wc-control-radius: var(--radius-lg); }
.my-panel { --wc-control-bg: var(--color-zinc-50); --wc-control-dark-bg: var(--color-zinc-950); }
```

A variable with a `dark` twin (`--wc-control-bg`, `--wc-control-dark-bg`) applies to its
own mode only; set both to change both. A variable without a twin applies to both modes.
`--_wc-*` variables are internal. A utility class on the element still wins over these
styles, as before. Defaults written `--spacing(n)` follow the host's spacing scale, and
Tailwind theme variables follow the host's theme.
Current Chromium and WebKit draw scrollbars from `scrollbar-color`, so the
`::-webkit-scrollbar` variables only act in browsers that do not support it.

| Variable | Default (dark) |
|---|---|
| `--wc-control-bg`, `--wc-control-dark-bg` | `white` (`zinc-900`) |
| `--wc-control-border`, `--wc-control-dark-border` | `gray-500` |
| `--wc-control-accent`, `--wc-control-dark-accent`: focus, checked | `blue-600` |
| `--wc-control-placeholder`, `--wc-control-dark-placeholder` | `gray-600` (`gray-400`) |
| `--wc-control-radius`: text fields and selects | `0` |
| `--wc-control-ring-offset`: gap of the checkbox and radio focus ring | `white` |
| `--wc-checkbox-radius`, `--wc-radio-radius` | `0`, `100%` |
| `--wc-checkbox-icon`, `--wc-checkbox-indeterminate-icon`, `--wc-radio-icon` | white SVG `url()` |
| `--wc-select-icon`, `--wc-select-icon-size` | chevron SVG `url()`, `1.5em` |
| `--wc-range-track`, `--wc-range-dark-track` | `zinc-300` (`zinc-700`) |
| `--wc-range-thumb`, `--wc-range-dark-thumb` | `zinc-600` (`zinc-300`) |
| `--wc-range-thumb-border`, `--wc-range-dark-thumb-border` | `white` (`zinc-900`) |
| `--wc-range-track-height`, `--wc-range-thumb-size` | `0.35rem`, `1rem` |
| `--wc-range-thumb-offset`: WebKit vertical position | computed from the two sizes |
| `--wc-range-radius`, `--wc-range-thumb-shadow`, `--wc-range-accent` | `9999px`, small shadow, `zinc-500` |
| `--wc-scrollbar-color`, `--wc-scrollbar-dark-color`: standard `scrollbar-color` | `zinc-200` (`zinc-700`) |
| `--wc-scrollbar-thumb`, `--wc-scrollbar-dark-thumb`: `::-webkit-scrollbar` | `zinc-500` |
| `--wc-scrollbar-track`, `--wc-scrollbar-dark-track` | `transparent` |
| `--wc-scrollbar-width`, `--wc-scrollbar-height`, `--wc-scrollbar-radius`: `::-webkit-scrollbar` | `3px`, `8px`, `6px` |
| `--wc-tint-dark-strength`: `wc-tint-primary-bg` in dark mode | `40%` |
| `--wc-settings-width`, `--wc-settings-height` | `28rem`, `41rem` |
| `--wc-settings-margin-inline`, `--wc-settings-margin-block`: space around the window | `2rem`, `3rem` |
| `--wc-settings-radius`, `--wc-settings-shadow` | `1.375rem`, two shadows |
| `--wc-settings-backdrop`, `--wc-settings-blur`, `--wc-settings-z` | dim navy, `3px`, `80` |
| `--wc-settings-duration` | `150ms` |
| `--wc-settings-row-min-height`, `--wc-settings-row-compact-min-height` | `--spacing(14)`, `--spacing(13)` |
| `--wc-settings-row-size`, `--wc-settings-hint-size`, `--wc-settings-label-size` | `15px`, `13px`, `13px` |
| `--wc-settings-symbol-size`, `--wc-settings-symbol-radius` | `--spacing(8)`, `0.625rem` |
| `--wc-settings-separator`, `--wc-settings-separator-inset` | 8% of the text colour, aligned with the row text |
| `--wc-settings-focus`, `--wc-settings-focus-radius` | `--wc-brand-primary`, `--radius-xl` |
| `--wc-settings-compact-picture-size`, `--wc-settings-compact-edit-size` | `--spacing(14)`, `--spacing(7.5)` |

The light tint strength stays `35%`, set by `--wc-tint-primary-*`; override those on
`:root` for another value. Below 600px the settings window fills the screen whatever the
size variables say. Media and container breakpoints are fixed: CSS does not accept
variables in them. A relative `url()` in an icon variable is not portable; use a data URI
or a root-relative path.

The accompanying application adds `--wc-app-logo`, `--wc-app-logo-dark`,
`--wc-app-logo-size`, `--wc-app-logo-gap` and `--wc-app-logo-offset` in
`application.scss`.

## Contrast

Text meets WCAG 2.2 AA (4.5:1) with the default palette, in light and dark. Pick shades by
the surface behind the text:

| Text | On white / `zinc-50` | On `zinc-100` and tinted surfaces | On dark surfaces |
|---|---|---|---|
| Muted | `zinc-500` / `gray-500` | `zinc-600` / `gray-600` | `zinc-400` / `gray-400` |
| Primary | `primary-600` | `primary-600` | `primary-400` |
| Danger | `red-600` | `red-700` | `red-400` |

- White text on a primary surface: `primary-600`, hover `primary-700`. Do not fade the
  surface with `opacity` on hover.
- Cards inside a solid outgoing bubble darken it (`bg-black/10`); a lighter card fails.
- `zinc-400` / `gray-400` are not text colours on light surfaces.
- `--wc-brand-primary` (`primary-500`) is for marks that are not text: switches, dots,
  spinners, icons.
- A host palette decides its own contrast. A light hue, such as amber or lime, can fail
  with white text on shade 600.

## Public classes

Host applications may use these; do not rename or remove them.

- Form fields: `wc-input`, `wc-textarea`, `wc-select`, `wc-multiselect`, `wc-checkbox`,
  `wc-radio`, `wc-file`, `wc-range-zinc`
- Colour helpers: `wc-bg-*`, `wc-text-*-hover`, `wc-border-*`, `wc-primary-tone-bg`,
  `wc-tint-primary-bg`
- Scrollbars: `wc-scrollbar-theme`, `wc-scrollbar-hide`

## Type, shape, focus

- Font: the application's; `dist/` carries Figtree for the package layout.
- Common sizes: `text-sm`, `text-xs`, `text-[15px]` (titles of rows and dialogs),
  `text-[11px]` (timestamps and badges).
- Radius: `rounded-full` (avatars, pills), `rounded-xl` / `rounded-lg` (surfaces, fields),
  `rounded-md` (small controls).
- Keyboard focus: `focus-visible:ring-2 focus-visible:ring-primary-500` on controls
  without their own outline.
- Dark mode: a `dark` class on the document; every surface needs its dark value.

## Settings

The [settings window](SETTINGS.md) centers a single column up to 28rem wide and
41rem high. Below 600px it fills the viewport. In a widget it uses the host's
available space. At 36rem of available height or less the profile switches to a
horizontal layout. The heading and search stay visible while the list scrolls.

Use the panel accent for keyboard focus and the selected theme. Category icons
have a text label alongside them. Values such as the active language wrap below
the label when space runs out. The Back and Close controls stay reachable in
every section. Reduced-motion mode skips the drawer slides.

In the application profile editor, the crop is circular and scales with the
dialog height. At heights up to 34rem and widths of at least 17rem the hint and
zoom control sit beside the image. Keep the Save button outside the scrolling
fields so it stays accessible in short widgets and when errors wrap. Keep the
invalid name and its message visible together. The zoom slider exposes the
same percentage to assistive technology as the value beside it.

## CSS rules

- Use only variables that exist: Tailwind 4 has `--spacing` (a unit), not `--spacing-2`.
- No Sass syntax in `app.scss`.
- Run `npm run build` after view or CSS changes (Tailwind scans `resources/views` and
  `app/Livewire` for the package, plus `app/views` for the application).
