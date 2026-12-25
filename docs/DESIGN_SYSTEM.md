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

## CSS rules

- Use only variables that exist: Tailwind 4 has `--spacing` (a unit), not `--spacing-2`.
- No Sass syntax in `app.scss`.
- Run `npm run build` after view or CSS changes (Tailwind scans `resources/views` and
  `src/Livewire`; class strings elsewhere are not generated).
