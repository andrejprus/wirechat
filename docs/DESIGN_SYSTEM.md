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

All runtime values come from the panel's `colors()`, so host applications theme the chat
without rebuilding.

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
fields so it stays accessible in short widgets and when errors wrap.

## CSS rules

- Use only variables that exist: Tailwind 4 has `--spacing` (a unit), not `--spacing-2`.
- No Sass syntax in `app.scss`.
- Run `npm run build` after view or CSS changes (Tailwind scans `resources/views` and
  `app/Livewire` for the package, plus `app/views` for the application).
